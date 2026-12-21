<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\UI\Http;

use App\Kaffeebetrieb\Application\Befehle\KaffeeBruehen;
use App\Kaffeebetrieb\Application\Befehle\KaffeeBruehenHandler;
use App\Kaffeebetrieb\Domain\Getraenk;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class BruehenController extends AktionsController
{
    public function __construct(private readonly KaffeeBruehenHandler $kaffeeBruehen)
    {
    }

    #[Route('/maschinen/{kennung}/bruehen', name: 'app_bruehen', requirements: ['kennung' => '[a-z0-9-]{1,40}'], methods: ['POST'])]
    #[IsCsrfTokenValid('bruehen', tokenKey: '_token')]
    public function __invoke(string $kennung, Request $anfrage): RedirectResponse
    {
        $getraenk = Getraenk::tryFrom($anfrage->request->getString('getraenk'))
            ?? throw new BadRequestHttpException('Dieses Getränk gibt es nicht.');
        $benutzer = $this->getUser()?->getUserIdentifier() ?? throw $this->createAccessDeniedException();

        return $this->ausfuehren(
            fn () => ($this->kaffeeBruehen)(new KaffeeBruehen($kennung, $getraenk, $benutzer)),
            sprintf('%s bezogen.', $getraenk->value),
        );
    }
}
