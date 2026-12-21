<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Domain;

use App\Kaffeebetrieb\Domain\Benutzername;
use App\Kaffeebetrieb\Domain\UngueltigerWert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BenutzernameTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function leereNamen(): iterable
    {
        yield 'leer' => [''];
        yield 'nur Leerzeichen' => ['   '];
    }

    #[DataProvider('leereNamen')]
    public function test_leerer_benutzername_wird_abgelehnt(string $name): void
    {
        $this->expectException(UngueltigerWert::class);

        new Benutzername($name);
    }

    public function test_benutzername_ueber_180_zeichen_wird_abgelehnt(): void
    {
        $this->expectException(UngueltigerWert::class);

        new Benutzername(str_repeat('a', 181));
    }

    public function test_benutzername_mit_180_zeichen_ist_erlaubt(): void
    {
        self::assertSame(180, mb_strlen((new Benutzername(str_repeat('ä', 180)))->wert, 'UTF-8'));
    }

    /** @return iterable<string, array{string}> */
    public static function nichtSpeicherbareNamen(): iterable
    {
        yield 'ungültiges UTF-8' => ["anna\xC3\x28"];
        yield 'Nullzeichen' => ["anna\0b"];
    }

    #[DataProvider('nichtSpeicherbareNamen')]
    public function test_benutzername_mit_ungueltigem_utf8_oder_nullzeichen_wird_abgelehnt(string $name): void
    {
        $this->expectException(UngueltigerWert::class);

        new Benutzername($name);
    }
}
