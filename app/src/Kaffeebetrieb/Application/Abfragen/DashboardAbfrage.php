<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Abfragen;

use App\Kaffeebetrieb\Domain\Getraenk;
use App\Kaffeebetrieb\Domain\Maschine;
use App\Kaffeebetrieb\Domain\MaschinenRepository;

final readonly class DashboardAbfrage
{
    public function __construct(private MaschinenRepository $maschinen)
    {
    }

    /** @return list<MaschinenUebersicht> */
    public function __invoke(): array
    {
        return array_map($this->uebersichtVon(...), $this->maschinen->alle());
    }

    private function uebersichtVon(Maschine $maschine): MaschinenUebersicht
    {
        return new MaschinenUebersicht(
            $maschine->kennung()->wert,
            $maschine->name(),
            $maschine->wasser()->milliliter,
            $maschine->tankMaximum()->milliliter,
            $maschine->bohnen()->gramm,
            $maschine->behaelterMaximum()->gramm,
            $maschine->bezuege(),
            $maschine->entkalkungsgrenze()->bezuege,
            $maschine->zustand(),
            array_map(
                static fn (Getraenk $getraenk): GetraenkAuswahl => new GetraenkAuswahl($getraenk, $maschine->bezugsHindernis($getraenk)?->getMessage()),
                Getraenk::cases(),
            ),
        );
    }
}
