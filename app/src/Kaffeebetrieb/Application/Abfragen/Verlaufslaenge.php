<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Abfragen;

use App\Kaffeebetrieb\Domain\UngueltigerWert;

final readonly class Verlaufslaenge
{
    private const MAXIMUM = 100;

    public function __construct(public int $anzahl)
    {
        if ($anzahl < 1) {
            throw new UngueltigerWert('Der Verlauf zeigt mindestens einen Eintrag.');
        }
        if ($anzahl > self::MAXIMUM) {
            throw new UngueltigerWert('Der Verlauf zeigt höchstens 100 Einträge.');
        }
    }
}
