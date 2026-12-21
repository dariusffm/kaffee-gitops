<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Befehle;

use App\Kaffeebetrieb\Domain\Bohnenmenge;
use App\Kaffeebetrieb\Domain\Entkalkungsgrenze;
use App\Kaffeebetrieb\Domain\Maschine;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Domain\MaschinenRepository;
use App\Kaffeebetrieb\Domain\Wassermenge;

final readonly class MaschinenEinrichtenHandler
{
    public function __construct(private MaschinenRepository $maschinen)
    {
    }

    /** Legt die Maschine nur an, wenn es sie noch nicht gibt; Bestehendes bleibt unverändert. */
    public function __invoke(MaschinenEinrichten $befehl): void
    {
        $kennung = new MaschinenKennung($befehl->kennung);
        if ($this->maschinen->gibt($kennung)) {
            return;
        }

        $this->maschinen->speichere(Maschine::einrichten(
            $kennung,
            $befehl->name,
            new Wassermenge($befehl->tankMilliliter),
            new Bohnenmenge($befehl->behaelterGramm),
            new Entkalkungsgrenze($befehl->entkalkungsgrenze),
        ));
    }
}
