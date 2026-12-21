<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Application;

use App\Kaffeebetrieb\Application\Abfragen\DashboardAbfrage;
use App\Kaffeebetrieb\Domain\Getraenk;

final class MaschinenEinrichtenTest extends AnwendungsfallTestCase
{
    public function test_S27_erneutes_einrichten_laesst_bestehende_maschinen_unveraendert_und_ergaenzt_fehlende(): void
    {
        $this->maschineEinrichten('flur', 'Flur');
        for ($i = 0; $i < 3; ++$i) {
            $this->kaffeeBruehen('flur', Getraenk::Espresso, 'barista');
        }

        $this->maschineEinrichten('flur', 'Flur');
        $this->maschineEinrichten('kueche', 'Küche');

        $uebersichten = (new DashboardAbfrage($this->maschinen))();
        self::assertCount(2, $uebersichten);
        self::assertSame(3, $uebersichten[0]->bezuege);
        self::assertSame(1880, $uebersichten[0]->wasser);
        self::assertSame(476, $uebersichten[0]->bohnen);
        self::assertSame('kueche', $uebersichten[1]->kennung);
    }
}
