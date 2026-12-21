<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\UI;

use App\Kaffeebetrieb\Domain\Getraenk;

final class DashboardTest extends OberflaechenTestCase
{
    public function test_S1_das_dashboard_zeigt_je_maschine_eine_kachel_mit_zustand_und_fuellstand(): void
    {
        $this->maschineEinrichten('flur', 'Flur');
        $this->maschineEinrichten('kueche', 'Küche', 200);
        $this->bezugVon('kueche', Getraenk::Kaffee);
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertCount(2, $this->client->getCrawler()->filter('article[data-maschine]'));
        $flur = $this->client->getCrawler()->filter('article[data-maschine="flur"]');
        self::assertSame('bereit', $flur->attr('data-zustand'));
        self::assertStringContainsString('Flur', $flur->text());
        self::assertStringContainsString('Bereit', $flur->text());
        self::assertStringContainsString('1960 von 2000 ml', $flur->filter('[data-fuellstand="wasser"]')->text());
        self::assertStringContainsString('492 von 500 g', $flur->filter('[data-fuellstand="bohnen"]')->text());
        self::assertStringContainsString('1 von 50 Bezügen seit dem Entkalken', $flur->filter('[data-bezuege]')->text());
        $kueche = $this->client->getCrawler()->filter('article[data-maschine="kueche"]');
        self::assertSame('wasser-leer', $kueche->attr('data-zustand'));
        self::assertStringContainsString('Wasser leer', $kueche->text());
        self::assertStringContainsString('0 von 200 ml', $kueche->filter('[data-fuellstand="wasser"]')->text());
    }

    public function test_S3_ohne_maschine_zeigt_das_dashboard_einen_leerzustand_mit_hinweis_auf_die_startdaten(): void
    {
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('article[data-maschine]');
        self::assertSelectorTextContains('[data-leer]', 'kaffee:startdaten');
    }

    public function test_S4_der_verlauf_zeigt_benutzername_und_berliner_uhrzeit(): void
    {
        self::mockTime('2026-12-21 10:30:00 UTC');
        $this->maschineEinrichten();
        $this->bezugVon('flur', Getraenk::Cappuccino, 'kaffeetrinker');
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/');

        $eintrag = $this->client->getCrawler()->filter('[data-maschine="flur"] [data-verlauf] li')->first()->text();
        self::assertStringContainsString('Cappuccino', $eintrag);
        self::assertStringContainsString('kaffeetrinker', $eintrag);
        self::assertStringContainsString('21.12. 11:30', $eintrag);
    }

    public function test_S4_der_verlauf_zeigt_hoechstens_zehn_eintraege_neueste_zuerst(): void
    {
        $this->maschineEinrichten();
        for ($i = 0; $i < 12; ++$i) {
            self::mockTime(sprintf('2026-12-21 10:%02d:00 UTC', $i));
            $this->bezugVon('flur', Getraenk::Espresso);
        }
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/');

        $eintraege = $this->client->getCrawler()->filter('[data-maschine="flur"] [data-verlauf] li');
        self::assertCount(10, $eintraege);
        self::assertStringContainsString('11:11', $eintraege->first()->text());
    }

    public function test_der_benutzername_im_verlauf_wird_maskiert(): void
    {
        $this->maschineEinrichten();
        $this->bezugVon('flur', Getraenk::Espresso, '<script>alert(1)</script>');
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/maschinen');

        self::assertSelectorNotExists('script');
        self::assertStringContainsString('&lt;script&gt;', (string) $this->client->getResponse()->getContent());
    }

    public function test_der_kachelbereich_ist_ein_turbo_frame_der_sich_aktualisieren_laesst(): void
    {
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/');
        self::assertSelectorExists('[data-controller~="aktualisieren"] turbo-frame#maschinen');

        $this->client->request('GET', '/maschinen');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('turbo-frame#maschinen article[data-maschine="flur"]');
        self::assertStringNotContainsString('<html', (string) $this->client->getResponse()->getContent());
    }

    public function test_S12_der_kaffeetrinker_sieht_keine_wartungsknoepfe_der_barista_schon(): void
    {
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();
        $this->client->request('GET', '/');
        self::assertSelectorNotExists('form[action$="/wartung/wasser"]');
        self::assertSelectorExists('form[action="/maschinen/flur/bruehen"]');

        $this->alsBarista();
        $this->client->request('GET', '/');
        self::assertSelectorExists('form[action="/maschinen/flur/wartung/wasser"]');
        self::assertSelectorExists('form[action="/maschinen/flur/wartung/bohnen"]');
        self::assertSelectorExists('form[action="/maschinen/flur/wartung/entkalken"]');
    }

    public function test_die_getraenkeknoepfe_sind_gesperrt_wenn_die_maschine_nicht_bereit_ist(): void
    {
        $this->maschineEinrichten('kueche', 'Küche', 200);
        $this->bezugVon('kueche', Getraenk::Kaffee);
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/');

        self::assertSelectorExists('[data-maschine="kueche"] button[name="getraenk"][disabled]');
        self::assertSelectorNotExists('[data-maschine="kueche"] button[name="getraenk"]:not([disabled])');
    }

    public function test_S33_jede_seite_hat_die_fusszeile_mit_dem_linkedin_hinweis(): void
    {
        $this->client->request('GET', '/anmelden');
        self::assertSelectorExists('footer a[href="https://www.linkedin.com/in/darius-pauly/"]');
        self::assertSelectorTextContains('footer', 'Fragen zur Serie');

        $this->alsKaffeetrinker();
        $this->client->request('GET', '/');
        self::assertSelectorExists('footer a[href="https://www.linkedin.com/in/darius-pauly/"]');
    }

    public function test_S34_ein_getraenk_das_nicht_reicht_hat_einen_gesperrten_knopf_mit_grund_die_anderen_nicht(): void
    {
        $this->maschineEinrichten('flur', 'Flur', 200);
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/');

        $flur = $this->client->getCrawler()->filter('[data-maschine="flur"]');
        self::assertSame('bereit', $flur->attr('data-zustand'));
        self::assertNull($flur->filter('button[value="Espresso"]')->attr('disabled'));
        self::assertNotNull($flur->filter('button[value="Kaffee"]')->attr('disabled'));
        $cappuccino = $flur->filter('button[value="Cappuccino"]');
        self::assertNotNull($cappuccino->attr('disabled'));
        self::assertSame('Zu wenig Wasser für Cappuccino', $cappuccino->attr('title'));
        $grund = $flur->filter('#'.$cappuccino->attr('aria-describedby'));
        self::assertSame('Zu wenig Wasser für Cappuccino', trim($grund->text()));
        self::assertStringNotContainsString('sr-only', (string) $grund->attr('class'), 'Auf Touch-Geräten gibt es keinen Tooltip.');
    }

    public function test_S34_der_server_lehnt_ein_getraenk_trotzdem_ab_das_nicht_reicht(): void
    {
        $this->maschineEinrichten('flur', 'Flur', 200);
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->alsKaffeetrinker();
        $seite = $this->client->request('GET', '/');
        $token = $this->tokenAus($seite, '[data-maschine="flur"]');

        $this->client->request('POST', '/maschinen/flur/bruehen', ['getraenk' => 'Cappuccino', '_token' => $token]);
        $this->client->followRedirect();

        self::assertSelectorTextContains('[data-meldung="fehler"]', 'Zu wenig Wasser für Cappuccino');
    }

    public function test_die_kacheln_haben_zugaengliche_namen_und_werte(): void
    {
        $this->maschineEinrichten('flur', 'Flur');
        $this->maschineEinrichten('kueche', 'Küche');
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->alsBarista();

        $this->client->request('GET', '/');

        $flur = $this->client->getCrawler()->filter('[data-maschine="flur"]');
        self::assertSame('maschine-flur-name', $flur->attr('aria-labelledby'));
        self::assertSame('Flur', trim($flur->filter('#maschine-flur-name')->text()));
        self::assertSame('1960 von 2000 ml', $flur->filter('[data-fuellstand="wasser"] [role="meter"]')->attr('aria-valuetext'));
        self::assertSame('492 von 500 g', $flur->filter('[data-fuellstand="bohnen"] [role="meter"]')->attr('aria-valuetext'));
        self::assertSame('1 von 50 Bezügen', $flur->filter('[data-bezuege] [role="meter"]')->attr('aria-valuetext'));
        self::assertSame('Wartung Flur', $flur->filter('[data-wartung]')->attr('aria-label'));
        self::assertSame('group', $flur->filter('[data-wartung]')->attr('role'));
        self::assertSame('Wartung Küche', $this->client->getCrawler()->filter('[data-maschine="kueche"] [data-wartung]')->attr('aria-label'));
        $verlauf = $flur->filter('section[aria-labelledby]');
        self::assertSame('Letzte Bezüge', trim($flur->filter('#'.$verlauf->attr('aria-labelledby'))->text()));
        self::assertSame('maschine-flur-verlauf', $verlauf->attr('aria-labelledby'));
    }

    public function test_zustandswechsel_haben_einen_hoeflichen_live_bereich_ausserhalb_des_kachelrahmens(): void
    {
        $this->maschineEinrichten();
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/');

        self::assertSelectorExists('[data-aktualisieren-target="ansage"][aria-live="polite"]');
        self::assertSelectorNotExists('turbo-frame [aria-live]');
        self::assertSelectorExists('turbo-frame [data-zustandstext]');
    }
}
