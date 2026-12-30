// Revue de fidélité US-024 : « .puce » désignait deux composants (puce neutre de compte.css, pastille de choix de fil-notes.css),
// et la pastille de choix, chargée après, étirait la puce « Lecture seule » et le statut « Reçu » de l'écran Imports.
// La puce neutre a donc son propre nom. Lancement : node --test tests/Js
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const lire = (chemin) => readFileSync(new URL(`../../${chemin}`, import.meta.url), 'utf8');

test('la puce neutre porte un nom que la pastille de choix du fil de notes ne redéfinit pas', () => {
  assert.match(lire('assets/styles/compte.css'), /\.puce-neutre \{/);
  assert.doesNotMatch(lire('assets/styles/compte.css'), /^\.puce \{/m);
});

for (const gabarit of ['templates/imports/index.html.twig', 'templates/components/BadgeImport.html.twig', 'templates/acces/mon_compte.html.twig']) {
  test(`${gabarit} utilise la puce neutre`, () => {
    assert.match(lire(gabarit), /class="puce-neutre"/);
    assert.doesNotMatch(lire(gabarit), /class="puce"/);
  });
}

test('la puce neutre peut revenir à la ligne : « Reçu, en attente de traitement » ne dépasse pas à 375 px', () => {
  const css = lire('assets/styles/compte.css');
  const regle = css.slice(css.indexOf('.puce-neutre {'), css.indexOf('}', css.indexOf('.puce-neutre {')));

  assert.match(regle, /white-space:\s*normal/);
  assert.match(regle, /max-width:\s*100%/);
});
