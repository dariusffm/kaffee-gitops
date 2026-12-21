<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\UI\Http;

use App\Kaffeebetrieb\Application\Abfragen\DashboardAbfrage;
use App\Kaffeebetrieb\Application\Abfragen\MaschinenUebersicht;
use App\Kaffeebetrieb\Application\Abfragen\VerlaufAbfrage;
use App\Kaffeebetrieb\Application\Abfragen\VerlaufEintrag;
use App\Kaffeebetrieb\Application\Abfragen\Verlaufslaenge;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    private const VERLAUFSEINTRAEGE = 10;

    public function __construct(private readonly DashboardAbfrage $dashboard, private readonly VerlaufAbfrage $verlauf)
    {
    }

    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function dashboard(): Response
    {
        return $this->render('dashboard/index.html.twig', $this->anzeige());
    }

    /** Nur der Kachelbereich; die Seite lädt ihn alle paar Sekunden neu (Turbo-Frame). */
    #[Route('/maschinen', name: 'app_maschinen', methods: ['GET'])]
    public function maschinen(): Response
    {
        return $this->render('dashboard/_maschinen.html.twig', $this->anzeige());
    }

    /** @return array{maschinen: list<MaschinenUebersicht>, verlaeufe: array<string, list<VerlaufEintrag>>} */
    private function anzeige(): array
    {
        $maschinen = ($this->dashboard)();
        $verlaeufe = [];
        foreach ($maschinen as $maschine) {
            $verlaeufe[$maschine->kennung] = $this->verlauf->neueste(new MaschinenKennung($maschine->kennung), new Verlaufslaenge(self::VERLAUFSEINTRAEGE));
        }

        return ['maschinen' => $maschinen, 'verlaeufe' => $verlaeufe];
    }
}
