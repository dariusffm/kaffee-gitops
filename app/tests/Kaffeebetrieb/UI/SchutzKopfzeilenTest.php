<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\UI;

use PHPUnit\Framework\Attributes\DataProvider;

final class SchutzKopfzeilenTest extends OberflaechenTestCase
{
    /** @return iterable<string, array{string}> */
    public static function seiten(): iterable
    {
        yield 'Anmeldeseite' => ['/anmelden'];
        yield 'Dashboard' => ['/'];
        yield 'Kachelbereich' => ['/maschinen'];
        yield 'Gesundheit' => ['/gesundheit'];
    }

    #[DataProvider('seiten')]
    public function test_S37_jede_antwort_schuetzt_vor_einbetten_und_inhaltsraten(string $pfad): void
    {
        $this->alsKaffeetrinker();

        $this->client->request('GET', $pfad);

        $antwort = $this->client->getResponse();
        self::assertSame('DENY', $antwort->headers->get('X-Frame-Options'));
        self::assertSame("frame-ancestors 'none'", $antwort->headers->get('Content-Security-Policy'));
        self::assertSame('nosniff', $antwort->headers->get('X-Content-Type-Options'));
        self::assertSame('same-origin', $antwort->headers->get('Referrer-Policy'));
    }

    public function test_S37_auch_eine_fehlerseite_traegt_die_kopfzeilen(): void
    {
        $this->alsKaffeetrinker();

        $this->client->request('GET', '/gibt-es-nicht');

        self::assertResponseStatusCodeSame(404);
        $antwort = $this->client->getResponse();
        self::assertSame('DENY', $antwort->headers->get('X-Frame-Options'));
        self::assertSame('nosniff', $antwort->headers->get('X-Content-Type-Options'));
        self::assertSame("frame-ancestors 'none'", $antwort->headers->get('Content-Security-Policy'));
        self::assertSame('same-origin', $antwort->headers->get('Referrer-Policy'));
    }

    public function test_S37_auch_eine_weiterleitung_traegt_die_kopfzeilen(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseRedirects('/anmelden');
        self::assertSame('DENY', $this->client->getResponse()->headers->get('X-Frame-Options'));
    }
}
