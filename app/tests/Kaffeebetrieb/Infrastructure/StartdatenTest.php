<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Infrastructure;

use App\Kaffeebetrieb\Domain\Getraenk;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class StartdatenTest extends DatenbankTestCase
{
    public function test_die_startdaten_legen_flur_und_kueche_an(): void
    {
        $this->konsole('kaffee:startdaten');

        $uebersichten = $this->dashboard();
        self::assertSame(['flur', 'kueche'], array_map(static fn ($u): string => $u->kennung, $uebersichten));
        self::assertSame(['Flur', 'Küche'], array_map(static fn ($u): string => $u->name, $uebersichten));
        self::assertSame(2000, $uebersichten[0]->wasserMaximum);
        self::assertSame(500, $uebersichten[0]->bohnenMaximum);
        self::assertSame(50, $uebersichten[0]->entkalkungsgrenze);
    }

    public function test_S27_erneutes_einrichten_laesst_fuellstaende_und_bezuege_unveraendert_und_ergaenzt_fehlendes(): void
    {
        $this->konsole('kaffee:startdaten');
        for ($i = 0; $i < 3; ++$i) {
            $this->kaffeeBruehen('flur', Getraenk::Espresso, 'barista');
        }
        $this->verbindung()->executeStatement("DELETE FROM maschine WHERE kennung = 'kueche'");
        $this->doctrine()->resetManager();

        $this->konsole('kaffee:startdaten');

        $uebersichten = $this->dashboard();
        self::assertCount(2, $uebersichten);
        self::assertSame(3, $uebersichten[0]->bezuege);
        self::assertSame(1880, $uebersichten[0]->wasser);
        self::assertSame(476, $uebersichten[0]->bohnen);
        self::assertSame(2000, $uebersichten[1]->wasser);
    }
}
