<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

final readonly class Entkalkungsgrenze
{
    public const MAXIMUM_BEZUEGE = 10_000;

    public function __construct(public int $bezuege)
    {
        if ($bezuege <= 0) {
            throw new UngueltigerWert('Entkalkungsgrenze muss größer als 0 sein.');
        }
        if ($bezuege > self::MAXIMUM_BEZUEGE) {
            throw new UngueltigerWert('Entkalkungsgrenze darf höchstens 10000 Bezüge betragen.');
        }
    }

    public function istErreichtBei(int $bezuege): bool
    {
        return $bezuege >= $this->bezuege;
    }
}
