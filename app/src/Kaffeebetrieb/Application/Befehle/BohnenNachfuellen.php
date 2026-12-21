<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Befehle;

final readonly class BohnenNachfuellen
{
    public function __construct(public string $kennung)
    {
    }
}
