<?php

declare(strict_types=1);

namespace App\Domain;

final class Maschine
{
    private int $bezuege = 0;

    /** @var list<KaffeeBezogen> */
    private array $ereignisse = [];

    private function __construct(
        private readonly MaschinenKennung $kennung,
        private readonly string $name,
        private readonly Wassermenge $tankMaximum,
        private readonly Bohnenmenge $behaelterMaximum,
        private readonly Entkalkungsgrenze $entkalkungsgrenze,
        private Wassermenge $wasser,
        private Bohnenmenge $bohnen,
    ) {
    }

    public static function einrichten(
        MaschinenKennung $kennung,
        string $name,
        Wassermenge $tankMaximum,
        Bohnenmenge $behaelterMaximum,
        Entkalkungsgrenze $entkalkungsgrenze,
    ): self {
        if (trim($name) === '') {
            throw new UngueltigerWert('Maschinenname darf nicht leer sein.');
        }

        return new self($kennung, $name, $tankMaximum, $behaelterMaximum, $entkalkungsgrenze, $tankMaximum, $behaelterMaximum);
    }

    public function bruehen(Getraenk $getraenk, string $bezogenVon, \DateTimeImmutable $bezogenAm): void
    {
        if (trim($bezogenVon) === '') {
            throw new UngueltigerWert('Benutzername darf nicht leer sein.');
        }
        if ($this->entkalkungsgrenze->istErreichtBei($this->bezuege)) {
            throw BezugAbgelehnt::weilEntkalkenFaellig();
        }
        if (!$this->wasser->reichtFuer($getraenk->wasser())) {
            throw BezugAbgelehnt::weilWasserFehlt($getraenk);
        }
        if (!$this->bohnen->reichtFuer($getraenk->bohnen())) {
            throw BezugAbgelehnt::weilBohnenFehlen($getraenk);
        }

        $this->wasser = $this->wasser->minus($getraenk->wasser());
        $this->bohnen = $this->bohnen->minus($getraenk->bohnen());
        ++$this->bezuege;
        $this->ereignisse[] = new KaffeeBezogen($this->kennung, $getraenk, $bezogenVon, $bezogenAm);
    }

    public function wasserNachfuellen(): void
    {
        $this->wasser = $this->tankMaximum;
    }

    public function bohnenNachfuellen(): void
    {
        $this->bohnen = $this->behaelterMaximum;
    }

    public function entkalken(): void
    {
        $this->bezuege = 0;
    }

    public function zustand(): Zustand
    {
        return match (true) {
            $this->entkalkungsgrenze->istErreichtBei($this->bezuege) => Zustand::BitteEntkalken,
            !$this->wasser->reichtFuer(Getraenk::kleinstesWasser()) => Zustand::WasserLeer,
            !$this->bohnen->reichtFuer(Getraenk::kleinsteBohnen()) => Zustand::BohnenLeer,
            default => Zustand::Bereit,
        };
    }

    /** @return list<KaffeeBezogen> */
    public function ereignisseAbholen(): array
    {
        $ereignisse = $this->ereignisse;
        $this->ereignisse = [];

        return $ereignisse;
    }

    public function kennung(): MaschinenKennung
    {
        return $this->kennung;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function wasser(): Wassermenge
    {
        return $this->wasser;
    }

    public function bohnen(): Bohnenmenge
    {
        return $this->bohnen;
    }

    public function bezuege(): int
    {
        return $this->bezuege;
    }

    public function tankMaximum(): Wassermenge
    {
        return $this->tankMaximum;
    }

    public function behaelterMaximum(): Bohnenmenge
    {
        return $this->behaelterMaximum;
    }

    public function entkalkungsgrenze(): Entkalkungsgrenze
    {
        return $this->entkalkungsgrenze;
    }
}
