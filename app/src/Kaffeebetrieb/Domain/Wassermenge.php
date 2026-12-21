<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

final readonly class Wassermenge
{
    public const MAXIMUM_MILLILITER = 20_000;

    public function __construct(public int $milliliter)
    {
        if ($milliliter < 0) {
            throw new UngueltigerWert('Wassermenge darf nicht negativ sein.');
        }
        if ($milliliter > self::MAXIMUM_MILLILITER) {
            throw new UngueltigerWert('Wassermenge darf höchstens 20000 ml betragen.');
        }
    }

    public function minus(self $andere): self
    {
        return new self($this->milliliter - $andere->milliliter);
    }

    public function reichtFuer(self $bedarf): bool
    {
        return $this->milliliter >= $bedarf->milliliter;
    }
}
