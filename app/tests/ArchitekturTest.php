<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Schichtenregel als Test: Die Domäne kennt nur sich selbst und PHP,
 * die Anwendungsschicht zusätzlich nur die Uhr-Schnittstelle (Psr\Clock).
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

    /**
     * @param list<string> $erlaubtePraefixe
     *
     * @return list<string> Fundstellen verbotener Imports
     */
    private function verbotenePfade(string $schicht, array $erlaubtePraefixe): array
    {
        $dateien = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::WURZEL.'/'.$schicht));
        $funde = [];

        foreach ($dateien as $datei) {
            if ($datei->getExtension() !== 'php') {
                continue;
            }
            preg_match_all('/^use\s+(?:function\s+|const\s+)?([^\s;]+)/m', (string) file_get_contents($datei->getPathname()), $treffer);
            foreach ($treffer[1] as $import) {
                if (!$this->istErlaubt($import, $erlaubtePraefixe)) {
                    $funde[] = $datei->getFilename().' importiert '.$import;
                }
            }
        }

        return $funde;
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
