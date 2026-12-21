<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

final class GleichzeitigGeaendert extends \RuntimeException
{
    public static function bei(MaschinenKennung $kennung, ?\Throwable $ursache = null): self
    {
        return new self(sprintf('Maschine "%s" wurde gleichzeitig geändert.', $kennung->wert), 0, $ursache);
    }
}
