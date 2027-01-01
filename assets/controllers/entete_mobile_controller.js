import { Controller } from '@hotwired/stimulus';

// En-tête replié sous 600 px (US-053, maquette coque-mobile) : deux boutons (recherche, menu) ouvrent et ferment leur zone.
// Le repli n'existe qu'une fois ce contrôleur connecté (classe « coque--repliable ») : sans JavaScript, tout reste visible.
export default class extends Controller {
    connect() {
        this.element.classList.add('coque--repliable');
    }

    basculerMenu() {
        this.basculer('menu', 'coque--menu-ouvert', 'Ouvrir le menu', 'Fermer le menu');
    }

    basculerRecherche() {
        this.basculer('recherche', 'coque--recherche-ouverte', 'Rechercher un projet ou un client', 'Fermer la recherche');
        if (this.element.classList.contains('coque--recherche-ouverte')) {
            this.element.querySelector('#recherche-mobile input')?.focus();
        }
    }

    // Échap ferme ce qui est ouvert et rend le focus au bouton concerné.
    toucheEnfoncee(event) {
        if ('Escape' !== event.key) {
            return;
        }
        if (this.element.classList.contains('coque--menu-ouvert')) {
            this.basculerMenu();
            this.bouton('menu')?.focus();
        } else if (this.element.classList.contains('coque--recherche-ouverte')) {
            this.basculerRecherche();
            this.bouton('recherche')?.focus();
        }
    }

    // Une page mise en cache par Turbo ne doit pas revenir avec un panneau ouvert.
    replier() {
        for (const [nom, classe] of [['menu', 'coque--menu-ouvert'], ['recherche', 'coque--recherche-ouverte']]) {
            if (this.element.classList.contains(classe)) {
                this.element.classList.remove(classe);
                this.bouton(nom)?.setAttribute('aria-expanded', 'false');
            }
        }
    }

    basculer(nom, classe, libelleOuvrir, libelleFermer) {
        const ouvert = this.element.classList.toggle(classe);
        const bouton = this.bouton(nom);
        bouton?.setAttribute('aria-expanded', String(ouvert));
        bouton?.setAttribute('aria-label', ouvert ? libelleFermer : libelleOuvrir);
    }

    bouton(nom) {
        return this.element.querySelector(`[data-entete-mobile-bouton="${nom}"]`);
    }
}
