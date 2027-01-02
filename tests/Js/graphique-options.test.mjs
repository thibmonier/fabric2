// Options ECharts construites à partir des données du serveur et des couleurs lues dans les jetons CSS (US-022).
// Lancement : node --test tests/Js
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { construireOptions } from '../../assets/controllers/graphique_options.js';

const donnees = {
  titre: 'Atterrissage dans le temps',
  unite: 'j',
  categories: ['13/12', '20/12', '29/12'],
  series: [
    { nom: 'Consommé', jeton: '--chart-1', valeurs: [10, 20, 32], trait: 'plein' },
    { nom: 'Atterrissage', jeton: '--chart-2', valeurs: [null, 80, 80], trait: 'plein' },
    { nom: 'Budget', jeton: '--chart-text-muted', valeurs: [135, 135, 135], trait: 'pointille' },
  ],
};
const couleurs = {
  '--chart-1': '#2F6FDB',
  '--chart-2': '#C98500',
  '--chart-text-muted': '#555A77',
  '--chart-text': '#0B0E2A',
  '--chart-grid': '#E6E8F1',
  '--chart-axis': '#8A8FA8',
  '--chart-surface': '#FFFFFF',
};

test('une série de lignes par série du serveur, colorée par son jeton', () => {
  const options = construireOptions(donnees, couleurs);

  assert.deepEqual(options.series.map((s) => s.name), ['Consommé', 'Atterrissage', 'Budget']);
  assert.deepEqual(options.series.map((s) => s.itemStyle.color), ['#2F6FDB', '#C98500', '#555A77']);
  assert.equal(options.series[0].type, 'line');
});

test('une valeur absente reste un trou : jamais reliée ni remplacée par zéro', () => {
  const options = construireOptions(donnees, couleurs);

  assert.equal(options.series[1].data[0], null);
  assert.equal(options.series[1].connectNulls, false);
});

test('le budget est en pointillés et sans symbole : le statut ne tient pas à la seule couleur', () => {
  const options = construireOptions(donnees, couleurs);

  assert.equal(options.series[2].lineStyle.type, 'dashed');
  assert.equal(options.series[2].showSymbol, false);
  assert.equal(options.series[0].lineStyle.type, 'solid');
});

test('le moteur ARIA décrit le graphique et le rendu est du SVG sans animation', () => {
  const options = construireOptions(donnees, couleurs);

  assert.equal(options.aria.enabled, true);
  assert.match(options.aria.label.description, /Atterrissage dans le temps/);
  assert.equal(options.animation, false);
});

test('les axes, la grille et les textes prennent les couleurs des jetons', () => {
  const options = construireOptions(donnees, couleurs);

  assert.equal(options.xAxis.axisLabel.color, '#555A77');
  assert.equal(options.yAxis.splitLine.lineStyle.color, '#E6E8F1');
  assert.equal(options.xAxis.axisLine.lineStyle.color, '#8A8FA8');
  assert.equal(options.textStyle.color, '#0B0E2A');
  assert.equal(options.backgroundColor, '#FFFFFF');
});

test('l\'unité est reprise dans l\'info-bulle et sur l\'axe', () => {
  const options = construireOptions(donnees, couleurs);

  assert.equal(options.yAxis.axisLabel.formatter(100), '100 j');
});

// US-019 : barres empilées horizontales (activité des 4 semaines), un effectif par catégorie et un libellé d'état par ligne.
const barres = {
  type: 'barres',
  titre: 'Activité sur 4 semaines',
  unite: 'personnes',
  categories: ['S1 · 4 janv.', 'S2 · 11 janv.'],
  annotations: ['7,7 %', '12,5 % · à surveiller'],
  series: [
    { nom: 'Ferme', jeton: '--chart-1', valeurs: [21, 0] },
    { nom: 'Sans mission', jeton: '--chart-2', valeurs: [2, 3] },
  ],
};

test('barres : une série empilée par catégorie, colorée par son jeton, plus une série d\'annotations sans largeur', () => {
  const options = construireOptions(barres, couleurs);

  assert.deepEqual(options.series.slice(0, 2).map((s) => s.name), ['Ferme', 'Sans mission']);
  assert.ok(options.series.every((s) => s.type === 'bar' && s.stack === 'effectif'));
  assert.deepEqual(options.series.slice(0, 2).map((s) => s.itemStyle.color), ['#2F6FDB', '#C98500']);
  assert.equal(options.series.length, 3);
  assert.deepEqual(options.series[2].data, [0, 0]);
});

test('barres : les semaines se lisent de haut en bas et les effectifs vont vers la droite', () => {
  const options = construireOptions(barres, couleurs);

  assert.equal(options.yAxis.type, 'category');
  assert.equal(options.yAxis.inverse, true);
  assert.deepEqual(options.yAxis.data, barres.categories);
  assert.equal(options.xAxis.type, 'value');
});

test('barres : un effectif nul n\'affiche pas d\'étiquette, les autres disent leur valeur', () => {
  const options = construireOptions(barres, couleurs);
  const format = options.series[0].label.formatter;

  assert.equal(format({ value: 21 }), '21');
  assert.equal(format({ value: 0 }), '');
});

test('barres : le taux et l\'état de chaque semaine sont écrits en fin de ligne, en toutes lettres', () => {
  const options = construireOptions(barres, couleurs);
  const format = options.series[2].label.formatter;

  assert.equal(format({ dataIndex: 0 }), '7,7 %');
  assert.equal(format({ dataIndex: 1 }), '12,5 % · à surveiller');
});

test('barres : la légende ne liste pas la série d\'annotations et la description cite les catégories', () => {
  const options = construireOptions(barres, couleurs);

  assert.deepEqual(options.legend.data, ['Ferme', 'Sans mission']);
  assert.match(options.aria.label.description, /ferme, sans mission/);
  assert.match(options.aria.label.description, /personnes/);
});

test('barres : le chiffre d\'un segment prend la couleur du jeton « etiquette » quand il est donné', () => {
  const options = construireOptions({ ...barres, series: [{ nom: 'Ferme', jeton: '--chart-1', etiquette: '--chart-surface', valeurs: [21, 0] }] }, couleurs);

  assert.equal(options.series[0].label.color, '#FFFFFF');
});

test('barres : un segment pâle (« contour ») est cerné par la couleur des axes pour tenir le contraste 3:1', () => {
  const options = construireOptions({ ...barres, series: [{ nom: 'Congés', jeton: '--chart-neutral', contour: true, valeurs: [2, 6] }, { nom: 'Ferme', jeton: '--chart-1', valeurs: [1, 1] }] }, { ...couleurs, '--chart-neutral': '#C9CDDC' });

  assert.equal(options.series[0].itemStyle.borderColor, '#8A8FA8');
  assert.equal(options.series[0].itemStyle.borderWidth, 1);
  assert.equal(options.series[1].itemStyle.borderWidth, 0);
});

// US-041 : infobulle lisible et totaux de fin de barre non coupés (écarts de la démonstration du sprint 5).
test('barres : l\'infobulle sépare chaque libellé de sa valeur et ignore la série d\'annotations sans nom', () => {
  const options = construireOptions(barres, couleurs);
  const html = options.tooltip.formatter([
    { axisValueLabel: 'S1 · 4 janv.', seriesName: 'Ferme', value: 10 },
    { axisValueLabel: 'S1 · 4 janv.', seriesName: 'Sans mission', value: 2 },
    { axisValueLabel: 'S1 · 4 janv.', seriesName: '', value: 0 },
  ]);

  assert.match(html, /Ferme : 10 personnes/);
  assert.match(html, /Sans mission : 2 personnes/);
  assert.doesNotMatch(html, /(^|>)\s*:?\s*0 personnes/);
  assert.equal((html.match(/personnes/g) || []).length, 2);
  assert.match(html, /S1 · 4 janv\./);
});

test('barres : l\'infobulle échappe les libellés du serveur et n\'utilise aucun style en ligne', () => {
  const options = construireOptions(barres, couleurs);
  const html = options.tooltip.formatter([{ axisValueLabel: 'S1', seriesName: '<b>x</b>', value: 1 }]);

  assert.doesNotMatch(html, /<b>/);
  assert.doesNotMatch(html, /style=/);
  assert.equal(options.tooltip.className, 'graphique-infobulle');
});

test('barres : la marge droite suit la plus longue annotation pour que le total ne soit pas coupé', () => {
  const courte = construireOptions({ ...barres, annotations: ['7 %'] }, couleurs).grid.right;
  const longue = construireOptions(barres, couleurs).grid.right;

  assert.ok(longue > courte);
  assert.ok(longue >= '12,5 % · à surveiller'.length * 7);
});

// US-063 : à 375 px, « reste à faire non saisi » mange la barre et se superpose aux profils voisins ; le graphique écrit alors la version courte du serveur.
test('barres : sur un écran étroit, l\'annotation courte remplace la longue et la marge droite rétrécit', () => {
  const donneesConfrontation = { ...barres, annotations: ['reste à faire non saisi', '−12 j · non couvert'], annotationsCourtes: ['non saisi', '−12 j'] };
  const large = construireOptions({ ...donneesConfrontation, largeur: 900 }, couleurs);
  const etroit = construireOptions({ ...donneesConfrontation, largeur: 320 }, couleurs);

  assert.equal(large.series[2].label.formatter({ dataIndex: 0 }), 'reste à faire non saisi');
  assert.equal(etroit.series[2].label.formatter({ dataIndex: 0 }), 'non saisi');
  assert.equal(etroit.series[2].label.formatter({ dataIndex: 1 }), '−12 j');
  assert.ok(etroit.grid.right < large.grid.right);
});

test('barres : sans annotation courte, un écran étroit garde l\'annotation du serveur', () => {
  const options = construireOptions({ ...barres, largeur: 320 }, couleurs);

  assert.equal(options.series[2].label.formatter({ dataIndex: 1 }), '12,5 % · à surveiller');
});

test('barres : sans annotation, la marge droite reste minimale', () => {
  const { annotations, ...sansAnnotation } = barres;

  assert.equal(construireOptions(sansAnnotation, couleurs).grid.right, 8);
});

// Écarts maquette du sprint 7 (US-046) : colonnes verticales empilées par semaine, trait de capacité, écart au-dessus du trait.
const colonnes = {
  type: 'colonnes',
  titre: 'Charge et capacité par semaine',
  unite: 'personnes',
  categories: ['S4 · 25/01', 'S5 · 01/02'],
  annotations: ['−2', '−3'],
  capacite: [25, 24],
  series: [
    { nom: 'Ferme', jeton: '--chart-1', valeurs: [20, 18] },
    { nom: 'Provisoire', jeton: '--chart-3', hachure: true, valeurs: [3, 2.5] },
  ],
};
const couleursColonnes = { ...couleurs, '--chart-3': '#0F9D8A' };

test('colonnes : les semaines vont de gauche à droite, les personnes vers le haut', () => {
  const options = construireOptions(colonnes, couleursColonnes);

  assert.equal(options.xAxis.type, 'category');
  assert.deepEqual(options.xAxis.data, colonnes.categories);
  assert.equal(options.yAxis.type, 'value');
});

test('colonnes : fond transparent, jamais une surface blanche posée sur la carte (lisible en clair et en sombre)', () => {
  const options = construireOptions(colonnes, couleursColonnes);

  assert.equal(options.backgroundColor, 'transparent');
  assert.equal(options.tooltip.backgroundColor, '#FFFFFF');
});

test('colonnes : ferme plein, provisoire hachuré avec contour en pointillé', () => {
  const [ferme, provisoire] = construireOptions(colonnes, couleursColonnes).series;

  assert.equal(ferme.type, 'bar');
  assert.equal(ferme.stack, 'charge');
  assert.equal(ferme.itemStyle.color, '#2F6FDB');
  assert.equal(ferme.itemStyle.decal, undefined);
  assert.equal(provisoire.itemStyle.borderType, 'dashed');
  assert.equal(provisoire.itemStyle.borderColor, '#0F9D8A');
  assert.ok(provisoire.itemStyle.decal, 'une hachure : le statut ne tient pas à la seule couleur');
});

test('colonnes : le trait de capacité porte l\'écart écrit au-dessus de chaque colonne', () => {
  const options = construireOptions(colonnes, couleursColonnes);
  const capacite = options.series[2];

  assert.equal(capacite.name, 'Capacité');
  assert.deepEqual(capacite.data, [25, 24]);
  assert.equal(capacite.symbol, 'rect');
  assert.equal(capacite.lineStyle.width, 0);
  assert.equal(capacite.label.position, 'top');
  assert.equal(capacite.label.formatter({ dataIndex: 1 }), '−3');
  assert.deepEqual(options.legend.data, ['Ferme', 'Provisoire', 'Capacité']);
});

test('colonnes : les valeurs s\'écrivent à la française, la virgule décimale (2,5 et non 2.5)', () => {
  const options = construireOptions(colonnes, couleursColonnes);

  assert.equal(options.series[1].label.formatter({ value: 2.5 }), '2,5');
  assert.equal(options.series[0].label.formatter({ value: 0 }), '');
  assert.match(options.tooltip.formatter([{ axisValueLabel: 'S5', seriesName: 'Provisoire', value: 2.5 }]), /Provisoire : 2,5 personnes/);
});

test('barres : les valeurs décimales s\'écrivent aussi avec la virgule', () => {
  const options = construireOptions({ ...barres, series: [{ nom: 'Ferme', jeton: '--chart-1', valeurs: [1.5, 0] }] }, couleurs);

  assert.equal(options.series[0].label.formatter({ value: 1.5 }), '1,5');
});

// Racine partagée (écran Finance à venir) : colonnes sans trait de capacité, surface de la carte pour tous les types.
test('colonnes : sans capacité, ni trait ni entrée de légende (ex. facturé / à facturer)', () => {
  const { capacite, annotations, ...sansCapacite } = colonnes;
  const options = construireOptions(sansCapacite, couleursColonnes);

  assert.equal(options.series.length, 2);
  assert.deepEqual(options.legend.data, ['Ferme', 'Provisoire']);
});

test('surface « carte » : fond transparent pour les lignes et les barres, la carte porte la surface', () => {
  assert.equal(construireOptions({ ...donnees, transparent: true }, couleurs).backgroundColor, 'transparent');
  assert.equal(construireOptions({ ...barres, transparent: true }, couleurs).backgroundColor, 'transparent');
  assert.equal(construireOptions(donnees, couleurs).backgroundColor, '#FFFFFF');
});

// Écarts maquette du sprint 7 (US-048) : bande de cible derrière les colonnes, ▲ au-dessus des mois sous la cible, sans trait de capacité.
const colonnesCible = {
  type: 'colonnes',
  titre: 'CA produit par mois',
  unite: 'k€',
  categories: ['janv. 26', 'févr. 26'],
  annotations: ['▲', ''],
  bande: { nom: 'Cible de 240 à 320 k€', jeton: '--chart-3', min: 240, max: 320 },
  series: [{ nom: 'CA produit', jeton: '--chart-1', valeurs: [200, 260] }],
};

test('colonnes : la bande de cible est une zone entre le minimum et le maximum, nommée dans la légende', () => {
  const options = construireOptions(colonnesCible, couleursColonnes);
  const bande = options.series.find((serie) => serie.name === 'Cible de 240 à 320 k€');

  assert.ok(bande, 'une série porte la bande');
  assert.deepEqual(bande.markArea.data[0].map((borne) => borne.yAxis), [240, 320]);
  assert.ok(options.legend.data.includes('Cible de 240 à 320 k€'));
  assert.equal(bande.markArea.itemStyle.color, '#0F9D8A');
});

test('colonnes : sans capacité, les annotations s\'écrivent au-dessus des colonnes (▲ sous la cible)', () => {
  const options = construireOptions(colonnesCible, couleursColonnes);
  const reperes = options.series.find((serie) => serie.name === 'Repères');

  assert.deepEqual(reperes.data, [200, 260]);
  assert.equal(reperes.label.formatter({ dataIndex: 0 }), '▲');
  assert.equal(reperes.label.formatter({ dataIndex: 1 }), '');
  assert.ok(!options.legend.data.includes('Repères'), 'repères jamais dans la légende');
});

test('colonnes : sans bande ni annotation, aucune série en plus', () => {
  const options = construireOptions({ ...colonnesCible, bande: undefined, annotations: [] }, couleursColonnes);

  assert.equal(options.series.length, 1);
});

test('colonnes : decimalesEtiquettes arrondit le chiffre écrit dans la colonne, sans toucher aux données', () => {
  const options = construireOptions({ ...colonnesCible, decimalesEtiquettes: 0, series: [{ nom: 'CA produit', jeton: '--chart-1', valeurs: [200.4, 260.6] }] }, couleursColonnes);
  const [ca] = options.series;

  assert.equal(ca.label.formatter({ value: 260.6 }), '261');
  assert.deepEqual(ca.data, [200.4, 260.6]);
});

test('colonnes : l\'axe vertical monte au moins jusqu\'au maximum de la bande de cible', () => {
  const { yAxis } = construireOptions(colonnesCible, couleursColonnes);

  assert.ok(yAxis.max({ max: 130 }) >= 320);
  assert.equal(yAxis.max({ max: 400 }), 400);
});

// Audit UX S7 n° 2 : « 320 » et « 300 » se superposaient sur l'axe du CA (bande de cible 240–320) ; le maximum tombe sur un palier rond.
test('colonnes : le maximum de l\'axe est arrondi au demi-palier supérieur, pour ne pas écrire 320 contre 300', () => {
  const { yAxis } = construireOptions(colonnesCible, couleursColonnes);

  assert.equal(yAxis.max({ max: 130 }), 350);
  assert.equal(yAxis.max({ max: 360 }), 400);
});

test('colonnes : sous 600 px, une annotation sur deux seulement (le tableau de données donne les autres)', () => {
  const etroit = construireOptions({ ...colonnes, categories: ['a', 'b', 'c', 'd'], annotations: ['−3', '−4', '−12', '−12'], capacite: [1, 1, 1, 1], largeur: 375 }, couleursColonnes).series[2].label;
  const large = construireOptions({ ...colonnes, categories: ['a', 'b', 'c', 'd'], annotations: ['−3', '−4', '−12', '−12'], capacite: [1, 1, 1, 1], largeur: 1470 }, couleursColonnes).series[2].label;

  assert.deepEqual([0, 1, 2, 3].map((dataIndex) => etroit.formatter({ dataIndex })), ['−3', '', '−12', '']);
  assert.deepEqual([0, 1, 2, 3].map((dataIndex) => large.formatter({ dataIndex })), ['−3', '−4', '−12', '−12']);
});

test('colonnes : une colonne trop étroite pour son chiffre ne l\'écrit pas (jamais rogné ni recouvert par le ▲)', () => {
  const mois = Array.from({ length: 12 }, (_, rang) => `m${rang}`);
  const donneesFinance = { ...colonnesCible, categories: mois, annotations: mois.map(() => '▲'), series: [{ nom: 'CA', jeton: '--chart-1', valeurs: mois.map(() => 121) }] };

  assert.equal(construireOptions({ ...donneesFinance, largeur: 375 }, couleursColonnes).series[0].label.formatter({ value: 121 }), '');
  assert.equal(construireOptions({ ...donneesFinance, largeur: 1470 }, couleursColonnes).series[0].label.formatter({ value: 121 }), '121');
  assert.equal(construireOptions(donneesFinance, couleursColonnes).series[0].label.formatter({ value: 121 }), '121', 'largeur inconnue : le chiffre est écrit');
});

test('colonnes : le ▲ est décalé au-dessus du chiffre de la colonne', () => {
  const reperes = construireOptions(colonnesCible, couleursColonnes).series.find((serie) => serie.name === 'Repères');

  assert.ok(reperes.label.offset[1] < 0);
});

test('colonnes : douze mois sur 375 px, l\'axe masque les libellés qui se chevauchent au lieu de les écraser', () => {
  const mois = Array.from({ length: 12 }, (_, rang) => `m${rang}`);
  const options = construireOptions({ ...colonnesCible, categories: mois, annotations: [], bande: undefined, series: [{ nom: 'CA', jeton: '--chart-1', valeurs: mois.map(() => 1) }] }, couleursColonnes);

  assert.equal(options.xAxis.axisLabel.interval, 'auto');
  assert.equal(construireOptions(colonnes, couleursColonnes).xAxis.axisLabel.interval, 0, 'quelques semaines : toutes les étiquettes');
});

// US-057 : dérive par projet en barres horizontales avec le seuil, et nuage « marge selon la dérive ».
const couleursDerive = { ...couleurs, '--chart-critical': '#C5362C', '--chart-warning': '#C98500', '--chart-good': '#2E8B5B' };
const derive = {
  type: 'derive',
  titre: 'Dérive par projet',
  unite: '%',
  categories: ['Portail adhérents', 'Refonte intranet', 'Back-office'],
  details: ['Portail adhérents : +12,5 %, 360 jours pour 320 vendus', 'Refonte intranet : +5,6 %, 190 jours pour 180 vendus', 'Back-office : +1,3 %, 152 jours pour 150 vendus'],
  seuils: { orange: 5, rouge: 10 },
  series: [{ nom: 'Dérive', jeton: '--chart-1', valeurs: [12.5, 5.6, 1.3] }],
  jetons: ['--chart-critical', '--chart-warning', '--chart-good'],
};

test('dérive : une ligne par projet, de haut en bas, une barre par valeur', () => {
  const options = construireOptions(derive, couleursDerive);

  assert.equal(options.yAxis.type, 'category');
  assert.equal(options.yAxis.inverse, true);
  assert.deepEqual(options.yAxis.data, derive.categories);
  assert.equal(options.series[0].type, 'bar');
  assert.deepEqual(options.series[0].data.map((d) => d.value), [12.5, 5.6, 1.3]);
});

test('dérive : la couleur suit les seuils orange et rouge, et la valeur est écrite au bout de la barre', () => {
  const options = construireOptions(derive, couleursDerive);

  assert.deepEqual(options.series[0].data.map((d) => d.itemStyle.color), ['#C5362C', '#C98500', '#2E8B5B']);
  assert.equal(options.series[0].label.formatter({ value: 12.5 }), '+12,5 %');
  assert.equal(options.series[0].label.formatter({ value: -0.8 }), '−0,8 %');
  assert.equal(options.series[0].label.formatter({ value: 0 }), '0,0 %');
});

test('dérive : le seuil rouge est un trait en pointillés nommé, l\'infobulle dit le libellé complet du projet', () => {
  const options = construireOptions(derive, couleursDerive);
  const ligne = options.series[0].markLine;

  assert.equal(ligne.data[0].xAxis, 10);
  assert.equal(ligne.lineStyle.type, 'dashed');
  assert.match(ligne.data[0].label.formatter(), /Seuil 10 %/);
  assert.equal(options.tooltip.formatter({ dataIndex: 1 }), 'Refonte intranet : +5,6 %, 190 jours pour 180 vendus');
});

// Nuage : un point par projet, dérive en abscisse et marge en ordonnée.
const nuage = {
  type: 'nuage',
  titre: 'Marge à terminaison selon la dérive',
  unite: '%',
  points: [
    { nom: 'Portail adhérents', derive: 12.5, marge: 27.9, critique: true },
    { nom: 'Espace client', derive: 0.9, marge: 33.3, critique: false },
  ],
  seuils: { orange: 5, rouge: 10 },
  margeVendue: 33.9,
  series: [],
  categories: [],
  jetons: ['--chart-critical', '--chart-1'],
};

test('nuage : un point par projet placé par dérive puis marge, les projets critiques se distinguent par la forme', () => {
  const options = construireOptions(nuage, { ...couleursDerive });

  assert.equal(options.xAxis.type, 'value');
  assert.equal(options.yAxis.type, 'value');
  assert.deepEqual(options.series[0].data.map((d) => d.value), [[12.5, 27.9], [0.9, 33.3]]);
  assert.deepEqual(options.series[0].data.map((d) => d.name), ['Portail adhérents', 'Espace client']);
  assert.notEqual(options.series[0].data[0].symbol, options.series[0].data[1].symbol);
});

test('nuage : le seuil de dérive et la marge vendue sont des repères, l\'infobulle nomme le projet avec ses deux valeurs', () => {
  const options = construireOptions(nuage, { ...couleursDerive });
  const reperes = options.series[0].markLine.data;

  assert.deepEqual(reperes.map((r) => r.xAxis ?? r.yAxis), [10, 33.9]);
  assert.equal(options.tooltip.formatter({ name: 'Portail adhérents', value: [12.5, 27.9] }), 'Portail adhérents : dérive +12,5 %, marge 27,9 %');
  assert.match(options.aria.label.description, /Marge à terminaison selon la dérive/);
});

test('nuage : les libellés des projets critiques s\'écartent au lieu de se superposer et restent dans la zone du graphique', () => {
  const options = construireOptions(nuage, { ...couleursDerive });
  const serie = options.series[0];

  assert.equal(serie.label.position, 'left');
  assert.deepEqual(options.xAxis.boundaryGap, [0, '8%']);
});

test('nuage et dérive : le repère du seuil s\'écrit dans la marge du haut, jamais sur la graduation', () => {
  const nuageOptions = construireOptions(nuage, { ...couleursDerive });
  const repere = nuageOptions.series[0].markLine.data.find((r) => r.xAxis !== undefined);
  const marge = nuageOptions.series[0].markLine.data.find((r) => r.yAxis !== undefined);

  assert.equal(repere.label.position, 'insideEndTop');
  assert.equal(marge.label.position, 'insideStartTop');
});

test('nuage : trois projets critiques voisins ont des libellés espacés de 16 px, un seul reste à sa hauteur', () => {
  const points = [
    { nom: 'A', derive: 11, marge: 22, critique: true },
    { nom: 'B', derive: 11, marge: 20, critique: true },
    { nom: 'C', derive: 12, marge: 19, critique: true },
    { nom: 'D', derive: 2, marge: 40, critique: false },
  ];
  const options = construireOptions({ ...nuage, points }, { ...couleursDerive });

  assert.deepEqual(options.series[0].data.map((d) => d.label.offset[1]), [-16, 0, 16, 0]);
  assert.equal(construireOptions({ ...nuage, points: [points[0]] }, { ...couleursDerive }).series[0].data[0].label.offset[1], 0);
});

// US-063 : barres empilées par profil avec un segment hachuré (non couvert) et un repère vertical (reste à faire) ; l'absence de repère reste un trou.
const confrontation = {
  type: 'barres',
  titre: 'Staffing prévu et reste à faire par profil',
  unite: 'j',
  categories: ['Dév. back', 'QA'],
  annotations: ['−12 j · non couvert', 'reste à faire non saisi'],
  reperes: [62, null],
  nomRepere: 'Reste à faire',
  series: [
    { nom: 'Ferme', jeton: '--chart-1', valeurs: [40, 14] },
    { nom: 'Provisoire', jeton: '--chart-3', valeurs: [10, 8] },
    { nom: 'Non couvert', jeton: '--chart-critical', hachure: true, valeurs: [12, 0] },
  ],
};

test('barres avec repères : une série de repères placés au reste à faire, aucun repère sans reste à faire saisi', () => {
  const options = construireOptions(confrontation, couleurs);
  const reperes = options.series.find((s) => s.name === 'Reste à faire');

  assert.equal(reperes.type, 'scatter');
  assert.deepEqual(reperes.data, [[62, 0]]);
  assert.ok(options.legend.data.includes('Reste à faire'));
});

test('barres : une série hachurée porte un motif et un contour pointillé, jamais la couleur seule', () => {
  const options = construireOptions(confrontation, couleurs);
  const manque = options.series.find((s) => s.name === 'Non couvert');

  assert.equal(manque.itemStyle.borderType, 'dashed');
  assert.ok(manque.itemStyle.decal);
});

test('barres sans repères : aucune série de repères ajoutée', () => {
  const options = construireOptions(barres, couleurs);

  assert.equal(options.series.find((s) => s.type === 'scatter'), undefined);
});

test('barres : l\'infobulle lit la valeur d\'un repère comme celle d\'une barre', () => {
  const options = construireOptions(confrontation, couleurs);
  const html = options.tooltip.formatter([{ seriesName: 'Reste à faire', value: [62, 0], axisValueLabel: 'Dév. back' }]);

  assert.ok(html.includes('Reste à faire : 62 j'));
});
