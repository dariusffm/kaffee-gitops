<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\UI\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Jede Antwort verbietet das Einbetten in fremde Seiten und das Erraten des Inhaltstyps.
 * Die Priorität liegt hinter Symfonys ErrorListener (-128), der die CSP im Debug-Betrieb von Fehlerseiten entfernt.
 */
#[AsEventListener(priority: -256)]
final class SchutzKopfzeilen
{
    private const KOPFZEILEN = [
        'X-Frame-Options' => 'DENY',
        'Content-Security-Policy' => "frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
    ];

    public function __invoke(ResponseEvent $ereignis): void
    {
        if (!$ereignis->isMainRequest()) {
            return;
        }

        $ereignis->getResponse()->headers->add(self::KOPFZEILEN);
    }
}
