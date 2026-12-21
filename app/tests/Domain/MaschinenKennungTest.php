<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\MaschinenKennung;
use App\Domain\UngueltigerWert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MaschinenKennungTest extends TestCase
{
    public function test_S29_nimmt_einen_gueltigen_slug_an(): void
    {
        self::assertSame('flur-1', (new MaschinenKennung('flur-1'))->wert);
    }

    public function test_S29_nimmt_genau_40_zeichen_an(): void
    {
        $kennung = new MaschinenKennung(str_repeat('a', 40));

        self::assertSame(40, strlen($kennung->wert));
    }

    /** @return iterable<string, array{string}> */
    public static function ungueltigeKennungen(): iterable
    {
        yield 'Grossbuchstabe und Leerzeichen' => ['Flur 1'];
        yield 'Grossbuchstaben' => ['FLUR'];
        yield 'leer' => [''];
        yield 'mehr als 40 Zeichen' => [str_repeat('a', 41)];
        yield 'Pfadzeichen' => ['../etc'];
    }

    #[DataProvider('ungueltigeKennungen')]
    public function test_S29_lehnt_ungueltige_kennung_ab(string $wert): void
    {
        $this->expectException(UngueltigerWert::class);

        new MaschinenKennung($wert);
    }
}
