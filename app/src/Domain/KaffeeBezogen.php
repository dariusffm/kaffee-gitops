<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class KaffeeBezogen
{
    public \DateTimeImmutable $bezogenAm;

    public function __construct(
        public MaschinenKennung $kennung,
        public Getraenk $getraenk,
        public string $bezogenVon,
        \DateTimeImmutable $bezogenAm,
    ) {
        $this->bezogenAm = $bezogenAm->setTimezone(new \DateTimeZone('UTC'));
    }
}
