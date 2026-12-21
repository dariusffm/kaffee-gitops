<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Befehle;

use App\Kaffeebetrieb\Domain\GleichzeitigGeaendert;
use App\Kaffeebetrieb\Domain\MaschineNichtGefunden;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Domain\MaschinenRepository;

final readonly class WasserNachfuellenHandler
{
    public function __construct(private MaschinenRepository $maschinen)
    {
    }

    /** @throws MaschineNichtGefunden|GleichzeitigGeaendert */
    public function __invoke(WasserNachfuellen $befehl): void
    {
        $maschine = $this->maschinen->hole(new MaschinenKennung($befehl->kennung));
        $maschine->wasserNachfuellen();
        $this->maschinen->speichere($maschine);
    }
}
