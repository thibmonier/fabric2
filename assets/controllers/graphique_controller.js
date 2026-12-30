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
    const style = getComputedStyle(this.element);
    const couleurs = {};
    [...JETONS, ...this.optionsValue.series.flatMap((serie) => [serie.jeton, serie.etiquette].filter(Boolean))].forEach((jeton) => {
      couleurs[jeton] = style.getPropertyValue(jeton).trim();
    });

    this.graphique = echarts.init(this.zoneTarget, null, { renderer: 'svg' });
    this.graphique.setOption(construireOptions(this.optionsValue, couleurs));
    this.element.classList.add('graphique--actif');
    if (this.hasTableauTarget) {
      this.tableauTarget.open = false;
    }

    this.observateur = new ResizeObserver(() => this.graphique.resize());
    this.observateur.observe(this.zoneTarget);
  }

  disconnect() {
    this.observateur?.disconnect();
    this.graphique?.dispose();
  }
}
