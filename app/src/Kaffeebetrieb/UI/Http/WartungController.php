<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\UI\Http;

use App\Kaffeebetrieb\Application\Befehle\BohnenNachfuellen;
use App\Kaffeebetrieb\Application\Befehle\BohnenNachfuellenHandler;
use App\Kaffeebetrieb\Application\Befehle\Entkalken;
use App\Kaffeebetrieb\Application\Befehle\EntkalkenHandler;
use App\Kaffeebetrieb\Application\Befehle\WasserNachfuellen;
use App\Kaffeebetrieb\Application\Befehle\WasserNachfuellenHandler;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BARISTA')]
final class WartungController extends AktionsController
{
    public function __construct(
        private readonly WasserNachfuellenHandler $wasserNachfuellen,
        private readonly BohnenNachfuellenHandler $bohnenNachfuellen,
        private readonly EntkalkenHandler $entkalken,
    ) {
    }

    #[Route('/maschinen/{kennung}/wartung/{aktion}', name: 'app_wartung', requirements: ['kennung' => '[a-z0-9-]{1,40}', 'aktion' => 'wasser|bohnen|entkalken'], methods: ['POST'])]
    #[IsCsrfTokenValid('wartung', tokenKey: '_token')]
    public function __invoke(string $kennung, string $aktion): RedirectResponse
    {
        return match ($aktion) {
            'wasser' => $this->ausfuehren(fn () => ($this->wasserNachfuellen)(new WasserNachfuellen($kennung)), 'Wasser nachgefüllt.'),
            'bohnen' => $this->ausfuehren(fn () => ($this->bohnenNachfuellen)(new BohnenNachfuellen($kennung)), 'Bohnen nachgefüllt.'),
            'entkalken' => $this->ausfuehren(fn () => ($this->entkalken)(new Entkalken($kennung)), 'Entkalkt.'),
        };
    }
}
