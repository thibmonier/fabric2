import { Controller } from '@hotwired/stimulus';

// Après un rendu du composant Live (envoi en erreur, demande de suppression), le bouton cliqué a disparu ou le formulaire a été
// remplacé : le focus retomberait sur <body> et le clavier repartirait du haut de la page (audit UX, sprint 7, WCAG 2.4.3).
// On le place sur le résumé d'erreurs, ou sur « Garder » quand une confirmation de suppression apparaît.
// Live Component ne diffuse pas d'événement DOM de rendu : on observe les changements du composant lui-même.
export default class extends Controller {
    static targets = ['resume', 'garder'];

    connect() {
        this.observateur = new MutationObserver(() => this.placer());
        this.observateur.observe(this.element, { childList: true, subtree: true, characterData: true });
    }

    disconnect() {
        this.observateur?.disconnect();
    }

    placer() {
        const cible = this.hasResumeTarget ? this.resumeTarget : this.hasGarderTarget ? this.garderTarget : null;
        if (cible && document.activeElement !== cible) {
            cible.focus();
        }
    }
}
