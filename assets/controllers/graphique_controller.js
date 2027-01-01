/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';
import * as echarts from 'echarts/dist/echarts.esm.min.mjs';
import { construireOptions } from './graphique_options.js';

// Dessine un graphique ECharts (lignes, ou barres empilées US-019) dans la zone du composant Graphique (US-022). Le tableau de données est déjà rendu par le serveur :
// sans JavaScript il reste ouvert et lisible ; ici, une fois le graphique tracé, il se replie derrière « Afficher le tableau de données ».
// Rendu SVG : la CSP (style-src 'self') interdit tout attribut style posé en HTML ; ECharts n'agit que par le CSSOM (el.style.x = …).
// Les couleurs sont lues sur les jetons CSS du composant (graphiques clairs ou sombres), jamais écrites ici.
const JETONS = ['--chart-surface', '--chart-text', '--chart-text-muted', '--chart-grid', '--chart-axis'];

export default class extends Controller {
  static targets = ['zone', 'tableau'];
  static values = { options: Object };

  connect() {
    this.graphique = echarts.init(this.zoneTarget, null, { renderer: 'svg' });
    this.dessiner();
    this.element.classList.add('graphique--actif');
    if (this.hasTableauTarget) {
      this.tableauTarget.open = false;
    }

    this.observateur = new ResizeObserver(() => {
      this.graphique.resize();
      // Le choix des étiquettes dépend de la largeur : on redessine quand on passe d'un seuil à l'autre, pas à chaque pixel.
      if (Math.abs(this.zoneTarget.clientWidth - this.largeurDessinee) > 40) {
        this.dessiner();
      }
    });
    this.observateur.observe(this.zoneTarget);
    // Un changement de thème sans rechargement de la page redessine le graphique avec les jetons du nouveau thème.
    this.themeObservateur = new MutationObserver(() => this.dessiner());
    this.themeObservateur.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'data-charts'] });
  }

  dessiner() {
    const style = getComputedStyle(this.element);
    const couleurs = {};
    [...JETONS, ...this.optionsValue.series.flatMap((serie) => [serie.jeton, serie.etiquette].filter(Boolean)), ...(this.optionsValue.bande ? [this.optionsValue.bande.jeton] : []), ...(this.optionsValue.jetons || [])].forEach((jeton) => {
      couleurs[jeton] = style.getPropertyValue(jeton).trim();
    });
    this.largeurDessinee = this.zoneTarget.clientWidth;
    this.graphique.setOption(construireOptions({ ...this.optionsValue, largeur: this.zoneTarget.clientWidth }, couleurs), true);
  }

  disconnect() {
    this.observateur?.disconnect();
    this.themeObservateur?.disconnect();
    this.graphique?.dispose();
  }
}
