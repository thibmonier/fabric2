import { Controller } from '@hotwired/stimulus';

// Après un rendu du composant Live (envoi en erreur, demande de suppression), le bouton cliqué a disparu ou le formulaire a été
// remplacé : le focus retomberait sur <body> et le clavier repartirait du haut de la page (audit UX, sprint 7, WCAG 2.4.3).
// On le place sur le résumé d'erreurs, ou sur « Garder » quand une confirmation de suppression apparaît.
export default class extends Controller {
    static targets = ['resume', 'garder'];

    placer() {
        if (this.hasResumeTarget) {
            this.resumeTarget.focus();
        } else if (this.hasGarderTarget) {
            this.garderTarget.focus();
        }
    }
}
