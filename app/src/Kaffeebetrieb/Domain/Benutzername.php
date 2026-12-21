<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

final readonly class Benutzername
{
    private const MAXIMUM = 180;

    public function __construct(public string $wert)
    {
        if (trim($wert) === '') {
            throw new UngueltigerWert('Benutzername darf nicht leer sein.');
        }
        if (!mb_check_encoding($wert, 'UTF-8') || str_contains($wert, "\0")) {
            throw new UngueltigerWert('Benutzername muss gültiges UTF-8 ohne Nullzeichen sein.');
        }
        if (mb_strlen($wert, 'UTF-8') > self::MAXIMUM) {
            throw new UngueltigerWert('Benutzername darf höchstens 180 Zeichen lang sein.');
        }
    }
}
