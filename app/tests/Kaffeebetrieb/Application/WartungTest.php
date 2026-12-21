<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Application;

use App\Kaffeebetrieb\Application\Abfragen\DashboardAbfrage;
use App\Kaffeebetrieb\Application\Befehle\BohnenNachfuellen;
use App\Kaffeebetrieb\Application\Befehle\BohnenNachfuellenHandler;
use App\Kaffeebetrieb\Application\Befehle\Entkalken;
use App\Kaffeebetrieb\Application\Befehle\EntkalkenHandler;
use App\Kaffeebetrieb\Application\Befehle\WasserNachfuellen;
use App\Kaffeebetrieb\Application\Befehle\WasserNachfuellenHandler;
use App\Kaffeebetrieb\Domain\Getraenk;
use App\Kaffeebetrieb\Domain\MaschineNichtGefunden;

final class WartungTest extends AnwendungsfallTestCase
{
    public function test_wasser_und_bohnen_nachfuellen_und_entkalken_stellen_die_maschine_wieder_her(): void
    {
        $this->maschineEinrichten();
        $this->kaffeeBruehen('flur', Getraenk::Kaffee, 'barista');

        (new WasserNachfuellenHandler($this->maschinen))(new WasserNachfuellen('flur'));
        (new BohnenNachfuellenHandler($this->maschinen))(new BohnenNachfuellen('flur'));
        (new EntkalkenHandler($this->maschinen))(new Entkalken('flur'));

        $uebersicht = (new DashboardAbfrage($this->maschinen))()[0];
        self::assertSame(2000, $uebersicht->wasser);
        self::assertSame(500, $uebersicht->bohnen);
        self::assertSame(0, $uebersicht->bezuege);
    }

    public function test_S42_jede_wartung_an_einer_unbekannten_kennung_endet_mit_maschine_nicht_gefunden(): void
    {
        $wartungen = [
            fn () => (new WasserNachfuellenHandler($this->maschinen))(new WasserNachfuellen('gibtsnicht')),
            fn () => (new BohnenNachfuellenHandler($this->maschinen))(new BohnenNachfuellen('gibtsnicht')),
            fn () => (new EntkalkenHandler($this->maschinen))(new Entkalken('gibtsnicht')),
        ];

        foreach ($wartungen as $wartung) {
            try {
                $wartung();
                self::fail('MaschineNichtGefunden erwartet');
            } catch (MaschineNichtGefunden) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
