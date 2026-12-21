<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\UI;

use App\Kaffeebetrieb\Domain\Getraenk;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;
use PHPUnit\Framework\Attributes\DataProvider;

final class BruehenTest extends OberflaechenTestCase
{
    public function test_S4_espresso_waehlen_leitet_aufs_dashboard_mit_erfolgsmeldung_und_senkt_die_fuellstaende(): void
    {
        self::mockTime('2026-12-21 10:30:00 UTC');
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();
        $seite = $this->client->request('GET', '/');

        $this->client->submit($seite->filter('[data-maschine="flur"] button[value="Espresso"]')->form());

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-meldung="erfolg"]', 'Espresso bezogen.');
        self::assertSelectorTextContains('[data-maschine="flur"] [data-fuellstand="wasser"]', '1960 von 2000 ml');
        self::assertSelectorTextContains('[data-maschine="flur"] [data-verlauf] li', 'kaffeetrinker');
        self::assertSelectorTextContains('[data-maschine="flur"] [data-verlauf] li', '11:30');
    }

    public function test_S5_zu_wenig_wasser_zeigt_eine_fehlermeldung_und_aendert_nichts(): void
    {
        $this->maschineEinrichten('flur', 'Flur', 200);
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->alsKaffeetrinker();
        $seite = $this->client->request('GET', '/');
        $token = $this->tokenAus($seite, '[data-maschine="flur"]');

        $this->client->request('POST', '/maschinen/flur/bruehen', ['getraenk' => 'Cappuccino', '_token' => $token]);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-meldung="fehler"]', 'Zu wenig Wasser für Cappuccino');
        self::assertSame(120, $this->maschine()->wasser()->milliliter);
        self::assertSame(2, $this->maschine()->bezuege());
    }

    public function test_S23_ein_gleichzeitiger_bezug_zeigt_bitte_nochmal_versuchen_ohne_500(): void
    {
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();
        $seite = $this->client->request('GET', '/');
        $token = $this->tokenAus($seite, '[data-maschine="flur"]');
        $this->client->disableReboot();
        $this->client->getContainer()->get('doctrine')->getManager()->getEventManager()->addEventListener(
            Events::postLoad,
            new class {
                private bool $erledigt = false;

                /** Ein zweiter Nutzer speichert, kurz nachdem dieser Request die Maschine geladen hat. */
                public function postLoad(PostLoadEventArgs $ereignis): void
                {
                    if ($this->erledigt) {
                        return;
                    }
                    $this->erledigt = true;
                    $ereignis->getObjectManager()->getConnection()->executeStatement('UPDATE maschine SET version = version + 1');
                }
            },
        );

        $this->client->request('POST', '/maschinen/flur/bruehen', ['getraenk' => 'Espresso', '_token' => $token]);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-meldung="fehler"]', 'Bitte nochmal versuchen.');
        self::assertSame(0, $this->maschine()->bezuege());
    }

    public function test_S30_eine_unbekannte_maschine_ergibt_404(): void
    {
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();
        $seite = $this->client->request('GET', '/');
        $token = $this->tokenAus($seite, '[data-maschine="flur"]');

        $this->client->request('POST', '/maschinen/gibt-es-nicht/bruehen', ['getraenk' => 'Espresso', '_token' => $token]);

        self::assertResponseStatusCodeSame(404);
    }

    public function test_S30_eine_ungueltige_kennung_ergibt_404(): void
    {
        $this->alsKaffeetrinker();

        $this->client->request('POST', '/maschinen/GROSS_und%20Leer/bruehen', ['getraenk' => 'Espresso', '_token' => 'csrf-token']);

        self::assertResponseStatusCodeSame(404);
    }

    #[DataProvider('ungueltigeGetraenke')]
    public function test_S30_ein_unbekanntes_getraenk_ergibt_400_und_aendert_nichts(mixed $getraenk): void
    {
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();
        $seite = $this->client->request('GET', '/');
        $token = $this->tokenAus($seite, '[data-maschine="flur"]');

        $this->client->request('POST', '/maschinen/flur/bruehen', ['getraenk' => $getraenk, '_token' => $token]);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(0, $this->maschine()->bezuege());
    }

    /** @return iterable<string, array{mixed}> */
    public static function ungueltigeGetraenke(): iterable
    {
        yield 'unbekannt' => ['Latte'];
        yield 'leer' => [''];
        yield 'Liste' => [['Espresso']];
    }

    public function test_S15_ohne_gueltiges_csrf_token_wird_nicht_gebruehen(): void
    {
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();

        $this->client->request('POST', '/maschinen/flur/bruehen', ['getraenk' => 'Espresso', '_token' => 'zu-kurz']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/maschinen/flur/bruehen', ['getraenk' => 'Espresso']);
        self::assertResponseStatusCodeSame(403);

        $this->vonFremderSeite();
        $this->client->request('POST', '/maschinen/flur/bruehen', ['getraenk' => 'Espresso', '_token' => 'csrf-token']);
        self::assertResponseStatusCodeSame(403);

        self::assertSame(0, $this->maschine()->bezuege());
    }

    public function test_S13_das_bruehen_verlangt_eine_anmeldung(): void
    {
        $this->maschineEinrichten();

        $this->client->request('POST', '/maschinen/flur/bruehen', ['getraenk' => 'Espresso', '_token' => 'csrf-token']);

        self::assertResponseRedirects('/anmelden');
        self::assertSame(0, $this->maschine()->bezuege());
    }

    public function test_bruehen_ist_nur_per_post_erlaubt(): void
    {
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/maschinen/flur/bruehen');

        self::assertResponseStatusCodeSame(405);
    }
}
