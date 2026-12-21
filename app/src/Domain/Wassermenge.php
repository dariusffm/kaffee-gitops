<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Wassermenge
{
    public function __construct(public int $milliliter)
    {
        if ($milliliter < 0) {
            throw new UngueltigerWert('Wassermenge darf nicht negativ sein.');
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
