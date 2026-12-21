<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

enum Zustand: string
{
    case BitteEntkalken = 'bitte-entkalken';
    case WasserLeer = 'wasser-leer';
    case BohnenLeer = 'bohnen-leer';
    case Bereit = 'bereit';
}
