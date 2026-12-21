<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\UI;

use App\Kaffeebetrieb\Application\Befehle\KaffeeBruehen;
use App\Kaffeebetrieb\Application\Befehle\KaffeeBruehenHandler;
use App\Kaffeebetrieb\Application\Befehle\MaschinenEinrichten;
use App\Kaffeebetrieb\Application\Befehle\MaschinenEinrichtenHandler;
use App\Kaffeebetrieb\Domain\Getraenk;
use App\Kaffeebetrieb\Domain\Maschine;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Infrastructure\Doctrine\DoctrineMaschinenRepository;
use App\Tests\Kaffeebetrieb\Infrastructure\DatenbankTestCase;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManager;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Jeder Test beginnt mit einer leeren Datenbank, deren Schema die Migrationen erzeugt haben,
 * und mit leerem Anmelde-Zähler (login_throttling merkt sich Fehlversuche im Zwischenspeicher).
 */
abstract class OberflaechenTestCase extends WebTestCase
{
    use ClockSensitiveTrait;

    protected const TESTPASSWORT = 'test-passwort-nur-fuer-tests';
    protected const ORIGIN = 'http://localhost';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        DatenbankTestCase::stelleSicherDassTestdatenbank(
            (string) $this->verbindung()->fetchOne('SELECT current_database()'),
            getenv('KAFFEE_WEGWERF_DATENBANK'),
        );
        $this->verbindung()->executeStatement('DROP SCHEMA public CASCADE');
        $this->verbindung()->executeStatement('CREATE SCHEMA public');
        $this->konsole('doctrine:migrations:migrate');
        $this->doctrine()->resetManager();
        self::getContainer()->get('cache.rate_limiter')->clear();
        $this->client->setServerParameter('HTTP_ORIGIN', self::ORIGIN);
    }

    protected function doctrine(): ManagerRegistry
    {
        return self::getContainer()->get('doctrine');
    }

    protected function verbindung(): Connection
    {
        return $this->doctrine()->getConnection();
    }

    /** Eigener EntityManager (eigene Identity Map), wie ein neuer Request. */
    protected function repository(): DoctrineMaschinenRepository
    {
        $vorlage = $this->doctrine()->getManager();

        return new DoctrineMaschinenRepository(new EntityManager($vorlage->getConnection(), $vorlage->getConfiguration(), $vorlage->getEventManager()));
    }

    /** @param array<string, mixed> $argumente */
    protected function konsole(string $befehl, array $argumente = []): CommandTester
    {
        $anwendung = new Application(self::$kernel);
        $anwendung->setAutoExit(false);
        $tester = new CommandTester($anwendung->find($befehl));
        $tester->execute($argumente + ['--no-interaction' => true]);
        self::assertSame(0, $tester->getStatusCode(), $tester->getDisplay());

        return $tester;
    }

    protected function maschineEinrichten(string $kennung = 'flur', string $name = 'Flur', int $tankMilliliter = 2000): void
    {
        (new MaschinenEinrichtenHandler($this->repository()))(new MaschinenEinrichten($kennung, $name, $tankMilliliter, 500, 50));
    }

    protected function bezugVon(string $kennung, Getraenk $getraenk, string $benutzer = 'kaffeetrinker'): void
    {
        (new KaffeeBruehenHandler($this->repository(), self::getContainer()->get('clock')))(new KaffeeBruehen($kennung, $getraenk, $benutzer));
    }

    protected function maschine(string $kennung = 'flur'): Maschine
    {
        return $this->repository()->hole(new MaschinenKennung($kennung));
    }

    protected function alsKaffeetrinker(): void
    {
        $this->anmeldenAls('kaffeetrinker');
    }

    protected function alsBarista(): void
    {
        $this->anmeldenAls('barista');
    }

    /** Der Benutzer kommt aus der Firewall-Konfiguration; ein selbst gebauter hätte ein anderes Passwort und würde bei der nächsten Anfrage abgemeldet. */
    private function anmeldenAls(string $benutzername): void
    {
        $this->client->loginUser(self::getContainer()->get('security.user.provider.concrete.kaffee_benutzer')->loadUserByIdentifier($benutzername));
    }

    /** Das Token, das die Seite in das Formular schreibt (ohne JavaScript der Zahlenwert "csrf-token"). */
    protected function tokenAus(Crawler $seite, string $formularAuswahl): string
    {
        return (string) $seite->filter($formularAuswahl.' input[name="_token"]')->first()->attr('value');
    }

    /** Eine fremde Seite löst den Request aus; Browser senden dann deren Origin und Referer mit. */
    protected function vonFremderSeite(): void
    {
        $this->client->setServerParameter('HTTP_ORIGIN', 'https://boese.example');
        $this->client->setServerParameter('HTTP_REFERER', 'https://boese.example/');
    }

    protected function anmeldenPerFormular(string $benutzer, string $passwort): void
    {
        $this->client->request('GET', '/anmelden');
        $this->client->submitForm('Anmelden', ['_username' => $benutzer, '_password' => $passwort]);
    }
}
