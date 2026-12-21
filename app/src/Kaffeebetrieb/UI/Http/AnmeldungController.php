<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\UI\Http;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/** Die Prüfung der Zugangsdaten macht `form_login` der Firewall; dieser Controller zeigt nur das Formular. */
final class AnmeldungController extends AbstractController
{
    private const FALSCHE_ANGABEN = 'Benutzername oder Passwort falsch.';
    private const ZU_VIELE_VERSUCHE = 'Zu viele Anmeldeversuche. Bitte in einer Minute nochmal versuchen.';
    private const FORMULAR_ABGELAUFEN = 'Das Formular ist nicht mehr gültig. Bitte nochmal versuchen.';

    #[Route('/anmelden', name: 'app_anmelden', methods: ['GET', 'POST'])]
    public function anmelden(AuthenticationUtils $anmeldung): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('anmelden.html.twig', [
            'benutzername' => $anmeldung->getLastUsername(),
            'fehler' => $this->meldungZu($anmeldung->getLastAuthenticationError()),
        ]);
    }

    private function meldungZu(?AuthenticationException $fehler): ?string
    {
        return match (true) {
            $fehler === null => null,
            $fehler instanceof TooManyLoginAttemptsAuthenticationException => self::ZU_VIELE_VERSUCHE,
            $fehler instanceof InvalidCsrfTokenException => self::FORMULAR_ABGELAUFEN,
            default => self::FALSCHE_ANGABEN,
        };
    }
}
