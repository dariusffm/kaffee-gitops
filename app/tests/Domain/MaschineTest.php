<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\BezugAbgelehnt;
use App\Domain\Bohnenmenge;
use App\Domain\Entkalkungsgrenze;
use App\Domain\Getraenk;
use App\Domain\Maschine;
use App\Domain\MaschinenKennung;
use App\Domain\UngueltigerWert;
use App\Domain\Wassermenge;
use App\Domain\Zustand;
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
        $maschine->bruehen($getraenk, 'barista', new \DateTimeImmutable(self::JETZT));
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

        $maschine->bruehen(Getraenk::Cappuccino, 'barista', $zeit);

        self::assertSame(2000 - 150, $maschine->wasser()->milliliter);
        self::assertSame(500 - 10, $maschine->bohnen()->gramm);
        self::assertSame(1, $maschine->bezuege());
        $ereignisse = $maschine->ereignisseAbholen();
        self::assertCount(1, $ereignisse);
        self::assertSame('flur-1', $ereignisse[0]->kennung->wert);
        self::assertSame(Getraenk::Cappuccino, $ereignisse[0]->getraenk);
        self::assertSame('barista', $ereignisse[0]->bezogenVon);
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
        $maschine = $this->maschine(tankMl: 100);

        try {
            $this->bruehen($maschine, Getraenk::Cappuccino);
            self::fail('Ablehnung erwartet');
        } catch (BezugAbgelehnt $e) {
            self::assertSame('Zu wenig Wasser für Cappuccino', $e->getMessage());
        }

        self::assertSame(100, $maschine->wasser()->milliliter);
        self::assertSame(500, $maschine->bohnen()->gramm);
        self::assertSame(0, $maschine->bezuege());
        self::assertSame([], $maschine->ereignisseAbholen());
        $this->bruehen($maschine, Getraenk::Espresso);
        self::assertSame(60, $maschine->wasser()->milliliter);
    }

    public function test_S6_zu_wenig_bohnen_fuer_kaffee_lehnt_ab_und_aendert_nichts(): void
    {
        $maschine = $this->maschine(behaelterG: 10);

        try {
            $this->bruehen($maschine, Getraenk::Kaffee);
            self::fail('Ablehnung erwartet');
        } catch (BezugAbgelehnt $e) {
            self::assertSame('Zu wenig Bohnen für Kaffee', $e->getMessage());
        }

        self::assertSame(2000, $maschine->wasser()->milliliter);
        self::assertSame(10, $maschine->bohnen()->gramm);
        self::assertSame(0, $maschine->bezuege());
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
        $maschine = $this->maschine(tankMl: 40, grenze: 1);
        $this->bruehen($maschine, Getraenk::Espresso);

        $this->expectException(BezugAbgelehnt::class);
        $this->expectExceptionMessage('Bitte entkalken');

        $this->bruehen($maschine, Getraenk::Cappuccino);
    }

    public function test_wasser_wird_vor_bohnen_geprueft(): void
    {
        $maschine = $this->maschine(tankMl: 100, behaelterG: 8);

        $this->expectExceptionMessage('Zu wenig Wasser für Cappuccino');

        $this->bruehen($maschine, Getraenk::Cappuccino);
    }

    public function test_S8_exakt_passender_stand_ergibt_null_ohne_fehler(): void
    {
        $maschine = $this->maschine(tankMl: 40, behaelterG: 8);

        $this->bruehen($maschine, Getraenk::Espresso);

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
    }

    public function test_S20_zu_wenig_wasser_fuers_kleinste_rezept_ist_wasser_leer(): void
    {
        $maschine = $this->maschine(tankMl: 79);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertSame(39, $maschine->wasser()->milliliter);
        self::assertSame(Zustand::WasserLeer, $maschine->zustand());
    }

    public function test_S20_zu_wenig_bohnen_fuers_kleinste_rezept_ist_bohnen_leer(): void
    {
        $maschine = $this->maschine(behaelterG: 15);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertSame(7, $maschine->bohnen()->gramm);
        self::assertSame(Zustand::BohnenLeer, $maschine->zustand());
    }

    public function test_S20_wasser_leer_hat_vorrang_vor_bohnen_leer(): void
    {
        $maschine = $this->maschine(tankMl: 40, behaelterG: 8);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertSame(Zustand::WasserLeer, $maschine->zustand());
    }

    public function test_S21_entkalken_hat_vorrang_vor_leerem_tank(): void
    {
        $maschine = $this->maschine(tankMl: 40, grenze: 1);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertSame(0, $maschine->wasser()->milliliter);
        self::assertSame(Zustand::BitteEntkalken, $maschine->zustand());
    }

    public function test_S21_entkalken_hat_vorrang_vor_leeren_bohnen(): void
    {
        $maschine = $this->maschine(behaelterG: 8, grenze: 1);
        $this->bruehen($maschine, Getraenk::Espresso);

        self::assertSame(Zustand::BitteEntkalken, $maschine->zustand());
    }

    public function test_S21_nach_dem_entkalken_gilt_wieder_der_fuellstand(): void
    {
        $maschine = $this->maschine(tankMl: 40, grenze: 1);
        $this->bruehen($maschine, Getraenk::Espresso);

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
    public function test_leerer_benutzername_wird_beim_bruehen_abgelehnt(string $name): void
    {
        $maschine = $this->maschine();

        try {
            $maschine->bruehen(Getraenk::Espresso, $name, new \DateTimeImmutable(self::JETZT));
            self::fail('Ablehnung erwartet');
        } catch (UngueltigerWert) {
        }

        self::assertSame(0, $maschine->bezuege());
        self::assertSame([], $maschine->ereignisseAbholen());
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
}
