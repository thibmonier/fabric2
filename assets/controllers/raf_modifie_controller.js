import { Controller } from '@hotwired/stimulus';
import { differe } from './raf_modifie_logique.js';

// Active le bouton d'une ligne du tableau de saisie du reste à faire seulement si sa valeur change (US-033).
// Le serveur rend déjà le bon état ; ce contrôleur le suit à chaque frappe, sans attendre un aller-retour.
export default class extends Controller {
  verifier(event) {
    this.#synchroniser(event.target);
  }

  verifierTout() {
    this.element.querySelectorAll('input[data-raf-modifie-champ]').forEach((champ) => this.#synchroniser(champ));
  }

  #synchroniser(champ) {
    const bouton = champ.closest('tr')?.querySelector('button[data-enregistrer]');
    if (bouton) {
      bouton.disabled = !differe(champ.value, champ.dataset.rafModifieEnregistreParam);
    }
  }
}
