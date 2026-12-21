<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Abfragen;

use App\Kaffeebetrieb\Domain\Getraenk;

/** Ein Getränk auf der Kachel: `grund` ist `null`, wenn die Maschine es jetzt ausgeben kann. */
final readonly class GetraenkAuswahl
{
    public function __construct(public Getraenk $getraenk, public ?string $grund)
    {
    }

    public function moeglich(): bool
    {
        return $this->grund === null;
    }
}
