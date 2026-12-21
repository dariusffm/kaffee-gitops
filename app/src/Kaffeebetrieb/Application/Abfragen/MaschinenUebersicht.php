<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Abfragen;

use App\Kaffeebetrieb\Domain\Zustand;

/** Lesemodell für die Kachel einer Maschine; die Oberfläche bekommt nie das Aggregat. */
final readonly class MaschinenUebersicht
{
    public function __construct(
        public string $kennung,
        public string $name,
        public int $wasser,
        public int $wasserMaximum,
        public int $bohnen,
        public int $bohnenMaximum,
        public int $bezuege,
        public int $entkalkungsgrenze,
        public Zustand $zustand,
        /** @var list<GetraenkAuswahl> */
        public array $getraenke,
    ) {
    }
}
