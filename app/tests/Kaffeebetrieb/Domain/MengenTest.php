<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Domain;

use App\Kaffeebetrieb\Domain\Bohnenmenge;
use App\Kaffeebetrieb\Domain\UngueltigerWert;
use App\Kaffeebetrieb\Domain\Wassermenge;
use PHPUnit\Framework\TestCase;

final class MengenTest extends TestCase
{
    public function test_wassermenge_lehnt_negative_menge_ab(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Wassermenge(-1);
    }

    public function test_bohnenmenge_lehnt_negative_menge_ab(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Bohnenmenge(-1);
    }

    public function test_wassermenge_unterlauf_wirft_ausnahme(): void
    {
        $this->expectException(UngueltigerWert::class);

        (new Wassermenge(10))->minus(new Wassermenge(11));
    }

    public function test_bohnenmenge_unterlauf_wirft_ausnahme(): void
    {
        $this->expectException(UngueltigerWert::class);

        (new Bohnenmenge(10))->minus(new Bohnenmenge(11));
    }

    public function test_S8_exakt_passende_menge_ergibt_null(): void
    {
        self::assertSame(0, (new Wassermenge(40))->minus(new Wassermenge(40))->milliliter);
        self::assertSame(0, (new Bohnenmenge(8))->minus(new Bohnenmenge(8))->gramm);
    }

    public function test_menge_null_ist_erlaubt_und_reicht_nicht(): void
    {
        self::assertFalse((new Wassermenge(0))->reichtFuer(new Wassermenge(1)));
        self::assertTrue((new Wassermenge(0))->reichtFuer(new Wassermenge(0)));
    }

    public function test_reicht_fuer_bei_gleicher_menge(): void
    {
        self::assertTrue((new Bohnenmenge(8))->reichtFuer(new Bohnenmenge(8)));
        self::assertFalse((new Bohnenmenge(7))->reichtFuer(new Bohnenmenge(8)));
    }

    public function test_wassermenge_mit_dem_maximum_ist_erlaubt(): void
    {
        self::assertSame(20_000, (new Wassermenge(Wassermenge::MAXIMUM_MILLILITER))->milliliter);
    }

    public function test_wassermenge_ueber_dem_maximum_wird_abgelehnt(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Wassermenge(Wassermenge::MAXIMUM_MILLILITER + 1);
    }

    public function test_bohnenmenge_mit_dem_maximum_ist_erlaubt(): void
    {
        self::assertSame(5_000, (new Bohnenmenge(Bohnenmenge::MAXIMUM_GRAMM))->gramm);
    }

    public function test_bohnenmenge_ueber_dem_maximum_wird_abgelehnt(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Bohnenmenge(Bohnenmenge::MAXIMUM_GRAMM + 1);
    }
}
