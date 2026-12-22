<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Infrastructure;

use App\Kaffeebetrieb\Application\Abfragen\DashboardAbfrage;
use App\Kaffeebetrieb\Application\Abfragen\MaschinenUebersicht;
use App\Kaffeebetrieb\Application\Abfragen\VerlaufEintrag;
use App\Kaffeebetrieb\Application\Abfragen\Verlaufslaenge;
use App\Kaffeebetrieb\Application\Befehle\KaffeeBruehen;
use App\Kaffeebetrieb\Application\Befehle\KaffeeBruehenHandler;
use App\Kaffeebetrieb\Application\Befehle\MaschinenEinrichten;
use App\Kaffeebetrieb\Application\Befehle\MaschinenEinrichtenHandler;
use App\Kaffeebetrieb\Domain\Getraenk;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Infrastructure\Doctrine\DbalVerlaufAbfrage;
use App\Kaffeebetrieb\Infrastructure\Doctrine\DoctrineMaschinenRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Tester\ApplicationTester;

/** Jeder Test beginnt mit einer leeren Datenbank, deren Schema die Migrationen erzeugt haben. */
abstract class DatenbankTestCase extends KernelTestCase
{
    private const WEGWERF_DATENBANK = 'kaffee_test';
    private const FREIGABE_VARIABLE = 'KAFFEE_WEGWERF_DATENBANK';

    protected function setUp(): void
    {
        self::bootKernel();
        self::stelleSicherDassTestdatenbank(
            (string) $this->verbindung()->fetchOne('SELECT current_database()'),
            getenv(self::FREIGABE_VARIABLE),
        );
        $this->verbindung()->executeStatement('DROP SCHEMA public CASCADE');
        $this->verbindung()->executeStatement('CREATE SCHEMA public');
        $this->konsole('doctrine:migrations:migrate', ['--no-interaction' => true]);
        $this->doctrine()->resetManager();
    }

    /**
     * Der Test löscht das Schema. Der Name allein schützt nicht: auch "anderesprojekt_test" endet auf "_test" oder
     * heißt gar "kaffee_test". Deshalb braucht es zusätzlich die Freigabe, die nur tests/integrationstests.sh beim
     * Start des eigenen Wegwerf-Containers setzt (nie in phpunit.dist.xml oder einer .env-Datei).
     */
    public static function stelleSicherDassTestdatenbank(string $datenbankname, string|false $freigabe): void
    {
        if ($datenbankname !== self::WEGWERF_DATENBANK) {
            throw new \RuntimeException(sprintf('Abbruch: Die Datenbank "%s" ist nicht "%s"; die Integrationstests löschen deren Schema und laufen nur gegen die Wegwerf-Datenbank.', $datenbankname, self::WEGWERF_DATENBANK));
        }
        if ($freigabe !== 'ja') {
            throw new \RuntimeException(sprintf('Abbruch: %s=ja fehlt; nur tests/integrationstests.sh setzt es beim Start der eigenen Wegwerf-Datenbank, ohne die Freigabe wird kein Schema gelöscht.', self::FREIGABE_VARIABLE));
        }
    }

    protected function doctrine(): ManagerRegistry
    {
        return self::getContainer()->get('doctrine');
    }

    protected function verbindung(): Connection
    {
        return $this->doctrine()->getConnection();
    }

    /** Eigener EntityManager (eigene Identity Map) auf derselben Verbindung, wie ein neuer Request. */
    protected function repository(): DoctrineMaschinenRepository
    {
        return new DoctrineMaschinenRepository($this->neuerEntityManager());
    }

    protected function neuerEntityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $vorlage */
        $vorlage = $this->doctrine()->getManager();

        return new EntityManager($vorlage->getConnection(), $vorlage->getConfiguration(), $vorlage->getEventManager());
    }

    protected function uhr(string $zeit = '2026-12-21 10:30:00 UTC'): MockClock
    {
        return new MockClock($zeit);
    }

    protected function maschineEinrichten(string $kennung = 'flur', int $tankMilliliter = 2000): void
    {
        (new MaschinenEinrichtenHandler($this->repository()))(new MaschinenEinrichten($kennung, ucfirst($kennung), $tankMilliliter, 500, 50));
    }

    protected function kaffeeBruehen(string $kennung, Getraenk $getraenk, string $bezogenVon, ?ClockInterface $uhr = null): void
    {
        (new KaffeeBruehenHandler($this->repository(), $uhr ?? $this->uhr()))(new KaffeeBruehen($kennung, $getraenk, $bezogenVon));
    }

    /** @return list<MaschinenUebersicht> */
    protected function dashboard(): array
    {
        return (new DashboardAbfrage($this->repository()))();
    }

    /** @return list<VerlaufEintrag> */
    protected function verlauf(string $kennung, int $anzahl = 10): array
    {
        return (new DbalVerlaufAbfrage($this->verbindung()))->neueste(new MaschinenKennung($kennung), new Verlaufslaenge($anzahl));
    }

    /**
     * Läuft wie bin/console mit Symfony-Events; erst sie blenden die Migrations-Tabelle beim Schemavergleich aus.
     *
     * @param array<string, mixed> $argumente
     */
    protected function konsole(string $befehl, array $argumente = []): ApplicationTester
    {
        $anwendung = new Application(self::$kernel);
        $anwendung->setAutoExit(false);
        $tester = new ApplicationTester($anwendung);
        $tester->run(['command' => $befehl, ...$argumente]);
        self::assertSame(0, $tester->getStatusCode(), $tester->getDisplay());

        return $tester;
    }
}
