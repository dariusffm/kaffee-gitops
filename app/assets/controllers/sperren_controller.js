import { Controller } from '@hotwired/stimulus';

// Sperrt die Knöpfe eines Formulars nach dem Absenden, damit ein Doppelklick nicht doppelt bezieht.
// Der Timeout lässt den Browser erst die Formulardaten (mit dem gedrückten Knopf) einsammeln.
// Scheitert das Absenden, gibt turbo:submit-end die Knöpfe wieder frei. Nach einem Erfolg sperren wir erneut, denn
// Turbo gibt den gedrückten Knopf selbst frei, bevor die neue Seite steht. Eine Weiterleitung heißt: Der Server hat
// die Aktion verarbeitet, auch wenn erst die Seite danach scheitert. Dann würde ein zweiter Klick doppelt beziehen.
// Ein gesperrter Knopf verliert den Fokus; wer per Tastatur bedient, bekommt ihn nach einem Fehler zurück.
export default class extends Controller {
    connect() {
        this.zuruecksetzen();
    }

    sperren(ereignis) {
        const knopf = ereignis.submitter;
        this.tastaturKnopf = knopf?.matches(':focus-visible') ? knopf : null;
        setTimeout(() => this.alleSperren(), 0);
    }

    beendet(ereignis) {
        if (ereignis.detail.success || ereignis.detail.fetchResponse?.redirected) {
            this.alleSperren();
        } else {
            this.zuruecksetzen();
            this.tastaturKnopf?.focus();
        }
    }

    alleSperren() {
        this.knoepfe().forEach((knopf) => { knopf.disabled = true; });
    }

    zuruecksetzen() {
        this.knoepfe().forEach((knopf) => { knopf.disabled = knopf.dataset.gesperrt === 'ja'; });
    }

    knoepfe() {
        return this.element.querySelectorAll('button');
    }
}
