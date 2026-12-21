<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Application;

use App\Kaffeebetrieb\Application\Abfragen\VerlaufAbfrage;
use App\Kaffeebetrieb\Application\Abfragen\VerlaufEintrag;
use App\Kaffeebetrieb\Application\Abfragen\Verlaufslaenge;
use App\Kaffeebetrieb\Domain\KaffeeBezogen;
use App\Kaffeebetrieb\Domain\Maschine;
use App\Kaffeebetrieb\Domain\MaschineNichtGefunden;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Domain\MaschinenRepository;

/**
 * Test-Double für beide Ports: speichert Maschinen im Speicher und merkt sich ihre Ereignisse als Verlauf.
 * Es gibt Kopien heraus und nimmt Kopien an, wie eine Datenbank: ohne speichere() bleibt eine Änderung unsichtbar.
 */
final class InMemoryMaschinen implements MaschinenRepository, VerlaufAbfrage
{
    /** @var array<string, Maschine> */
    private array $maschinen = [];

    /** @var list<KaffeeBezogen> */
    private array $verlauf = [];

    public function hole(MaschinenKennung $kennung): Maschine
    {
        return clone ($this->maschinen[$kennung->wert] ?? throw MaschineNichtGefunden::mit($kennung));
    }

    public function alle(): array
    {
        return array_map(static fn (Maschine $m): Maschine => clone $m, array_values($this->maschinen));
    }

    public function gibt(MaschinenKennung $kennung): bool
    {
        return isset($this->maschinen[$kennung->wert]);
    }

    public function speichere(Maschine $maschine): void
    {
        array_push($this->verlauf, ...$maschine->ereignisseAbholen());
        $this->maschinen[$maschine->kennung()->wert] = clone $maschine;
    }

    /** Hält den Portvertrag ein (neueste zuerst nach bezogenAm, höchstens Verlaufslänge); die Semantik prüft PersistenzTest gegen die echte Datenbank. */
    public function neueste(MaschinenKennung $kennung, Verlaufslaenge $laenge): array
    {
        $eintraege = array_reverse(array_values(array_filter($this->verlauf, static fn (KaffeeBezogen $e): bool => $e->kennung->wert === $kennung->wert)));
        // usort ist stabil: bei gleicher Zeit bleibt die neueste Einfügung vorn.
        usort($eintraege, static fn (KaffeeBezogen $a, KaffeeBezogen $b): int => $b->bezogenAm <=> $a->bezogenAm);

        return array_map(
            static fn (KaffeeBezogen $e): VerlaufEintrag => VerlaufEintrag::ausUtc($e->getraenk, $e->bezogenVon->wert, $e->bezogenAm),
            array_slice($eintraege, 0, $laenge->anzahl),
        );
    }
}
