<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Befehle;

use App\Kaffeebetrieb\Domain\Getraenk;

final readonly class KaffeeBruehen
{
    public function __construct(
        public string $kennung,
        public Getraenk $getraenk,
        public string $bezogenVon,
    ) {
    }
}
