import { Controller } from '@hotwired/stimulus';

// Déplace le focus sur le premier champ du bloc dès qu'il apparaît : le bouton cliqué a disparu du rendu et le focus
// retomberait sur <body> (audit UX, sprint 6). Le lecteur d'écran lit alors l'étiquette puis la proposition.
export default class extends Controller {
    connect() {
        this.element.querySelector('textarea, input, select')?.focus();
    }
}
