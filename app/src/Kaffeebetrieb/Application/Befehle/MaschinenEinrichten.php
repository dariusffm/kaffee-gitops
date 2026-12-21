<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Befehle;

final readonly class MaschinenEinrichten
{
    public function __construct(
        public string $kennung,
        public string $name,
        public int $tankMilliliter,
        public int $behaelterGramm,
        public int $entkalkungsgrenze,
    ) {
    }
}
