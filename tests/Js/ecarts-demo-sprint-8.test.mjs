// US-066 (TASK-498) : « Marge finale » tient sur une ligne (ou deux voulues), « Par lot » reste avec ses voisins, à 1 470 px comme à 375 px.
// Lancement : node --test tests/Js
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const lire = (chemin) => readFileSync(new URL(`../../${chemin}`, import.meta.url), 'utf8');
const regle = (css, selecteur) => {
  const debut = css.indexOf(`${selecteur} {`);
  assert.notEqual(debut, -1, `règle ${selecteur} absente`);
  return css.slice(debut, css.indexOf('}', debut));
};

test('la cellule « Marge finale » du dashboard Projets porte la classe qui interdit le retour à la ligne parasite', () => {
  const gabarit = lire('templates/dashboard/_projets_tableau.html.twig');
  const cellule = gabarit.slice(gabarit.indexOf('data-label="Marge finale"'), gabarit.indexOf('</td>', gabarit.indexOf('data-label="Marge finale"')));

  assert.match(cellule, /class="marge"/);
  assert.match(regle(lire('assets/styles/liste-projets.css'), '.marge'), /white-space:\s*nowrap/);
});

test('les trois choix de découpage du temps sont sur une seule rangée, à toute largeur', () => {
  const css = lire('assets/styles/temps.css');
  const puces = regle(css, '.temps__decoupage .demande__puces');

  assert.match(puces, /display:\s*grid/);
  assert.match(puces, /grid-template-columns:\s*repeat\(3,\s*minmax\(0,\s*1fr\)\)/);
  assert.match(regle(css, '.temps__decoupage'), /flex:\s*1 1 auto/);
});
