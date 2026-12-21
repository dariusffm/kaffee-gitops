<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Infrastructure\Doctrine;

use App\Kaffeebetrieb\Application\Abfragen\VerlaufAbfrage;
use App\Kaffeebetrieb\Application\Abfragen\VerlaufEintrag;
use App\Kaffeebetrieb\Application\Abfragen\Verlaufslaenge;
use App\Kaffeebetrieb\Domain\Getraenk;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final readonly class DbalVerlaufAbfrage implements VerlaufAbfrage
{
    public function __construct(private Connection $verbindung)
    {
    }

    public function neueste(MaschinenKennung $kennung, Verlaufslaenge $laenge): array
    {
        $zeilen = $this->verbindung->fetchAllAssociative(
            'SELECT getraenk, bezogen_von, bezogen_am FROM '.VerlaufTabelle::NAME.' WHERE kennung = :kennung ORDER BY bezogen_am DESC, id DESC LIMIT :anzahl',
            ['kennung' => $kennung->wert, 'anzahl' => $laenge->anzahl],
            ['anzahl' => ParameterType::INTEGER],
        );
        $utc = new \DateTimeZone('UTC');

        return array_map(
            static fn (array $zeile): VerlaufEintrag => VerlaufEintrag::ausUtc(
                Getraenk::from($zeile['getraenk']),
                $zeile['bezogen_von'],
                new \DateTimeImmutable($zeile['bezogen_am'], $utc),
            ),
            $zeilen,
        );
    }
}
