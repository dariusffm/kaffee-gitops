<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Infrastructure\Doctrine;

use App\Kaffeebetrieb\Application\Abfragen\DatenbankErreichbarkeit;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

final readonly class DbalDatenbankErreichbarkeit implements DatenbankErreichbarkeit
{
    public function __construct(private Connection $verbindung)
    {
    }

    public function istErreichbar(): bool
    {
        try {
            $this->verbindung->executeQuery('SELECT 1')->fetchOne();
        } catch (Exception) {
            return false;
        }

        return true;
    }
}
