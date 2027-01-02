// US-064 : navigation aux flèches de la barre d'onglets et garde sur sa feuille de style (défilement à 375 px, cibles de 44 px).
// Lancement : node --test tests/Js
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { indexVise } from '../../assets/controllers/onglets_logique.js';

const cas = [
  ['flèche droite', 'ArrowRight', 0, 5, 1],
  ['flèche droite au dernier revient au premier', 'ArrowRight', 4, 5, 0],
  ['flèche gauche', 'ArrowLeft', 2, 5, 1],
  ['flèche gauche au premier va au dernier', 'ArrowLeft', 0, 5, 4],
  ['début', 'Home', 3, 5, 0],
  ['fin', 'End', 1, 5, 4],
  ['autre touche', 'a', 1, 5, null],
  ['quatre onglets', 'ArrowRight', 3, 4, 0],
];

for (const [nom, touche, courant, total, attendu] of cas) {
  test(nom, () => assert.equal(indexVise(touche, courant, total), attendu));
}

const css = readFileSync(new URL('../../assets/styles/onglets.css', import.meta.url), 'utf8');

test('la barre défile horizontalement dans sa zone', () => {
  assert.match(css, /\.onglets\s*\{[^}]*overflow-x:\s*auto/);
});

test('chaque onglet fait au moins 44 px de haut', () => {
  assert.match(css, /\.onglets__lien\s*\{[^}]*min-height:\s*var\(--target-min\)/);
});

test('aucune couleur en dur', () => {
  assert.doesNotMatch(css, /#[0-9a-fA-F]{3,8}\b|rgb\(/);
});
