<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

final class MaschineNichtGefunden extends \DomainException
{
    public static function mit(MaschinenKennung $kennung): self
    {
        return new self(sprintf('Maschine "%s" gibt es nicht.', $kennung->wert));
    }
}
