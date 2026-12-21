<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Abfragen;

use App\Kaffeebetrieb\Domain\Getraenk;

/** Eine Zeile im Verlauf; angezeigt wird in Berliner Zeit, gespeichert wird in UTC. */
final readonly class VerlaufEintrag
{
    private const ANZEIGE_ZEITZONE = 'Europe/Berlin';

    private function __construct(
        public Getraenk $getraenk,
        public string $bezogenVon,
        public \DateTimeImmutable $bezogenAm,
    ) {
    }

    public static function ausUtc(Getraenk $getraenk, string $bezogenVon, \DateTimeImmutable $bezogenAmUtc): self
    {
        return new self($getraenk, $bezogenVon, $bezogenAmUtc->setTimezone(new \DateTimeZone(self::ANZEIGE_ZEITZONE)));
    }
}
