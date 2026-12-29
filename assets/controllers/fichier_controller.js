import { Controller } from '@hotwired/stimulus';

// Champ fichier de la maquette imports (US-038) : le contrôle natif est masqué, le nom du fichier choisi est affiché en français.
export default class extends Controller {
    static targets = ['entree', 'nom'];
    static values = { vide: { type: String, default: 'Aucun fichier choisi' } };

    choisir() {
        this.nomTarget.textContent = this.entreeTarget.files.length > 0 ? this.entreeTarget.files[0].name : this.videValue;
    }
}
