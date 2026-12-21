<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Application;

use App\Kaffeebetrieb\Application\Befehle\KaffeeBruehen;
use App\Kaffeebetrieb\Application\Befehle\KaffeeBruehenHandler;
use App\Kaffeebetrieb\Application\Befehle\MaschinenEinrichten;
use App\Kaffeebetrieb\Application\Befehle\MaschinenEinrichtenHandler;
use App\Kaffeebetrieb\Domain\Getraenk;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

abstract class AnwendungsfallTestCase extends TestCase
{
    protected InMemoryMaschinen $maschinen;
    protected MockClock $uhr;

    protected function setUp(): void
    {
        $this->maschinen = new InMemoryMaschinen();
        $this->uhr = new MockClock('2026-12-21 10:30:00 UTC');
    }

    protected function maschineEinrichten(string $kennung = 'flur', string $name = 'Flur'): void
    {
        (new MaschinenEinrichtenHandler($this->maschinen))(new MaschinenEinrichten($kennung, $name, 2000, 500, 50));
    }

    protected function kaffeeBruehen(string $kennung, Getraenk $getraenk, string $bezogenVon): void
    {
        (new KaffeeBruehenHandler($this->maschinen, $this->uhr))(new KaffeeBruehen($kennung, $getraenk, $bezogenVon));
    }
}
