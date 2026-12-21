<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Schichtenregel als Test: Die Domäne kennt nur sich selbst und PHP,
 * die Anwendungsschicht zusätzlich nur die Uhr-Schnittstelle (Psr\Clock),
 * die Oberfläche nur Anwendung, Domäne (Enums, Wertobjekte und Ausnahmen) und Symfony, nie die Infrastruktur.
 * Dieser Test prüft nur die `use`-Zeilen; ein späterer Teil der Serie
 * übernimmt das mit Deptrac.
 */
final class ArchitekturTest extends TestCase
{
    private const WURZEL = __DIR__.'/../src/Kaffeebetrieb';

    public function test_die_domaene_importiert_nur_domaene(): void
    {
        $erlaubt = ['App\\Kaffeebetrieb\\Domain\\'];

        self::assertSame([], $this->verbotenePfade('Domain', $erlaubt));
    }

    public function test_die_anwendung_importiert_nur_domaene_anwendung_und_uhr(): void
    {
        $erlaubt = ['App\\Kaffeebetrieb\\Domain\\', 'App\\Kaffeebetrieb\\Application\\', 'Psr\\Clock\\'];

        self::assertSame([], $this->verbotenePfade('Application', $erlaubt));
    }

    public function test_die_oberflaeche_importiert_nur_anwendung_domaene_und_symfony(): void
    {
        $erlaubt = ['App\\Kaffeebetrieb\\UI\\', 'App\\Kaffeebetrieb\\Application\\', 'App\\Kaffeebetrieb\\Domain\\', 'Symfony\\'];

        self::assertSame([], $this->verbotenePfade('UI', $erlaubt));
    }

    public function test_die_oberflaeche_bekommt_nie_das_aggregat_und_nie_das_repository(): void
    {
        $verboten = ['App\\Kaffeebetrieb\\Domain\\Maschine', 'App\\Kaffeebetrieb\\Domain\\MaschinenRepository'];

        self::assertSame([], $this->importe('UI', $verboten));
    }

    /**
     * @param list<string> $erlaubtePraefixe
     *
     * @return list<string> Fundstellen verbotener Imports
     */
    private function verbotenePfade(string $schicht, array $erlaubtePraefixe): array
    {
        $funde = [];
        foreach ($this->importeVon($schicht) as [$datei, $import]) {
            if (!$this->istErlaubt($import, $erlaubtePraefixe)) {
                $funde[] = $datei.' importiert '.$import;
            }
        }

        return $funde;
    }

    /**
     * @param list<string> $verboteneImports vollständige Klassennamen, kein Präfix
     *
     * @return list<string> Fundstellen verbotener Imports
     */
    private function importe(string $schicht, array $verboteneImports): array
    {
        $funde = [];
        foreach ($this->importeVon($schicht) as [$datei, $import]) {
            if (in_array($import, $verboteneImports, true)) {
                $funde[] = $datei.' importiert '.$import;
            }
        }

        return $funde;
    }

    /** @return list<array{string, string}> Dateiname und Import je `use`-Zeile */
    private function importeVon(string $schicht): array
    {
        $dateien = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::WURZEL.'/'.$schicht));
        $importe = [];

        foreach ($dateien as $datei) {
            if ($datei->getExtension() !== 'php') {
                continue;
            }
            preg_match_all('/^use\s+(?:function\s+|const\s+)?([^\s;]+)/m', (string) file_get_contents($datei->getPathname()), $treffer);
            foreach ($treffer[1] as $import) {
                $importe[] = [$datei->getFilename(), $import];
            }
        }

        return $importe;
    }

    /** @param list<string> $erlaubtePraefixe */
    private function istErlaubt(string $import, array $erlaubtePraefixe): bool
    {
        foreach ($erlaubtePraefixe as $praefix) {
            if (str_starts_with($import, $praefix)) {
                return true;
            }
        }

        return false;
    }
}
