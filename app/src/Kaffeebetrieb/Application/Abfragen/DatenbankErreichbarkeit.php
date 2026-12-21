<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Abfragen;

/** Port für `/gesundheit`: Die Oberfläche fragt nur, ob die Daten erreichbar sind, nicht womit. */
interface DatenbankErreichbarkeit
{
    public function istErreichbar(): bool;
}
