import { Controller } from '@hotwired/stimulus';
import { indexVise } from './onglets_logique.js';

// Barre d'onglets de la fiche projet (US-064) : flèches, début et fin déplacent le focus d'un onglet à l'autre (Entrée l'ouvre,
// c'est un lien) ; l'onglet courant est amené dans la zone défilante à 375 px.
export default class extends Controller {
    static targets = ['lien'];

    connect() {
        const courant = this.liensTargets.find((lien) => 'page' === lien.getAttribute('aria-current'));
        if (courant) {
            // Défilement de la barre seule : scrollIntoView ferait aussi défiler la page.
            this.element.scrollLeft = Math.max(0, courant.offsetLeft - (this.element.clientWidth - courant.offsetWidth) / 2);
        }
    }

    touche(event) {
        const index = this.liensTargets.indexOf(document.activeElement);
        const vise = index < 0 ? null : indexVise(event.key, index, this.liensTargets.length);
        if (null === vise) {
            return;
        }
        event.preventDefault();
        this.liensTargets[vise].focus();
    }
}
