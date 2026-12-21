import { Controller } from '@hotwired/stimulus';

// Lädt den Turbo-Frame mit den Kacheln regelmäßig neu. Läuft die Sitzung ab, leitet der Server auf die
// Anmeldeseite um; sie hat keinen passenden Frame. Dann zeigen wir einen Hinweis statt die Seite einzubetten.
// Jede andere Antwort ohne Frame (etwa ein 500) ist nur eine Störung: Hinweis zeigen, weiter versuchen.
// Solange jemand im Frame arbeitet (Fokus oder laufende Aktion), bleibt sein Inhalt stehen.
const TAKTE_BIS_NEUVERSUCH = 3;

export default class extends Controller {
    static targets = ['rahmen', 'hinweis', 'stoerung', 'ansage'];
    static values = { url: String, intervall: { type: Number, default: 5000 } };

    connect() {
        this.zustaende = this.aktuelleZustaende();
        this.sendet = false;
        this.laedt = false;
        this.wartetakte = 0;
        this.takt = setInterval(() => this.aktualisieren(), this.intervallValue);
    }

    disconnect() {
        clearInterval(this.takt);
    }

    aktualisieren() {
        if (document.hidden) {
            return;
        }
        // Die Aktion hängt. Der erste Takt kann kurz nach dem Absenden kommen und zählt deshalb noch nicht.
        if (this.sendet) {
            this.wartetakte += 1;
            if (this.wartetakte > 1) {
                this.stoerungZeigen();
            }
            return;
        }
        if (this.wirdBedient()) {
            return;
        }
        // Die letzte Anfrage hängt noch. Ein Neuladen bricht sie ab, und Abbrüche meldet Turbo nicht als Fehler.
        // Das Attribut "busy" hilft hier nicht: Turbo entfernt es schon, bevor der Inhalt der Antwort da ist.
        if (this.laedt) {
            this.stoerungZeigen();
            this.wartetakte += 1;
            if (this.wartetakte < TAKTE_BIS_NEUVERSUCH) {
                return;
            }
        }
        this.wartetakte = 0;
        this.laedt = true;
        if (this.rahmenTarget.src) {
            this.rahmenTarget.reload();
        } else {
            this.rahmenTarget.src = this.urlValue;
        }
    }

    rahmenFehlt(ereignis) {
        ereignis.preventDefault();
        this.laedt = false;
        if (new URL(ereignis.detail.response.url).pathname === '/anmelden') {
            clearInterval(this.takt);
            this.stoerungTarget.hidden = true;
            this.hinweisTarget.hidden = false;
        } else {
            this.stoerungZeigen();
        }
    }

    // Gar keine Antwort (Server weg, Netz weg): Turbo meldet das eigens, beim Polling wie beim Absenden einer Aktion.
    verbindungFehlt(ereignis) {
        this.anfrageBeendet(ereignis);
        this.stoerungZeigen();
    }

    // Ein 5xx ohne HTML verarbeitet Turbo stillschweigend, ohne frame-missing.
    antwortErhalten(ereignis) {
        if (ereignis.detail.fetchResponse.statusCode >= 500) {
            this.anfrageBeendet(ereignis);
            this.stoerungZeigen();
        }
    }

    // Die Prüfung läuft erst im Moment des Ersetzens: Der Fokus kann während der Anfrage in den Frame gewandert sein.
    vorDemErsetzen(ereignis) {
        const ersetzen = ereignis.detail.render;
        ereignis.detail.render = (alt, neu) => {
            if (!this.wirdBedient()) {
                ersetzen(alt, neu);
            }
        };
    }

    // Die Ereignisse kommen auch von den Formularen im Frame; nur die eigenen des Frames beenden sein Laden.
    anfrageBeendet(ereignis) {
        if (ereignis.target === this.rahmenTarget) {
            this.laedt = false;
        }
    }

    // Ist die Sitzung abgelaufen, hilft nur neu anmelden; dieser Hinweis hat Vorrang.
    stoerungZeigen() {
        this.stoerungTarget.hidden = !this.hinweisTarget.hidden;
    }

    sendenBeginnt() {
        this.sendet = true;
        this.wartetakte = 0;
    }

    // Nach einem Erfolg oder einer Weiterleitung ersetzt Turbo gleich die ganze Seite; bis dahin ruht das Polling.
    sendenEndet(ereignis) {
        this.sendet = Boolean(ereignis.detail.success || ereignis.detail.fetchResponse?.redirected);
    }

    wirdBedient() {
        return this.sendet || this.rahmenTarget.contains(document.activeElement);
    }

    rahmenGeladen() {
        this.laedt = false;
        this.stoerungTarget.hidden = true;
        this.zustandswechselAnsagen();
    }

    zustandswechselAnsagen() {
        const neu = this.aktuelleZustaende();
        const wechsel = Object.entries(neu)
            .filter(([name, text]) => name in this.zustaende && this.zustaende[name] !== text)
            .map(([name, text]) => `${name}: ${text}.`);
        this.zustaende = neu;
        if (wechsel.length > 0) {
            this.ansageTarget.textContent = wechsel.join(' ');
        }
    }

    aktuelleZustaende() {
        const zustaende = {};
        this.rahmenTarget.querySelectorAll('article[data-maschine]').forEach((kachel) => {
            zustaende[kachel.querySelector('h2').textContent.trim()] = kachel.querySelector('[data-zustandstext]').textContent.trim();
        });
        return zustaende;
    }
}
