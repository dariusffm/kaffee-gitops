<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Infrastructure;

use PHPUnit\Framework\TestCase;

final class DatenbankSchutzTest extends TestCase
{
    public function test_eine_fremde_datenbank_wird_auch_mit_freigabe_abgelehnt(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('"anderesprojekt_test"');

        DatenbankTestCase::stelleSicherDassTestdatenbank('anderesprojekt_test', 'ja');
    }

    public function test_die_richtige_datenbank_ohne_freigabe_wird_abgelehnt(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('KAFFEE_WEGWERF_DATENBANK=ja fehlt');

        DatenbankTestCase::stelleSicherDassTestdatenbank('kaffee_test', false);
    }

    public function test_die_richtige_datenbank_mit_falscher_freigabe_wird_abgelehnt(): void
    {
        $this->expectException(\RuntimeException::class);

        DatenbankTestCase::stelleSicherDassTestdatenbank('kaffee_test', 'nein');
    }

    public function test_richtiger_name_und_freigabe_werden_akzeptiert(): void
    {
        DatenbankTestCase::stelleSicherDassTestdatenbank('kaffee_test', 'ja');

        $this->addToAssertionCount(1);
    }
}
