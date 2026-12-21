<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\UI;

use App\Kaffeebetrieb\Domain\Getraenk;
use PHPUnit\Framework\Attributes\DataProvider;

final class WartungTest extends OberflaechenTestCase
{
    public function test_S9_der_barista_fuellt_wasser_nach(): void
    {
        $this->maschineEinrichten('flur', 'Flur', 200);
        $this->bezugVon('flur', Getraenk::Kaffee);
        $this->alsBarista();
        $seite = $this->client->request('GET', '/');

        $this->client->submit($seite->filter('form[action="/maschinen/flur/wartung/wasser"]')->form());

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorExists('[data-meldung="erfolg"]');
        self::assertSelectorTextContains('[data-maschine="flur"] [data-fuellstand="wasser"]', '200 von 200 ml');
    }

    public function test_S10_der_barista_fuellt_bohnen_nach(): void
    {
        $this->maschineEinrichten();
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->alsBarista();
        $seite = $this->client->request('GET', '/');

        $this->client->submit($seite->filter('form[action="/maschinen/flur/wartung/bohnen"]')->form());

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorExists('[data-meldung="erfolg"]');
        self::assertSelectorTextContains('[data-maschine="flur"] [data-fuellstand="bohnen"]', '500 von 500 g');
    }

    public function test_S11_der_barista_entkalkt(): void
    {
        $this->maschineEinrichten();
        $this->bezugVon('flur', Getraenk::Espresso);
        $this->alsBarista();
        $seite = $this->client->request('GET', '/');

        $this->client->submit($seite->filter('form[action="/maschinen/flur/wartung/entkalken"]')->form());

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorExists('[data-meldung="erfolg"]');
        self::assertSelectorTextContains('[data-maschine="flur"] [data-bezuege]', '0 von 50 Bezügen seit dem Entkalken');
    }

    /** @return iterable<string, array{string}> */
    public static function aktionen(): iterable
    {
        yield 'Wasser' => ['wasser'];
        yield 'Bohnen' => ['bohnen'];
        yield 'Entkalken' => ['entkalken'];
    }

    #[DataProvider('aktionen')]
    public function test_S12_der_kaffeetrinker_bekommt_beim_direkten_post_403_und_nichts_aendert_sich(string $aktion): void
    {
        $this->maschineEinrichten('flur', 'Flur', 200);
        $this->bezugVon('flur', Getraenk::Kaffee);
        $this->alsKaffeetrinker();

        $this->client->request('POST', '/maschinen/flur/wartung/'.$aktion, ['_token' => 'csrf-token']);

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->maschine()->wasser()->milliliter);
        self::assertSame(1, $this->maschine()->bezuege());
        self::assertSame(488, $this->maschine()->bohnen()->gramm);
    }

    public function test_S15_ohne_gueltiges_csrf_token_aendert_die_wartung_nichts(): void
    {
        $this->maschineEinrichten('flur', 'Flur', 200);
        $this->bezugVon('flur', Getraenk::Kaffee);
        $this->alsBarista();

        $this->client->request('POST', '/maschinen/flur/wartung/wasser', ['_token' => 'zu-kurz']);
        self::assertResponseStatusCodeSame(403);

        $this->vonFremderSeite();
        $this->client->request('POST', '/maschinen/flur/wartung/wasser', ['_token' => 'csrf-token']);
        self::assertResponseStatusCodeSame(403);

        self::assertSame(0, $this->maschine()->wasser()->milliliter);
    }

    public function test_S13_die_wartung_verlangt_eine_anmeldung(): void
    {
        $this->maschineEinrichten();

        $this->client->request('POST', '/maschinen/flur/wartung/entkalken', ['_token' => 'csrf-token']);

        self::assertResponseRedirects('/anmelden');
    }

    public function test_S30_die_wartung_einer_unbekannten_maschine_ergibt_404(): void
    {
        $this->alsBarista();

        $this->client->request('POST', '/maschinen/gibt-es-nicht/wartung/wasser', ['_token' => 'csrf-token']);

        self::assertResponseStatusCodeSame(404);
    }

    public function test_S30_eine_unbekannte_wartungsaktion_ergibt_404(): void
    {
        $this->maschineEinrichten();
        $this->alsBarista();

        $this->client->request('POST', '/maschinen/flur/wartung/ausschalten', ['_token' => 'csrf-token']);

        self::assertResponseStatusCodeSame(404);
    }
}
