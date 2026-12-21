<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Entkalkungsgrenze
{
    public function __construct(public int $bezuege)
    {
        if ($bezuege <= 0) {
            throw new UngueltigerWert('Entkalkungsgrenze muss größer als 0 sein.');
        }
    }

    public function istErreichtBei(int $bezuege): bool
    {
        return $bezuege >= $this->bezuege;
    }
}
