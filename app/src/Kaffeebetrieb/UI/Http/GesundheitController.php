<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\UI\Http;

use App\Kaffeebetrieb\Application\Abfragen\DatenbankErreichbarkeit;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Prüfpunkt für den Betrieb; er liegt vor der Firewall (kein Login, keine Sitzung) und zeigt keine Daten. */
final readonly class GesundheitController
{
    public function __construct(private DatenbankErreichbarkeit $datenbank)
    {
    }

    /** Readiness: nur bei erreichbarer Datenbank. Die Liveness (/lebt) beantwortet PHP-FPM ohne die App. */
    #[Route('/gesundheit', name: 'app_gesundheit', methods: ['GET'])]
    public function gesundheit(): Response
    {
        return $this->datenbank->istErreichbar()
            ? $this->antwort('ok', Response::HTTP_OK)
            : $this->antwort('nicht bereit', Response::HTTP_SERVICE_UNAVAILABLE);
    }

    private function antwort(string $text, int $status): Response
    {
        return new Response($text, $status, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-store']);
    }
}
