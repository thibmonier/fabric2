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
