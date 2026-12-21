<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Domain;

final class Maschine
{
    private const NAME_MAXIMUM = 100;

    private int $bezuege = 0;

    /** Zählt jede gespeicherte Änderung; nur für das optimistische Sperren der Persistenz. */
    private int $version = 1;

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
        if (!mb_check_encoding($name, 'UTF-8') || str_contains($name, "\0")) {
            throw new UngueltigerWert('Maschinenname muss gültiges UTF-8 ohne Nullzeichen sein.');
        }
        if (mb_strlen($name, 'UTF-8') > self::NAME_MAXIMUM) {
            throw new UngueltigerWert('Maschinenname darf höchstens 100 Zeichen lang sein.');
        }
        if (!$tankMaximum->reichtFuer(Getraenk::groessterWasserbedarf())) {
            throw new UngueltigerWert('Der Tank muss für das wasserreichste Getränk reichen.');
        }
        if (!$behaelterMaximum->reichtFuer(Getraenk::groessterBohnenbedarf())) {
            throw new UngueltigerWert('Der Bohnenbehälter muss für das bohnenreichste Getränk reichen.');
        }

        return new self($kennung, $name, $tankMaximum, $behaelterMaximum, $entkalkungsgrenze, $tankMaximum, $behaelterMaximum);
    }

    public function bruehen(Getraenk $getraenk, Benutzername $bezogenVon, \DateTimeImmutable $bezogenAm): void
    {
        $hindernis = $this->bezugsHindernis($getraenk);
        if ($hindernis !== null) {
            throw $hindernis;
        }

        $this->wasser = $this->wasser->minus($getraenk->wasser());
        $this->bohnen = $this->bohnen->minus($getraenk->bohnen());
        ++$this->bezuege;
        $this->ereignisse[] = new KaffeeBezogen($this->kennung, $getraenk, $bezogenVon, $bezogenAm);
    }

    /** Warum dieses Getränk jetzt nicht geht; `null`, wenn es geht. Dieselbe Prüfung wie in `bruehen`. */
    public function bezugsHindernis(Getraenk $getraenk): ?BezugAbgelehnt
    {
        return match (true) {
            $this->entkalkungsgrenze->istErreichtBei($this->bezuege) => BezugAbgelehnt::weilEntkalkenFaellig(),
            !$this->wasser->reichtFuer($getraenk->wasser()) => BezugAbgelehnt::weilWasserFehlt($getraenk),
            !$this->bohnen->reichtFuer($getraenk->bohnen()) => BezugAbgelehnt::weilBohnenFehlen($getraenk),
            default => null,
        };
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
