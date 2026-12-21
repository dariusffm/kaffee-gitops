<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\Application\Befehle;

use App\Kaffeebetrieb\Domain\Benutzername;
use App\Kaffeebetrieb\Domain\BezugAbgelehnt;
use App\Kaffeebetrieb\Domain\GleichzeitigGeaendert;
use App\Kaffeebetrieb\Domain\MaschineNichtGefunden;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Domain\MaschinenRepository;
use Psr\Clock\ClockInterface;

final readonly class KaffeeBruehenHandler
{
    public function __construct(private MaschinenRepository $maschinen, private ClockInterface $uhr)
    {
    }

    /** @throws MaschineNichtGefunden|BezugAbgelehnt|GleichzeitigGeaendert */
    public function __invoke(KaffeeBruehen $befehl): void
    {
        $maschine = $this->maschinen->hole(new MaschinenKennung($befehl->kennung));
        $maschine->bruehen($befehl->getraenk, new Benutzername($befehl->bezogenVon), $this->uhr->now());
        $this->maschinen->speichere($maschine);
    }
}
