<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

final class BezugAbgelehnt extends \DomainException
{
    public static function weilEntkalkenFaellig(): self
    {
        return new self('Bitte entkalken');
    }

    public static function weilWasserFehlt(Getraenk $getraenk): self
    {
        return new self(sprintf('Zu wenig Wasser für %s', $getraenk->value));
    }

    public static function weilBohnenFehlen(Getraenk $getraenk): self
    {
        return new self(sprintf('Zu wenig Bohnen für %s', $getraenk->value));
    }
}
