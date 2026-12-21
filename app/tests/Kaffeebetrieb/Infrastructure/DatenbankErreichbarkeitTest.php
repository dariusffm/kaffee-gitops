<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Infrastructure;

use App\Kaffeebetrieb\Infrastructure\Doctrine\DbalDatenbankErreichbarkeit;
use Doctrine\DBAL\DriverManager;

final class DatenbankErreichbarkeitTest extends DatenbankTestCase
{
    public function test_S18_eine_erreichbare_datenbank_ist_erreichbar(): void
    {
        self::assertTrue((new DbalDatenbankErreichbarkeit($this->verbindung()))->istErreichbar());
    }

    public function test_S18_eine_unerreichbare_datenbank_ist_nicht_erreichbar_und_wirft_nicht(): void
    {
        $verbindung = DriverManager::getConnection(['driver' => 'pdo_pgsql', 'host' => '127.0.0.1', 'port' => 1, 'user' => 'niemand', 'password' => 'geheim', 'dbname' => 'kaffee_test']);

        self::assertFalse((new DbalDatenbankErreichbarkeit($verbindung))->istErreichbar());
    }
}
