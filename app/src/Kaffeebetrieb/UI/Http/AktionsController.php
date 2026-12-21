<?php

declare(strict_types=1);

namespace App\Kaffeebetrieb\UI\Http;

use App\Kaffeebetrieb\Domain\BezugAbgelehnt;
use App\Kaffeebetrieb\Domain\GleichzeitigGeaendert;
use App\Kaffeebetrieb\Domain\MaschineNichtGefunden;
use App\Kaffeebetrieb\Domain\UngueltigerWert;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Gemeinsame Übersetzung für alle Aktionen (Post/Redirect/Get): Fachliche Ablehnungen werden zur
 * Meldung auf dem Dashboard, Unbekanntes zu 404 und ungültige Eingaben zu 400.
 */
abstract class AktionsController extends AbstractController
{
    protected const MELDUNG_GLEICHZEITIG = 'Bitte nochmal versuchen.';

    /** @param \Closure(): void $aktion */
    protected function ausfuehren(\Closure $aktion, string $erfolgsmeldung): RedirectResponse
    {
        try {
            $aktion();
            $this->addFlash('erfolg', $erfolgsmeldung);
        } catch (BezugAbgelehnt $abgelehnt) {
            $this->addFlash('fehler', $abgelehnt->getMessage());
        } catch (GleichzeitigGeaendert) {
            $this->addFlash('fehler', self::MELDUNG_GLEICHZEITIG);
        } catch (MaschineNichtGefunden $nichtGefunden) {
            throw $this->createNotFoundException($nichtGefunden->getMessage(), $nichtGefunden);
        } catch (UngueltigerWert $ungueltig) {
            throw new BadRequestHttpException($ungueltig->getMessage(), $ungueltig);
        }

        return $this->redirectToRoute('app_dashboard');
    }
}
