<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

final readonly class Bohnenmenge
{
    public const MAXIMUM_GRAMM = 5_000;

    public function __construct(public int $gramm)
    {
        if ($gramm < 0) {
            throw new UngueltigerWert('Bohnenmenge darf nicht negativ sein.');
        }
        if ($gramm > self::MAXIMUM_GRAMM) {
            throw new UngueltigerWert('Bohnenmenge darf höchstens 5000 g betragen.');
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
