<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Application;

use App\Kaffeebetrieb\Application\Abfragen\Verlaufslaenge;
use App\Kaffeebetrieb\Domain\UngueltigerWert;
use PHPUnit\Framework\TestCase;

final class VerlaufslaengeTest extends TestCase
{
    public function test_der_verlauf_zeigt_mindestens_einen_eintrag(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Verlaufslaenge(0);
    }

    public function test_mehr_als_100_eintraege_werden_abgelehnt(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Verlaufslaenge(101);
    }

    public function test_100_eintraege_sind_erlaubt(): void
    {
        self::assertSame(100, (new Verlaufslaenge(100))->anzahl);
    }

    public function test_ein_eintrag_ist_erlaubt(): void
    {
        self::assertSame(1, (new Verlaufslaenge(1))->anzahl);
    }
}
