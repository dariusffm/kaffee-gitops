<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

interface MaschinenRepository
{
    /** @throws MaschineNichtGefunden */
    public function hole(MaschinenKennung $kennung): Maschine;

    /** @return list<Maschine> */
    public function alle(): array;

    public function gibt(MaschinenKennung $kennung): bool;

    /** @throws GleichzeitigGeaendert wenn die Maschine seit dem Laden anderweitig gespeichert wurde */
    public function speichere(Maschine $maschine): void;
}
