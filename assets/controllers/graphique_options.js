// Options ECharts d'un graphique en lignes (US-022) ou en barres empilées horizontales (US-019), construites à partir des données du serveur et des couleurs des jetons CSS (US-022).
// Fonction pure, sans ECharts ni DOM : testée par node --test tests/Js. Une valeur absente (null) reste un trou, jamais un zéro.

import { construireOptionsDerive, construireOptionsNuage } from './graphique_options_projets.js';

const SYMBOLES = ['circle', 'diamond', 'rect', 'triangle'];

export function construireOptions(donnees, couleurs) {
  if ('derive' === donnees.type) {
    return construireOptionsDerive(donnees, couleurs);
  }
  if ('nuage' === donnees.type) {
    return construireOptionsNuage(donnees, couleurs);
  }
  if ('barres' === donnees.type) {
    return construireOptionsBarres(donnees, couleurs);
  }
  if ('colonnes' === donnees.type) {
    return construireOptionsColonnes(donnees, couleurs);
  }
  const unite = donnees.unite;
  const texteMuet = couleurs['--chart-text-muted'];
  const nombre = (valeur) => (null === valeur || undefined === valeur ? 'non calculé' : `${valeur} ${unite}`);

  return {
    animation: false,
    backgroundColor: fond(donnees, couleurs),
    textStyle: { color: couleurs['--chart-text'], fontFamily: 'inherit' },
    aria: { enabled: true, label: { description: decrire(donnees) } },
    grid: { left: 8, right: 16, top: 16, bottom: 48, containLabel: true },
    legend: { bottom: 0, textStyle: { color: couleurs['--chart-text'] }, itemWidth: 24, itemHeight: 12 },
    tooltip: {
      trigger: 'axis',
      confine: true,
      valueFormatter: nombre,
      backgroundColor: couleurs['--chart-surface'],
      borderColor: couleurs['--chart-grid'],
      textStyle: { color: couleurs['--chart-text'] },
    },
    xAxis: {
      type: 'category',
      boundaryGap: false,
      data: donnees.categories,
      axisLabel: { color: texteMuet },
      axisLine: { lineStyle: { color: couleurs['--chart-axis'] } },
      axisTick: { lineStyle: { color: couleurs['--chart-axis'] } },
    },
    yAxis: {
      type: 'value',
      min: 0,
      axisLabel: { color: texteMuet, formatter: (valeur) => `${valeur} ${unite}` },
      splitLine: { lineStyle: { color: couleurs['--chart-grid'] } },
    },
    series: donnees.series.map((serie, rang) => construireSerie(serie, rang, couleurs[serie.jeton])),
  };
}

function construireSerie(serie, rang, couleur) {
  const pointille = 'pointille' === serie.trait;

  return {
    name: serie.nom,
    type: 'line',
    data: serie.valeurs,
    connectNulls: false,
    showSymbol: !pointille,
    symbol: SYMBOLES[rang % SYMBOLES.length],
    symbolSize: 8,
    lineStyle: { color: couleur, width: 2.4, type: pointille ? 'dashed' : 'solid' },
    itemStyle: { color: couleur },
  };
}

function decrire(donnees) {
  const noms = donnees.series.map((serie) => serie.nom.toLowerCase()).join(', ');
  const debut = donnees.categories[0];
  const fin = donnees.categories[donnees.categories.length - 1];

  return `${donnees.titre} : ${noms}, en ${donnees.unite}, du ${debut} au ${fin}. Le tableau de données sous le graphique donne toutes les valeurs.`;
}

// Barres empilées horizontales : une ligne par catégorie (une semaine), un segment par série (ferme, provisoire…). Une série d'annotations
// sans largeur, empilée en dernier, écrit à la fin de chaque ligne un texte du serveur (taux et état en toutes lettres, jamais la seule couleur).
function construireOptionsBarres(donnees, couleurs) {
  const texte = couleurs['--chart-text'];
  const texteMuet = couleurs['--chart-text-muted'];
  // Écran étroit : la version courte du serveur remplace l'annotation, qui sinon déborde sur la barre voisine (le tableau de données garde le texte entier).
  const courtes = donnees.annotationsCourtes || [];
  const annotations = etroit(donnees) && courtes.length > 0 ? courtes : donnees.annotations || [];
  // Repères (US-063) : un trait vertical par catégorie, au reste à faire ; une catégorie sans valeur n'a pas de repère.
  const reperes = Array.isArray(donnees.reperes) ? construireReperesBarres(donnees, texte) : null;
  const noms = [...donnees.series.map((serie) => serie.nom), ...(reperes ? [reperes.name] : [])];

  return {
    animation: false,
    backgroundColor: fond(donnees, couleurs),
    textStyle: { color: texte, fontFamily: 'inherit' },
    aria: { enabled: true, label: { description: decrire(donnees) } },
    grid: { left: 8, right: margeDroite(annotations), top: 8, bottom: 40, containLabel: true },
    legend: { data: noms, bottom: 0, textStyle: { color: texte }, itemWidth: 14, itemHeight: 10 },
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
      confine: true,
      className: 'graphique-infobulle',
      formatter: (points) => construireInfobulle(points, donnees.unite),
      backgroundColor: couleurs['--chart-surface'],
      borderColor: couleurs['--chart-grid'],
      textStyle: { color: texte },
    },
    xAxis: { type: 'value', min: 0, axisLabel: { color: texteMuet, formatter: formater }, splitLine: { lineStyle: { color: couleurs['--chart-grid'] } } },
    yAxis: {
      type: 'category',
      inverse: true,
      data: donnees.categories,
      axisLabel: { color: texte, fontWeight: 600 },
      axisLine: { lineStyle: { color: couleurs['--chart-axis'] } },
      axisTick: { show: false },
    },
    series: [
      ...donnees.series.map((serie) => construireBarre(serie, couleurs)),
      {
        name: '',
        type: 'bar',
        stack: 'effectif',
        silent: true,
        data: donnees.categories.map(() => 0),
        label: { show: true, position: 'right', color: texte, fontWeight: 700, formatter: (point) => annotations[point.dataIndex] || '' },
      },
      ...(reperes ? [reperes] : []),
    ],
  };
}

function construireReperesBarres(donnees, couleurTexte) {
  return {
    name: donnees.nomRepere || 'Reste à faire',
    type: 'scatter',
    z: 10,
    symbol: 'rect',
    symbolSize: [3, 34],
    itemStyle: { color: couleurTexte },
    data: donnees.reperes.map((valeur, rang) => (null === valeur || undefined === valeur ? null : [valeur, rang])).filter(Boolean),
  };
}

// `etiquette` (facultatif) : jeton de la couleur du chiffre dans le segment, pour rester lisible sur un fond foncé.
// `contour` (facultatif) : un segment trop pâle pour tenir 3:1 sur la surface est cerné par la couleur des axes.
// `hachure` (facultatif) : segment hachuré au contour pointillé (jours non couverts), le motif porte le statut et non la couleur seule.
function construireBarre(serie, couleurs) {
  const couleur = couleurs[serie.jeton];
  const style = { color: couleur, borderRadius: 3, borderColor: couleurs['--chart-axis'], borderWidth: serie.contour ? 1 : 0 };
  if (serie.hachure) {
    Object.assign(style, { borderColor: couleur, borderWidth: 1.5, borderType: 'dashed', decal: { symbol: 'rect', dashArrayX: [1, 0], dashArrayY: [2, 4], rotation: Math.PI / 4, color: couleurs['--chart-surface'] } });
  }

  return {
    name: serie.nom,
    type: 'bar',
    stack: 'effectif',
    data: serie.valeurs,
    barMaxWidth: 34,
    itemStyle: style,
    label: { show: true, position: 'inside', color: couleurs[serie.etiquette] || couleurs['--chart-text'], fontWeight: 600, formatter: (point) => (point.value ? formater(point.value) : '') },
  };
}

// Largeur approchée d'un caractère de l'annotation (13 px gras) : la marge droite laisse le texte entier dans le canevas.
// shortcut: estimation par nombre de caractères, mesurer le texte (canvas) si la police change.
const LARGEUR_CARACTERE = 8;

function margeDroite(annotations) {
  const plusLongue = annotations.reduce((max, texte) => Math.max(max, texte.length), 0);

  return 0 === plusLongue ? 8 : plusLongue * LARGEUR_CARACTERE + 16;
}

// Infobulle en HTML sans style en ligne (CSP) : une ligne « nom : valeur unité » par série nommée ; la série d'annotations (nom vide) est ignorée.
function construireInfobulle(points, unite) {
  const lignes = points
    .filter((point) => '' !== point.seriesName)
    .map((point) => `<div class="graphique-infobulle__ligne">${echapper(point.seriesName)} : ${echapper(formater(Array.isArray(point.value) ? point.value[0] : point.value))} ${echapper(unite)}</div>`);
  const titre = points.length > 0 ? `<div class="graphique-infobulle__titre">${echapper(points[0].axisValueLabel)}</div>` : '';

  return titre + lignes.join('');
}

function echapper(valeur) {
  return String(valeur).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

// Les nombres du graphique s'écrivent comme ceux des tableaux : virgule décimale, jamais « 2.5 ».
function formater(valeur, decimales = 2) {
  return 'number' === typeof valeur ? valeur.toLocaleString('fr-FR', { maximumFractionDigits: decimales ?? 2 }) : String(valeur);
}

// Colonnes empilées par semaine (écran Staffing et ressources) : ferme plein, provisoire hachuré au contour pointillé, trait de capacité
// dont l'écart est écrit au-dessus. Fond transparent : la carte porte la surface (clair ou sombre) et les jetons --chart-* du conteneur.
// Le motif et le texte portent le statut ; la couleur n'est qu'un renfort.
function construireOptionsColonnes(donnees, couleurs) {
  const texte = couleurs['--chart-text'];
  const annotations = donnees.annotations || [];
  const avecCapacite = Array.isArray(donnees.capacite) && donnees.capacite.length > 0;
  const bande = donnees.bande || null;
  const avecReperes = !avecCapacite && annotations.length > 0;
  const noms = [...donnees.series.map((serie) => serie.nom), ...(avecCapacite ? ['Capacité'] : []), ...(bande ? [bande.nom] : [])];
  // Sous 600 px les écarts se chevauchent : une étiquette sur deux ; le tableau de données donne toutes les valeurs.
  const pas = etroit(donnees) ? 2 : 1;

  return {
    animation: false,
    backgroundColor: 'transparent',
    textStyle: { color: texte, fontFamily: 'inherit' },
    aria: { enabled: true, label: { description: decrire(donnees) } },
    grid: { left: 8, right: 16, top: 28, bottom: 48, containLabel: true },
    legend: { data: noms, bottom: 0, textStyle: { color: texte }, itemWidth: 14, itemHeight: 10 },
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
      confine: true,
      className: 'graphique-infobulle',
      formatter: (points) => construireInfobulle(points, donnees.unite),
      backgroundColor: couleurs['--chart-surface'],
      borderColor: couleurs['--chart-grid'],
      textStyle: { color: texte },
    },
    xAxis: {
      type: 'category',
      data: donnees.categories,
      axisLabel: { color: texte, fontWeight: 600, interval: donnees.categories.length > 8 ? 'auto' : 0, formatter: (libelle) => libelle.replace(' · ', '\n') },
      axisLine: { lineStyle: { color: couleurs['--chart-axis'] } },
      axisTick: { show: false },
    },
    // La bande de cible reste dans le champ même quand toutes les colonnes sont plus basses : l'écart se voit.
    yAxis: { type: 'value', min: 0, ...(bande ? { max: (valeurs) => arrondirAuPalier(Math.max(valeurs.max, bande.max)) } : {}), axisLabel: { color: couleurs['--chart-text-muted'], formatter: formater }, splitLine: { lineStyle: { color: couleurs['--chart-grid'] } } },
    series: [
      ...donnees.series.map((serie) => construireColonne(serie, couleurs, donnees.decimalesEtiquettes, colonneTropEtroite(donnees))),
      ...(bande ? [construireBande(bande, couleurs)] : []),
      ...(avecReperes ? [construireReperes(donnees, couleurs)] : []),
      ...(avecCapacite ? [{
        name: 'Capacité',
        type: 'line',
        data: donnees.capacite,
        symbol: 'rect',
        symbolSize: [34, 3],
        lineStyle: { width: 0 },
        itemStyle: { color: texte },
        label: { show: true, position: 'top', color: texte, fontWeight: 700, formatter: (point) => (0 === point.dataIndex % pas ? annotations[point.dataIndex] || '' : '') },
      }] : []),
    ],
  };
}

// Bande de cible (écran Finance) : une zone entre le minimum et le maximum, derrière les colonnes. Elle vit dans une série vide pour figurer dans la légende.
// shortcut: bande unique, la même sur toutes les colonnes ; une cible par mois quand elle variera.
function construireBande(bande, couleurs) {
  return {
    name: bande.nom,
    type: 'bar',
    data: [],
    itemStyle: { color: couleurs[bande.jeton], opacity: 0.25 },
    markArea: { silent: true, itemStyle: { color: couleurs[bande.jeton], opacity: 0.25 }, data: [[{ yAxis: bande.min }, { yAxis: bande.max }]] },
  };
}

// Repères sans trait de capacité : le texte du serveur (▲ sous la cible) s'écrit au-dessus de chaque colonne, à la hauteur de son total.
function construireReperes(donnees, couleurs) {
  const annotations = donnees.annotations;
  const totaux = donnees.categories.map((_, rang) => donnees.series.reduce((somme, serie) => somme + (serie.valeurs[rang] || 0), 0));

  return {
    name: 'Repères',
    type: 'line',
    data: totaux,
    silent: true,
    symbol: 'rect',
    symbolSize: 0,
    lineStyle: { width: 0 },
    tooltip: { show: false },
    label: { show: true, position: 'top', offset: [0, -6], color: couleurs['--chart-text'], fontWeight: 700, formatter: (point) => annotations[point.dataIndex] || '' },
  };
}

function construireColonne(serie, couleurs, decimales, tropEtroite) {
  const couleur = couleurs[serie.jeton];
  const style = { color: couleur, borderColor: couleurs['--chart-axis'], borderWidth: serie.contour ? 1 : 0 };
  if (serie.hachure) {
    Object.assign(style, { borderColor: couleur, borderWidth: 1.5, borderType: 'dashed', decal: { symbol: 'rect', dashArrayX: [1, 0], dashArrayY: [2, 4], rotation: Math.PI / 4, color: couleurs['--chart-surface'] } });
  }

  return {
    name: serie.nom,
    type: 'bar',
    stack: 'charge',
    data: serie.valeurs,
    barMaxWidth: 42,
    itemStyle: style,
    label: { show: true, position: 'inside', color: couleurs[serie.etiquette] || texteSurSerie(serie, couleurs), fontWeight: 600, formatter: (point) => (point.value && !tropEtroite ? formater(point.value, decimales) : '') },
  };
}

function texteSurSerie(serie, couleurs) {
  return serie.hachure ? couleurs['--chart-text'] : couleurs['--chart-surface'];
}

// Surface « carte » (donnees.transparent) : le graphique n'impose aucun fond, la carte porte la surface claire ou sombre.
function fond(donnees, couleurs) {
  return donnees.transparent ? 'transparent' : couleurs['--chart-surface'];
}

// `largeur` (px de la zone, posée par le contrôleur) est facultative : sans elle, rien n'est masqué.
const LARGEUR_ETROITE = 600;
const LARGEUR_MIN_CHIFFRE = 30; // « 121 » en 13 px gras
const MARGES_HORIZONTALES = 56; // axe vertical et marges de la grille

function etroit(donnees) {
  return undefined !== donnees.largeur && donnees.largeur < LARGEUR_ETROITE;
}

function colonneTropEtroite(donnees) {
  return undefined !== donnees.largeur && (donnees.largeur - MARGES_HORIZONTALES) / donnees.categories.length < LARGEUR_MIN_CHIFFRE;
}

// Maximum de l'axe sur un demi-palier de la puissance de dix du maximum (320 donne 350) : la dernière graduation ne se superpose plus à la précédente.
function arrondirAuPalier(maximum) {
  if (maximum <= 0) {
    return maximum;
  }
  const palier = 10 ** Math.floor(Math.log10(maximum)) / 2;

  return Math.ceil(maximum / palier) * palier;
}
