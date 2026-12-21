<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Abfragen;

use App\Kaffeebetrieb\Domain\MaschinenKennung;

/** Port: Der Verlauf wird direkt aus der Datenbank gelesen, ohne die Maschine zu laden. */
interface VerlaufAbfrage
{
    /** @return list<VerlaufEintrag> neueste zuerst */
    public function neueste(MaschinenKennung $kennung, Verlaufslaenge $laenge): array;
}
