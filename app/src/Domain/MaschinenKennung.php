<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class MaschinenKennung
{
    private const MUSTER = '/^[a-z0-9-]{1,40}$/D';

    public function __construct(public string $wert)
    {
        if (preg_match(self::MUSTER, $wert) !== 1) {
            throw new UngueltigerWert('Kennung muss aus 1 bis 40 Zeichen [a-z0-9-] bestehen.');
        }
    }
}
