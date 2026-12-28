import { Controller } from '@hotwired/stimulus';

// Suivi d'un import (US-036) : tant que l'import est en cours, le cadre Turbo se recharge seul ; seul lui se met à jour.
// shortcut : interrogation toutes les 3 s même onglet masqué, à remplacer par Mercure/SSE quand le temps réel sera livré.
export default class extends Controller {
    static values = { url: String, delai: { type: Number, default: 3000 } };

    connect() {
        this.minuteur = setInterval(() => this.rafraichir(), this.delaiValue);
    }

    disconnect() {
        clearInterval(this.minuteur);
    }

    rafraichir() {
        // Le marqueur rendu par le serveur dit si l'import est terminé : plus rien à surveiller.
        if (this.element.querySelector('[data-suivi-termine="oui"]')) {
            clearInterval(this.minuteur);
            return;
        }
        if (this.element.busy) {
            return;
        }
        if (this.element.src) {
            this.element.reload();
        } else {
            this.element.src = this.urlValue;
        }
    }
}
