<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\UI;

use PHPUnit\Framework\Attributes\DataProvider;

final class AnmeldungTest extends OberflaechenTestCase
{
    private const FALSCHE_ANGABEN = 'Benutzername oder Passwort falsch.';

    /** @return iterable<string, array{string}> */
    public static function seiten(): iterable
    {
        yield 'Dashboard' => ['/'];
        yield 'Kachelbereich' => ['/maschinen'];
    }

    #[DataProvider('seiten')]
    public function test_S13_ohne_anmeldung_geht_es_zur_anmeldeseite(string $pfad): void
    {
        $this->client->request('GET', $pfad);

        self::assertResponseRedirects('/anmelden');
    }

    public function test_S13_anmeldeseite_gesundheit_und_lebt_sind_ohne_anmeldung_erreichbar(): void
    {
        $this->client->request('GET', '/anmelden');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/lebt');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/gesundheit');
        self::assertResponseIsSuccessful();
    }

    public function test_S14_falsches_passwort_und_unbekannter_benutzer_zeigen_dieselbe_meldung(): void
    {
        $this->anmeldenPerFormular('barista', 'falsch');
        $this->client->followRedirect();
        $beiFalschemPasswort = $this->client->getCrawler()->filter('[data-meldung="fehler"]')->text();

        $this->anmeldenPerFormular('gibt-es-nicht', self::TESTPASSWORT);
        $this->client->followRedirect();
        $beiUnbekanntemBenutzer = $this->client->getCrawler()->filter('[data-meldung="fehler"]')->text();

        self::assertSame(self::FALSCHE_ANGABEN, $beiFalschemPasswort);
        self::assertSame($beiFalschemPasswort, $beiUnbekanntemBenutzer);
    }

    public function test_S15_die_anmeldung_ohne_gueltiges_csrf_token_wird_abgelehnt(): void
    {
        $this->vonFremderSeite();

        $this->client->request('POST', '/anmelden', ['_username' => 'barista', '_password' => self::TESTPASSWORT, '_csrf_token' => 'csrf-token']);
        self::assertResponseRedirects('/anmelden');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-meldung="fehler"]', 'Das Formular ist nicht mehr gültig.');

        $this->client->request('GET', '/');
        self::assertResponseRedirects('/anmelden');
    }

    public function test_S35_nach_abgelaufener_sitzung_im_polling_landet_die_neue_anmeldung_auf_dem_dashboard(): void
    {
        $this->client->request('GET', '/maschinen');
        self::assertResponseRedirects('/anmelden');

        $this->anmeldenPerFormular('kaffeetrinker', self::TESTPASSWORT);

        self::assertResponseRedirects('/');
    }

    public function test_S15_das_abmelden_ohne_gueltiges_csrf_token_beendet_die_sitzung_nicht(): void
    {
        $this->alsKaffeetrinker();

        $this->client->request('POST', '/abmelden', ['_csrf_token' => 'zu-kurz']);

        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
    }

    public function test_S15_abmelden_per_post_mit_token_beendet_die_sitzung(): void
    {
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();
        $seite = $this->client->request('GET', '/');

        $this->client->submit($seite->selectButton('Abmelden')->form());

        self::assertResponseRedirects('/anmelden');
        $this->client->request('GET', '/');
        self::assertResponseRedirects('/anmelden');
    }

    public function test_S15_abmelden_per_get_ist_nicht_erlaubt_und_die_sitzung_bleibt(): void
    {
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/abmelden');

        self::assertResponseStatusCodeSame(405);
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
    }

    public function test_S31_zu_viele_fehlversuche_werden_gebremst_auch_mit_richtigem_passwort(): void
    {
        for ($versuch = 0; $versuch < 5; ++$versuch) {
            $this->anmeldenPerFormular('barista', 'falsch');
        }

        $this->anmeldenPerFormular('barista', self::TESTPASSWORT);
        self::assertResponseRedirects('/anmelden');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-meldung="fehler"]', 'Zu viele Anmeldeversuche');

        $this->client->request('GET', '/');
        self::assertResponseRedirects('/anmelden');
    }

    public function test_S32_kaffeetrinker_meldet_sich_an_und_bekommt_keine_wartungsrechte(): void
    {
        $this->maschineEinrichten();

        $this->anmeldenPerFormular('kaffeetrinker', self::TESTPASSWORT);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form[action="/maschinen/flur/bruehen"]');
        self::assertSelectorNotExists('form[action$="/wartung/wasser"]');
    }

    public function test_S32_barista_meldet_sich_an_und_erbt_die_rolle_des_kaffeetrinkers(): void
    {
        $this->maschineEinrichten();

        $this->anmeldenPerFormular('barista', self::TESTPASSWORT);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorExists('form[action="/maschinen/flur/bruehen"]');
        self::assertSelectorExists('form[action="/maschinen/flur/wartung/wasser"]');
    }

    public function test_die_sitzung_hat_httponly_und_samesite_lax_und_ist_lokal_nicht_secure(): void
    {
        $this->anmeldenPerFormular('barista', self::TESTPASSWORT);

        $cookies = $this->client->getCookieJar()->all();
        self::assertNotSame([], $cookies);
        foreach ($cookies as $cookie) {
            self::assertTrue($cookie->isHttpOnly(), $cookie->getName());
            self::assertSame('lax', $cookie->getSameSite(), $cookie->getName());
            self::assertFalse($cookie->isSecure(), $cookie->getName());
        }
    }

    public function test_ein_angemeldeter_nutzer_wird_von_der_anmeldeseite_zum_dashboard_geleitet(): void
    {
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/anmelden');

        self::assertResponseRedirects('/');
    }
}
