<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Application;

use App\Kaffeebetrieb\Application\Abfragen\DashboardAbfrage;
use App\Kaffeebetrieb\Application\Abfragen\Verlaufslaenge;
use App\Kaffeebetrieb\Domain\BezugAbgelehnt;
use App\Kaffeebetrieb\Domain\Getraenk;
use App\Kaffeebetrieb\Domain\MaschineNichtGefunden;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Domain\UngueltigerWert;
use Symfony\Component\Clock\MockClock;

final class KaffeeBruehenTest extends AnwendungsfallTestCase
{
    public function test_S4_ein_bezug_senkt_die_fuellstaende_und_landet_im_verlauf_in_berliner_zeit(): void
    {
        $this->maschineEinrichten();

        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'kaffeetrinker');

        $uebersicht = (new DashboardAbfrage($this->maschinen))()[0];
        self::assertSame(1960, $uebersicht->wasser);
        self::assertSame(492, $uebersicht->bohnen);
        self::assertSame(1, $uebersicht->bezuege);

        $verlauf = $this->maschinen->neueste(new MaschinenKennung('flur'), new Verlaufslaenge(10));
        self::assertCount(1, $verlauf);
        self::assertSame(Getraenk::Espresso, $verlauf[0]->getraenk);
        self::assertSame('kaffeetrinker', $verlauf[0]->bezogenVon);
        self::assertSame('Europe/Berlin', $verlauf[0]->bezogenAm->getTimezone()->getName());
        self::assertSame('2026-12-21 11:30:00', $verlauf[0]->bezogenAm->format('Y-m-d H:i:s'));
    }

    public function test_im_sommer_zeigt_der_verlauf_zwei_stunden_mehr_als_utc(): void
    {
        $this->maschineEinrichten();
        $this->uhr = new MockClock('2026-07-01 10:00:00 UTC');

        $this->kaffeeBruehen('flur', Getraenk::Kaffee, 'barista');

        $verlauf = $this->maschinen->neueste(new MaschinenKennung('flur'), new Verlaufslaenge(1));
        self::assertSame('2026-07-01 12:00:00', $verlauf[0]->bezogenAm->format('Y-m-d H:i:s'));
    }

    public function test_S42_eine_unbekannte_kennung_endet_mit_maschine_nicht_gefunden(): void
    {
        $this->expectException(MaschineNichtGefunden::class);

        $this->kaffeeBruehen('gibtsnicht', Getraenk::Espresso, 'barista');
    }

    public function test_eine_kennung_mit_sonderzeichen_scheitert_vor_dem_zugriff(): void
    {
        $this->expectException(UngueltigerWert::class);

        $this->kaffeeBruehen("flur'; DROP TABLE maschine;--", Getraenk::Espresso, 'barista');
    }

    public function test_ein_abgelehnter_bezug_nennt_das_getraenk_und_aendert_nichts(): void
    {
        $this->maschineEinrichten();
        for ($i = 0; $i < 10; ++$i) {
            $this->kaffeeBruehen('flur', Getraenk::Kaffee, 'barista');
        }

        try {
            $this->kaffeeBruehen('flur', Getraenk::Cappuccino, 'barista');
            self::fail('BezugAbgelehnt erwartet');
        } catch (BezugAbgelehnt $abgelehnt) {
            self::assertSame('Zu wenig Wasser für Cappuccino', $abgelehnt->getMessage());
        }

        self::assertSame(10, (new DashboardAbfrage($this->maschinen))()[0]->bezuege);
        self::assertCount(10, $this->maschinen->neueste(new MaschinenKennung('flur'), new Verlaufslaenge(100)));
    }
}
