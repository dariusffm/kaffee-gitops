<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\UI;

final class BetriebTest extends OberflaechenTestCase
{
    public function test_S18_gesundheit_antwortet_200_bei_erreichbarer_datenbank_ohne_sitzung(): void
    {
        $this->client->request('GET', '/gesundheit');

        self::assertResponseStatusCodeSame(200);
        self::assertSame([], $this->client->getResponse()->headers->getCookies());
        self::assertSame('ok', $this->client->getResponse()->getContent());
    }

    public function test_S18_gesundheit_antwortet_503_ohne_datenbank(): void
    {
        $this->mitUnerreichbarerDatenbank(function (): void {
            $this->client = static::createClient();

            $this->client->request('GET', '/gesundheit');
            self::assertResponseStatusCodeSame(503);
            self::assertStringNotContainsString('127.0.0.1', (string) $this->client->getResponse()->getContent());
            self::assertSame([], $this->client->getResponse()->headers->getCookies());
        });
    }

    private function mitUnerreichbarerDatenbank(\Closure $pruefung): void
    {
        $vorher = $_SERVER['DATABASE_URL'];
        $umgebungVorher = $_ENV['DATABASE_URL'] ?? null;
        $unerreichbar = 'postgresql://niemand:geheim@127.0.0.1:1/kaffee_test?serverVersion=18&charset=utf8';
        self::ensureKernelShutdown();
        $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = $unerreichbar;
        putenv('DATABASE_URL='.$unerreichbar);

        try {
            $pruefung();
        } finally {
            self::ensureKernelShutdown();
            $_SERVER['DATABASE_URL'] = $vorher;
            if ($umgebungVorher === null) {
                unset($_ENV['DATABASE_URL']);
            } else {
                $_ENV['DATABASE_URL'] = $umgebungVorher;
            }
            putenv('DATABASE_URL='.$vorher);
        }
    }
}
