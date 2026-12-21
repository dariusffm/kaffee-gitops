<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Domain;

use App\Kaffeebetrieb\Domain\Benutzername;
use App\Kaffeebetrieb\Domain\BezugAbgelehnt;
use App\Kaffeebetrieb\Domain\Bohnenmenge;
use App\Kaffeebetrieb\Domain\Entkalkungsgrenze;
use App\Kaffeebetrieb\Domain\Getraenk;
use App\Kaffeebetrieb\Domain\Maschine;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Domain\UngueltigerWert;
use App\Kaffeebetrieb\Domain\Wassermenge;
use App\Kaffeebetrieb\Domain\Zustand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MaschineTest extends TestCase
{
    private const JETZT = '2026-12-21 10:30:00';

    private function maschine(int $tankMl = 2000, int $behaelterG = 500, int $grenze = 50): Maschine
    {
        return Maschine::einrichten(
            new MaschinenKennung('flur-1'),
            'Flur 1',
            new Wassermenge($tankMl),
            new Bohnenmenge($behaelterG),
            new Entkalkungsgrenze($grenze),
        );
    }

    private function bruehen(Maschine $maschine, Getraenk $getraenk): void
    {
        $maschine->bruehen($getraenk, new Benutzername('barista'), new \DateTimeImmutable(self::JETZT));
    }

    public function test_S1_volle_maschine_ohne_bezuege_ist_bereit(): void
    {
        $maschine = $this->maschine();

        self::assertSame(Zustand::Bereit, $maschine->zustand());
        self::assertSame(2000, $maschine->wasser()->milliliter);
        self::assertSame(500, $maschine->bohnen()->gramm);
        self::assertSame(0, $maschine->bezuege());
    }

    public function test_S4_cappuccino_senkt_fuellstaende_ums_rezept_und_erzeugt_ein_ereignis(): void
    {
        $maschine = $this->maschine();
        $zeit = new \DateTimeImmutable('2026-12-21 11:30:00', new \DateTimeZone('Europe/Berlin'));

        $maschine->bruehen(Getraenk::Cappuccino, new Benutzername('barista'), $zeit);

        self::assertSame(2000 - 150, $maschine->wasser()->milliliter);
        self::assertSame(500 - 10, $maschine->bohnen()->gramm);
        self::assertSame(1, $maschine->bezuege());
        $ereignisse = $maschine->ereignisseAbholen();
        self::assertCount(1, $ereignisse);
        self::assertSame('flur-1', $ereignisse[0]->kennung->wert);
        self::assertSame(Getraenk::Cappuccino, $ereignisse[0]->getraenk);
        self::assertSame('barista', $ereignisse[0]->bezogenVon->wert);
        self::assertSame('UTC', $ereignisse[0]->bezogenAm->getTimezone()->getName());
        self::assertSame('2026-12-21 10:30:00', $ereignisse[0]->bezogenAm->format('Y-m-d H:i:s'));
    }

    public function test_S4_ereignisse_werden_nur_einmal_abgeholt(): void
    {
        $maschine = $this->maschine();
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertCount(1, $maschine->ereignisseAbholen());
        self::assertSame([], $maschine->ereignisseAbholen());
    }

    public function test_rezepte_entsprechen_den_annahmen(): void
    {
        self::assertSame([40, 8], [Getraenk::Espresso->wasser()->milliliter, Getraenk::Espresso->bohnen()->gramm]);
        self::assertSame([200, 12], [Getraenk::Kaffee->wasser()->milliliter, Getraenk::Kaffee->bohnen()->gramm]);
        self::assertSame([150, 10], [Getraenk::Cappuccino->wasser()->milliliter, Getraenk::Cappuccino->bohnen()->gramm]);
    }

    public function test_S5_zu_wenig_wasser_fuer_cappuccino_lehnt_ab_und_aendert_nichts(): void
    {
        $maschine = $this->maschine(tankMl: 200);
        $this->bruehen($maschine, Getraenk::Espresso);
        $this->bruehen($maschine, Getraenk::Espresso);
        $maschine->ereignisseAbholen();

        try {
            $this->bruehen($maschine, Getraenk::Cappuccino);
            self::fail('Ablehnung erwartet');
        } catch (BezugAbgelehnt $e) {
            self::assertSame('Zu wenig Wasser für Cappuccino', $e->getMessage());
        }

        self::assertSame(120, $maschine->wasser()->milliliter);
        self::assertSame(484, $maschine->bohnen()->gramm);
        self::assertSame(2, $maschine->bezuege());
        self::assertSame([], $maschine->ereignisseAbholen());
        $this->bruehen($maschine, Getraenk::Espresso);
        self::assertSame(80, $maschine->wasser()->milliliter);
    }

    public function test_S34_eine_bereite_maschine_nennt_den_grund_nur_fuer_getraenke_die_nicht_reichen(): void
    {
        $maschine = $this->maschine(tankMl: 200);
        $this->bruehen($maschine, Getraenk::Espresso);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertSame(Zustand::Bereit, $maschine->zustand());
        self::assertNull($maschine->bezugsHindernis(Getraenk::Espresso));
        self::assertSame('Zu wenig Wasser für Kaffee', $maschine->bezugsHindernis(Getraenk::Kaffee)?->getMessage());
        self::assertSame('Zu wenig Wasser für Cappuccino', $maschine->bezugsHindernis(Getraenk::Cappuccino)?->getMessage());
    }

    public function test_S34_zu_wenig_bohnen_fuer_ein_getraenk_ist_ein_hindernis_fuer_genau_dieses(): void
    {
        $maschine = $this->maschine(behaelterG: 19);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertNull($maschine->bezugsHindernis(Getraenk::Espresso));
        self::assertNull($maschine->bezugsHindernis(Getraenk::Cappuccino));
        self::assertSame('Zu wenig Bohnen für Kaffee', $maschine->bezugsHindernis(Getraenk::Kaffee)?->getMessage());
    }

    public function test_S34_bei_erreichter_entkalkungsgrenze_ist_jedes_getraenk_behindert(): void
    {
        $maschine = $this->maschine(grenze: 1);
        $this->bruehen($maschine, Getraenk::Espresso);

        foreach (Getraenk::cases() as $getraenk) {
            self::assertSame('Bitte entkalken', $maschine->bezugsHindernis($getraenk)?->getMessage());
        }
    }

    public function test_S6_zu_wenig_bohnen_fuer_kaffee_lehnt_ab_und_aendert_nichts(): void
    {
        $maschine = $this->maschine(behaelterG: 12);
        $this->bruehen($maschine, Getraenk::Espresso);
        $maschine->ereignisseAbholen();

        try {
            $this->bruehen($maschine, Getraenk::Kaffee);
            self::fail('Ablehnung erwartet');
        } catch (BezugAbgelehnt $e) {
            self::assertSame('Zu wenig Bohnen für Kaffee', $e->getMessage());
        }

        self::assertSame(1960, $maschine->wasser()->milliliter);
        self::assertSame(4, $maschine->bohnen()->gramm);
        self::assertSame(1, $maschine->bezuege());
        self::assertSame([], $maschine->ereignisseAbholen());
    }

    public function test_S7_bei_erreichter_entkalkungsgrenze_wird_abgelehnt(): void
    {
        $maschine = $this->maschine(grenze: 1);
        $this->bruehen($maschine, Getraenk::Espresso);
        $maschine->ereignisseAbholen();
        $maschine->wasserNachfuellen();
        $maschine->bohnenNachfuellen();

        try {
            $this->bruehen($maschine, Getraenk::Espresso);
            self::fail('Ablehnung erwartet');
        } catch (BezugAbgelehnt $e) {
            self::assertSame('Bitte entkalken', $e->getMessage());
        }

        self::assertSame(1, $maschine->bezuege());
        self::assertSame(2000, $maschine->wasser()->milliliter);
        self::assertSame([], $maschine->ereignisseAbholen());
    }

    public function test_S7_entkalken_hat_vorrang_vor_wassermangel_beim_bruehen(): void
    {
        $maschine = $this->maschine(tankMl: 200, grenze: 1);
        $this->bruehen($maschine, Getraenk::Kaffee);

        $this->expectException(BezugAbgelehnt::class);
        $this->expectExceptionMessage('Bitte entkalken');

        $this->bruehen($maschine, Getraenk::Cappuccino);
    }

    public function test_wasser_wird_vor_bohnen_geprueft(): void
    {
        $maschine = $this->maschine(tankMl: 200, behaelterG: 12);
        $this->bruehen($maschine, Getraenk::Kaffee);

        $this->expectExceptionMessage('Zu wenig Wasser für Cappuccino');

        $this->bruehen($maschine, Getraenk::Cappuccino);
    }

    public function test_S8_exakt_passender_stand_ergibt_null_ohne_fehler(): void
    {
        $maschine = $this->maschine(tankMl: 200, behaelterG: 12);

        $this->bruehen($maschine, Getraenk::Kaffee);

        self::assertSame(0, $maschine->wasser()->milliliter);
        self::assertSame(0, $maschine->bohnen()->gramm);
        self::assertSame(Zustand::WasserLeer, $maschine->zustand());
    }

    public function test_S9_wasser_nachfuellen_setzt_auf_tankmaximum(): void
    {
        $maschine = $this->maschine();
        $this->bruehen($maschine, Getraenk::Kaffee);

        $maschine->wasserNachfuellen();

        self::assertSame(2000, $maschine->wasser()->milliliter);
        self::assertSame(488, $maschine->bohnen()->gramm);
        self::assertSame(1, $maschine->bezuege());
    }

    public function test_S9_wasser_nachfuellen_bei_vollem_tank_bleibt_maximum(): void
    {
        $maschine = $this->maschine();

        $maschine->wasserNachfuellen();

        self::assertSame(2000, $maschine->wasser()->milliliter);
    }

    public function test_S10_bohnen_nachfuellen_setzt_auf_behaeltermaximum(): void
    {
        $maschine = $this->maschine();
        $this->bruehen($maschine, Getraenk::Kaffee);

        $maschine->bohnenNachfuellen();

        self::assertSame(500, $maschine->bohnen()->gramm);
        self::assertSame(1800, $maschine->wasser()->milliliter);
        self::assertSame(1, $maschine->bezuege());
    }

    public function test_S11_entkalken_setzt_bezuege_auf_null(): void
    {
        $maschine = $this->maschine();
        for ($i = 0; $i < 30; ++$i) {
            $this->bruehen($maschine, Getraenk::Espresso);
        }
        self::assertSame(30, $maschine->bezuege());

        $maschine->entkalken();

        self::assertSame(0, $maschine->bezuege());
        self::assertSame(2000 - 30 * 40, $maschine->wasser()->milliliter);
        self::assertSame(500 - 30 * 8, $maschine->bohnen()->gramm);
    }

    public function test_S20_zu_wenig_wasser_fuers_kleinste_rezept_ist_wasser_leer(): void
    {
        $maschine = $this->maschine(tankMl: 200);
        $this->bruehen($maschine, Getraenk::Cappuccino);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertSame(10, $maschine->wasser()->milliliter);
        self::assertSame(Zustand::WasserLeer, $maschine->zustand());
    }

    public function test_S20_zu_wenig_bohnen_fuers_kleinste_rezept_ist_bohnen_leer(): void
    {
        $maschine = $this->maschine(behaelterG: 12);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertSame(4, $maschine->bohnen()->gramm);
        self::assertSame(Zustand::BohnenLeer, $maschine->zustand());
    }

    public function test_S20_wasser_leer_hat_vorrang_vor_bohnen_leer(): void
    {
        $maschine = $this->maschine(tankMl: 200, behaelterG: 12);
        $this->bruehen($maschine, Getraenk::Kaffee);

        self::assertSame(Zustand::WasserLeer, $maschine->zustand());
    }

    public function test_S21_entkalken_hat_vorrang_vor_leerem_tank(): void
    {
        $maschine = $this->maschine(tankMl: 200, grenze: 1);
        $this->bruehen($maschine, Getraenk::Kaffee);

        self::assertSame(0, $maschine->wasser()->milliliter);
        self::assertSame(Zustand::BitteEntkalken, $maschine->zustand());
    }

    public function test_S21_entkalken_hat_vorrang_vor_leeren_bohnen(): void
    {
        $maschine = $this->maschine(behaelterG: 12, grenze: 1);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertSame(Zustand::BitteEntkalken, $maschine->zustand());
    }

    public function test_S21_nach_dem_entkalken_gilt_wieder_der_fuellstand(): void
    {
        $maschine = $this->maschine(tankMl: 200, grenze: 1);
        $this->bruehen($maschine, Getraenk::Kaffee);

        $maschine->entkalken();

        self::assertSame(Zustand::WasserLeer, $maschine->zustand());
    }

    public function test_S22_vierter_bezug_bei_grenze_drei_wird_abgelehnt(): void
    {
        $maschine = $this->maschine(grenze: 3);
        for ($i = 0; $i < 3; ++$i) {
            $this->bruehen($maschine, Getraenk::Espresso);
        }

        $this->expectException(BezugAbgelehnt::class);
        $this->expectExceptionMessage('Bitte entkalken');

        $this->bruehen($maschine, Getraenk::Espresso);
    }

    /** @return iterable<string, array{string}> */
    public static function leereNamen(): iterable
    {
        yield 'leer' => [''];
        yield 'nur Leerzeichen' => ['   '];
    }

    #[DataProvider('leereNamen')]
    public function test_leerer_maschinenname_wird_beim_einrichten_abgelehnt(string $name): void
    {
        $this->expectException(UngueltigerWert::class);

        Maschine::einrichten(
            new MaschinenKennung('flur-1'),
            $name,
            new Wassermenge(2000),
            new Bohnenmenge(500),
            new Entkalkungsgrenze(50),
        );
    }

    public function test_S22_grenze_null_wird_beim_anlegen_abgelehnt(): void
    {
        $this->expectException(UngueltigerWert::class);

        $this->maschine(grenze: 0);
    }

    public function test_maschinenname_ueber_100_zeichen_wird_abgelehnt(): void
    {
        $this->expectException(UngueltigerWert::class);

        Maschine::einrichten(
            new MaschinenKennung('flur-1'),
            str_repeat('a', 101),
            new Wassermenge(2000),
            new Bohnenmenge(500),
            new Entkalkungsgrenze(50),
        );
    }

    public function test_maschinenname_mit_100_zeichen_ist_erlaubt(): void
    {
        $maschine = Maschine::einrichten(
            new MaschinenKennung('flur-1'),
            str_repeat('ä', 100),
            new Wassermenge(2000),
            new Bohnenmenge(500),
            new Entkalkungsgrenze(50),
        );

        self::assertSame(100, mb_strlen($maschine->name(), 'UTF-8'));
    }

    /** @return iterable<string, array{string}> */
    public static function nichtSpeicherbareNamen(): iterable
    {
        yield 'ungültiges UTF-8' => ["Flur\xC3\x28"];
        yield 'Nullzeichen' => ["Fl\0ur"];
    }

    #[DataProvider('nichtSpeicherbareNamen')]
    public function test_maschinenname_mit_ungueltigem_utf8_oder_nullzeichen_wird_abgelehnt(string $name): void
    {
        $this->expectException(UngueltigerWert::class);

        Maschine::einrichten(
            new MaschinenKennung('flur-1'),
            $name,
            new Wassermenge(2000),
            new Bohnenmenge(500),
            new Entkalkungsgrenze(50),
        );
    }

    public function test_tank_mit_genau_200_ml_ist_erlaubt(): void
    {
        $maschine = $this->maschine(tankMl: 200);

        self::assertSame(Zustand::Bereit, $maschine->zustand());
    }

    public function test_tank_mit_199_ml_wird_abgelehnt(): void
    {
        $this->expectException(UngueltigerWert::class);

        $this->maschine(tankMl: 199);
    }

    public function test_behaelter_mit_genau_12_g_ist_erlaubt(): void
    {
        $maschine = $this->maschine(behaelterG: 12);

        self::assertSame(Zustand::Bereit, $maschine->zustand());
    }

    public function test_behaelter_mit_11_g_wird_abgelehnt(): void
    {
        $this->expectException(UngueltigerWert::class);

        $this->maschine(behaelterG: 11);
    }

    public function test_maschine_mit_200_ml_und_12_g_kann_das_anspruchsvollste_getraenk_beziehen(): void
    {
        $maschine = $this->maschine(tankMl: 200, behaelterG: 12);

        $this->bruehen($maschine, Getraenk::Kaffee);

        self::assertSame(0, $maschine->wasser()->milliliter);
        self::assertSame(0, $maschine->bohnen()->gramm);
        self::assertSame(1, $maschine->bezuege());
    }

    public function test_der_groesste_bedarf_ist_200_ml_und_12_g(): void
    {
        self::assertSame(200, Getraenk::groessterWasserbedarf()->milliliter);
        self::assertSame(12, Getraenk::groessterBohnenbedarf()->gramm);
    }
}
