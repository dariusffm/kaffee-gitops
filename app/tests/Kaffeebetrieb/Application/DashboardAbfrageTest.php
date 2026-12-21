<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Application;

use App\Kaffeebetrieb\Application\Abfragen\DashboardAbfrage;
use App\Kaffeebetrieb\Domain\Getraenk;
use App\Kaffeebetrieb\Domain\Zustand;

final class DashboardAbfrageTest extends AnwendungsfallTestCase
{
    public function test_S3_ohne_maschinen_ist_das_dashboard_leer(): void
    {
        self::assertSame([], (new DashboardAbfrage($this->maschinen))());
    }

    public function test_die_uebersicht_zeigt_fuellstaende_bezuege_grenze_und_zustand(): void
    {
        $this->maschineEinrichten('flur', 'Flur');

        $uebersichten = (new DashboardAbfrage($this->maschinen))();

        self::assertCount(1, $uebersichten);
        $uebersicht = $uebersichten[0];
        self::assertSame('flur', $uebersicht->kennung);
        self::assertSame('Flur', $uebersicht->name);
        self::assertSame(2000, $uebersicht->wasser);
        self::assertSame(2000, $uebersicht->wasserMaximum);
        self::assertSame(500, $uebersicht->bohnen);
        self::assertSame(500, $uebersicht->bohnenMaximum);
        self::assertSame(0, $uebersicht->bezuege);
        self::assertSame(50, $uebersicht->entkalkungsgrenze);
        self::assertSame(Zustand::Bereit, $uebersicht->zustand);
    }

    public function test_S34_die_uebersicht_nennt_je_getraenk_ob_es_moeglich_ist_und_den_grund(): void
    {
        $this->maschineEinrichten('flur', 'Flur');
        for ($i = 0; $i < 9; ++$i) {
            $this->kaffeeBruehen('flur', Getraenk::Kaffee, 'kaffeetrinker');
        }
        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'kaffeetrinker');

        $uebersicht = (new DashboardAbfrage($this->maschinen))()[0];
        $auswahl = $uebersicht->getraenke;

        self::assertSame(Zustand::Bereit, $uebersicht->zustand);
        self::assertSame(['Espresso', 'Kaffee', 'Cappuccino'], array_map(static fn ($eintrag) => $eintrag->getraenk->value, $auswahl));
        self::assertSame([true, false, true], array_map(static fn ($eintrag) => $eintrag->moeglich(), $auswahl));
        self::assertSame([null, 'Zu wenig Wasser für Kaffee', null], array_map(static fn ($eintrag) => $eintrag->grund, $auswahl));
    }
}
