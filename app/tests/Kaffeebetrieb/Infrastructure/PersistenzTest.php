<?php

declare(strict_types=1);

namespace App\Tests\Kaffeebetrieb\Infrastructure;

use App\Kaffeebetrieb\Application\Befehle\BohnenNachfuellen;
use App\Kaffeebetrieb\Application\Befehle\BohnenNachfuellenHandler;
use App\Kaffeebetrieb\Application\Befehle\Entkalken;
use App\Kaffeebetrieb\Application\Befehle\EntkalkenHandler;
use App\Kaffeebetrieb\Application\Befehle\WasserNachfuellen;
use App\Kaffeebetrieb\Application\Befehle\WasserNachfuellenHandler;
use App\Kaffeebetrieb\Domain\Benutzername;
use App\Kaffeebetrieb\Domain\Bohnenmenge;
use App\Kaffeebetrieb\Domain\Entkalkungsgrenze;
use App\Kaffeebetrieb\Domain\Getraenk;
use App\Kaffeebetrieb\Domain\GleichzeitigGeaendert;
use App\Kaffeebetrieb\Domain\Maschine;
use App\Kaffeebetrieb\Domain\MaschineNichtGefunden;
use App\Kaffeebetrieb\Domain\MaschinenKennung;
use App\Kaffeebetrieb\Domain\Wassermenge;
use App\Kaffeebetrieb\Infrastructure\Doctrine\DoctrineMaschinenRepository;
use Doctrine\DBAL\Exception\TableNotFoundException;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class PersistenzTest extends DatenbankTestCase
{
    /** @return list<string> */
    private function bezieher(string $kennung): array
    {
        return array_map(static fn ($eintrag): string => $eintrag->bezogenVon, $this->verlauf($kennung));
    }

    public function test_S3_auf_einer_leeren_datenbank_ist_das_dashboard_leer(): void
    {
        self::assertSame([], $this->dashboard());
    }

    public function test_S4_ein_bezug_wird_gespeichert_und_im_verlauf_in_berliner_zeit_gezeigt(): void
    {
        $this->maschineEinrichten();

        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'kaffeetrinker');

        $uebersicht = $this->dashboard()[0];
        self::assertSame(1960, $uebersicht->wasser);
        self::assertSame(492, $uebersicht->bohnen);
        self::assertSame(1, $uebersicht->bezuege);

        $verlauf = $this->verlauf('flur');
        self::assertCount(1, $verlauf);
        self::assertSame(Getraenk::Espresso, $verlauf[0]->getraenk);
        self::assertSame('kaffeetrinker', $verlauf[0]->bezogenVon);
        self::assertSame('Europe/Berlin', $verlauf[0]->bezogenAm->getTimezone()->getName());
        self::assertSame('2026-12-21 11:30:00', $verlauf[0]->bezogenAm->format('Y-m-d H:i:s'));
    }

    public function test_zeiten_liegen_in_der_datenbank_in_utc(): void
    {
        $this->maschineEinrichten();

        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'barista', $this->uhr('2026-12-21 11:30:00 Europe/Berlin'));

        self::assertSame('2026-12-21 10:30:00', substr((string) $this->verbindung()->fetchOne('SELECT bezogen_am FROM verlauf'), 0, 19));
    }

    public function test_ein_benutzername_mit_sql_zeichen_landet_unveraendert_als_text(): void
    {
        $this->maschineEinrichten();
        $name = "x'); DROP TABLE verlauf;-- <b>";

        $this->kaffeeBruehen('flur', Getraenk::Espresso, $name);

        self::assertSame([$name], $this->bezieher('flur'));
    }

    public function test_S23_zwei_gleichzeitige_bezuege_verbrauchen_das_material_nie_doppelt(): void
    {
        $this->maschineEinrichten(tankMilliliter: 200);
        $ersterAblauf = $this->repository();
        $erster = $ersterAblauf->hole(new MaschinenKennung('flur'));
        $zweiterAblauf = $this->repository();
        $zweiter = $zweiterAblauf->hole(new MaschinenKennung('flur'));
        $erster->bruehen(Getraenk::Kaffee, new Benutzername('anna'), new \DateTimeImmutable());
        $zweiter->bruehen(Getraenk::Kaffee, new Benutzername('ben'), new \DateTimeImmutable());
        $ersterAblauf->speichere($erster);

        try {
            $zweiterAblauf->speichere($zweiter);
            self::fail('GleichzeitigGeaendert erwartet');
        } catch (GleichzeitigGeaendert) {
        }

        $maschine = $this->repository()->hole(new MaschinenKennung('flur'));
        self::assertSame(0, $maschine->wasser()->milliliter);
        self::assertSame(1, $maschine->bezuege());
        self::assertSame(['anna'], $this->bezieher('flur'));
    }

    public function test_S24_entkalken_und_bezug_gleichzeitig_ergeben_keinen_gemischten_zustand(): void
    {
        $this->maschineEinrichten();
        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'barista');
        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'barista');
        $bezugAblauf = $this->repository();
        $bezug = $bezugAblauf->hole(new MaschinenKennung('flur'));
        $wartungAblauf = $this->repository();
        $wartung = $wartungAblauf->hole(new MaschinenKennung('flur'));
        $bezug->bruehen(Getraenk::Espresso, new Benutzername('anna'), new \DateTimeImmutable());
        $wartung->entkalken();
        $wartungAblauf->speichere($wartung);

        try {
            $bezugAblauf->speichere($bezug);
            self::fail('GleichzeitigGeaendert erwartet');
        } catch (GleichzeitigGeaendert) {
        }

        $maschine = $this->repository()->hole(new MaschinenKennung('flur'));
        self::assertSame(0, $maschine->bezuege());
        self::assertSame(1920, $maschine->wasser()->milliliter);
        self::assertSame(['barista', 'barista'], $this->bezieher('flur'));
    }

    public function test_maschine_und_verlauf_werden_zusammen_oder_gar_nicht_gespeichert(): void
    {
        $this->maschineEinrichten();
        $ablauf = $this->repository();
        $maschine = $ablauf->hole(new MaschinenKennung('flur'));
        $maschine->bruehen(Getraenk::Espresso, new Benutzername('anna'), new \DateTimeImmutable());
        $this->verbindung()->executeStatement('DROP TABLE verlauf');

        try {
            $ablauf->speichere($maschine);
            self::fail('Datenbankfehler erwartet');
        } catch (TableNotFoundException) {
        }

        self::assertSame(0, (int) $this->verbindung()->fetchOne('SELECT bezuege FROM maschine WHERE kennung = ?', ['flur']));
        self::assertSame(2000, (int) $this->verbindung()->fetchOne('SELECT wasser FROM maschine WHERE kennung = ?', ['flur']));
    }

    public function test_S41_der_verlauf_liefert_die_drei_neuesten_eintraege_neueste_zuerst(): void
    {
        $this->maschineEinrichten();
        $uhr = $this->uhr();
        foreach (['a', 'b', 'c', 'd', 'e'] as $wer) {
            $this->kaffeeBruehen('flur', Getraenk::Espresso, $wer, $uhr);
            $uhr->sleep(60);
        }

        $verlauf = $this->verlauf('flur', 3);

        self::assertSame(['e', 'd', 'c'], array_map(static fn ($eintrag): string => $eintrag->bezogenVon, $verlauf));
    }

    public function test_bei_gleichem_zeitstempel_bleibt_die_neueste_einfuegung_vorn(): void
    {
        $this->maschineEinrichten();
        $uhr = $this->uhr();
        foreach (['a', 'b', 'c'] as $wer) {
            $this->kaffeeBruehen('flur', Getraenk::Espresso, $wer, $uhr);
        }

        self::assertSame(['c', 'b', 'a'], $this->bezieher('flur'));
    }

    public function test_der_verlauf_sortiert_nach_zeit_und_nicht_nach_einfuegereihenfolge(): void
    {
        $this->maschineEinrichten();
        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'mittags', $this->uhr('2026-12-21 12:00:00 UTC'));
        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'abends', $this->uhr('2026-12-21 18:00:00 UTC'));
        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'morgens', $this->uhr('2026-12-21 08:00:00 UTC'));

        self::assertSame(['abends', 'mittags', 'morgens'], $this->bezieher('flur'));
        self::assertSame(['abends', 'mittags'], array_map(static fn ($eintrag): string => $eintrag->bezogenVon, $this->verlauf('flur', 2)));
    }

    public function test_der_verlauf_enthaelt_nur_bezuege_der_gefragten_maschine(): void
    {
        $this->maschineEinrichten('flur');
        $this->maschineEinrichten('kueche');

        $this->kaffeeBruehen('kueche', Getraenk::Kaffee, 'anna');

        self::assertSame([], $this->verlauf('flur'));
    }

    public function test_S42_eine_unbekannte_kennung_endet_mit_maschine_nicht_gefunden(): void
    {
        $this->expectException(MaschineNichtGefunden::class);

        (new EntkalkenHandler($this->repository()))(new Entkalken('gibtsnicht'));
    }

    public function test_wartung_wird_gespeichert(): void
    {
        $this->maschineEinrichten();
        $this->kaffeeBruehen('flur', Getraenk::Kaffee, 'anna');
        $ablauf = $this->repository();
        $maschine = $ablauf->hole(new MaschinenKennung('flur'));
        $maschine->wasserNachfuellen();
        $maschine->entkalken();
        $ablauf->speichere($maschine);

        $geladen = $this->repository()->hole(new MaschinenKennung('flur'));

        self::assertSame(2000, $geladen->wasser()->milliliter);
        self::assertSame(488, $geladen->bohnen()->gramm);
        self::assertSame(0, $geladen->bezuege());
    }

    public function test_der_wasser_handler_speichert_das_nachfuellen(): void
    {
        $this->maschineEinrichten();
        $this->kaffeeBruehen('flur', Getraenk::Kaffee, 'anna');

        (new WasserNachfuellenHandler($this->repository()))(new WasserNachfuellen('flur'));

        $geladen = $this->repository()->hole(new MaschinenKennung('flur'));
        self::assertSame(2000, $geladen->wasser()->milliliter);
        self::assertSame(488, $geladen->bohnen()->gramm);
        self::assertSame(1, $geladen->bezuege());
    }

    public function test_der_bohnen_handler_speichert_das_nachfuellen(): void
    {
        $this->maschineEinrichten();
        $this->kaffeeBruehen('flur', Getraenk::Kaffee, 'anna');

        (new BohnenNachfuellenHandler($this->repository()))(new BohnenNachfuellen('flur'));

        $geladen = $this->repository()->hole(new MaschinenKennung('flur'));
        self::assertSame(1800, $geladen->wasser()->milliliter);
        self::assertSame(500, $geladen->bohnen()->gramm);
        self::assertSame(1, $geladen->bezuege());
    }

    public function test_der_entkalken_handler_speichert_das_entkalken(): void
    {
        $this->maschineEinrichten();
        $this->kaffeeBruehen('flur', Getraenk::Kaffee, 'anna');

        (new EntkalkenHandler($this->repository()))(new Entkalken('flur'));

        $geladen = $this->repository()->hole(new MaschinenKennung('flur'));
        self::assertSame(0, $geladen->bezuege());
        self::assertSame(1800, $geladen->wasser()->milliliter);
        self::assertSame(488, $geladen->bohnen()->gramm);
    }

    public function test_speichern_lehnt_aenderungen_an_einer_zweiten_maschine_ab_und_schreibt_nichts(): void
    {
        $this->maschineEinrichten('flur');
        $this->maschineEinrichten('kueche');
        $entityManager = $this->neuerEntityManager();
        $ablauf = new DoctrineMaschinenRepository($entityManager);
        $flur = $ablauf->hole(new MaschinenKennung('flur'));
        $kueche = $ablauf->hole(new MaschinenKennung('kueche'));
        $kueche->bruehen(Getraenk::Espresso, new Benutzername('anna'), new \DateTimeImmutable());

        try {
            $ablauf->speichere($flur);
            self::fail('LogicException erwartet');
        } catch (\LogicException) {
        }

        self::assertFalse($entityManager->contains($kueche), 'Nach dem Fehler ist die Unit of Work verworfen.');
        self::assertFalse($entityManager->contains($flur));

        self::assertSame(2000, (int) $this->verbindung()->fetchOne('SELECT wasser FROM maschine WHERE kennung = ?', ['kueche']));
        self::assertSame(0, (int) $this->verbindung()->fetchOne('SELECT bezuege FROM maschine WHERE kennung = ?', ['kueche']));
        self::assertSame([], $this->verlauf('kueche'));
    }

    public function test_zweimal_gleichzeitig_einrichten_endet_mit_gleichzeitig_geaendert_statt_datenbankfehler(): void
    {
        $neu = static fn (): Maschine => Maschine::einrichten(new MaschinenKennung('flur'), 'Flur', new Wassermenge(2000), new Bohnenmenge(500), new Entkalkungsgrenze(50));
        $this->repository()->speichere($neu());

        $this->expectException(GleichzeitigGeaendert::class);

        $this->repository()->speichere($neu());
    }

    public function test_entkalken_ohne_zustandswechsel_prueft_trotzdem_die_version(): void
    {
        $this->maschineEinrichten();
        $entkalkenAblauf = $this->repository();
        $entkalken = $entkalkenAblauf->hole(new MaschinenKennung('flur'));
        $this->kaffeeBruehen('flur', Getraenk::Espresso, 'barista');

        $entkalken->entkalken();

        try {
            $entkalkenAblauf->speichere($entkalken);
            self::fail('GleichzeitigGeaendert erwartet');
        } catch (GleichzeitigGeaendert) {
        }

        self::assertSame(1, (int) $this->verbindung()->fetchOne('SELECT bezuege FROM maschine WHERE kennung = ?', ['flur']));
        self::assertSame(2, (int) $this->verbindung()->fetchOne('SELECT version FROM maschine WHERE kennung = ?', ['flur']));
    }

    public function test_ein_unveraenderter_zustand_erhoeht_die_version_beim_speichern(): void
    {
        $this->maschineEinrichten();
        $ablauf = $this->repository();
        $maschine = $ablauf->hole(new MaschinenKennung('flur'));
        $maschine->entkalken();

        $ablauf->speichere($maschine);
        $ablauf->speichere($maschine);

        self::assertSame(3, (int) $this->verbindung()->fetchOne('SELECT version FROM maschine WHERE kennung = ?', ['flur']));
    }

    public function test_eine_frisch_eingerichtete_maschine_mit_gleichem_endzustand_prueft_trotz_verlaufsereignis_die_version(): void
    {
        $ablauf = $this->repository();
        $maschine = Maschine::einrichten(new MaschinenKennung('flur'), 'Flur', new Wassermenge(2000), new Bohnenmenge(500), new Entkalkungsgrenze(50));
        $ablauf->speichere($maschine);
        $maschine->bruehen(Getraenk::Espresso, new Benutzername('anna'), new \DateTimeImmutable());
        $maschine->wasserNachfuellen();
        $maschine->bohnenNachfuellen();
        $maschine->entkalken();
        $this->verbindung()->executeStatement('UPDATE maschine SET version = version + 1 WHERE kennung = ?', ['flur']);

        try {
            $ablauf->speichere($maschine);
            self::fail('GleichzeitigGeaendert erwartet');
        } catch (GleichzeitigGeaendert) {
        }

        self::assertSame([], $this->verlauf('flur'));
    }
}
