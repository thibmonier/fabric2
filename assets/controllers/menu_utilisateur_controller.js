import { Controller } from '@hotwired/stimulus';

// Menu utilisateur de l'en-tête (US-029) : un <details> natif ; ce contrôleur ajoute Échap et le retour du focus.
export default class extends Controller {
    toucheEnfoncee(event) {
        if ('Escape' !== event.key || !this.element.open) {
            return;
        }
        this.replier();
        // Sans cela le focus resterait dans un panneau devenu invisible.
        this.element.querySelector('summary').focus();
    }

    // Un clic hors du menu le referme, comme dans la maquette ; le focus reste où l'utilisateur a cliqué.
    cliqueAilleurs(event) {
        if (this.element.open && !this.element.contains(event.target)) {
            this.replier();
        }
    }

    replier() {
        this.element.open = false;
    }
}
