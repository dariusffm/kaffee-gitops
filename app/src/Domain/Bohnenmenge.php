<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Bohnenmenge
{
    public function __construct(public int $gramm)
    {
        if ($gramm < 0) {
            throw new UngueltigerWert('Bohnenmenge darf nicht negativ sein.');
        }
    }

    public function minus(self $andere): self
    {
        return new self($this->gramm - $andere->gramm);
    }

    public function reichtFuer(self $bedarf): bool
    {
        return $this->gramm >= $bedarf->gramm;
    }
}
