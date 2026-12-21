<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Domain;

use App\Kaffeebetrieb\Domain\Entkalkungsgrenze;
use App\Kaffeebetrieb\Domain\UngueltigerWert;
use PHPUnit\Framework\TestCase;

final class EntkalkungsgrenzeTest extends TestCase
{
    public function test_S22_lehnt_grenze_null_ab(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Entkalkungsgrenze(0);
    }

    public function test_S22_lehnt_negative_grenze_ab(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Entkalkungsgrenze(-1);
    }

    public function test_S22_ist_erreicht_ab_der_grenze(): void
    {
        $grenze = new Entkalkungsgrenze(3);

        self::assertFalse($grenze->istErreichtBei(2));
        self::assertTrue($grenze->istErreichtBei(3));
        self::assertTrue($grenze->istErreichtBei(4));
    }

    public function test_grenze_mit_dem_maximum_ist_erlaubt(): void
    {
        self::assertSame(10_000, (new Entkalkungsgrenze(Entkalkungsgrenze::MAXIMUM_BEZUEGE))->bezuege);
    }

    public function test_grenze_ueber_dem_maximum_wird_abgelehnt(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Entkalkungsgrenze(Entkalkungsgrenze::MAXIMUM_BEZUEGE + 1);
    }
}
