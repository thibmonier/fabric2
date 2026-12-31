// US-040 : la fiche et ses sous-écrans ne défilent pas horizontalement à 375 px (relevé de la vérification mobile du sprint 6).
// Garde sur la feuille de style ; le rendu réel est mesuré par Tools/verifier-mobile.sh.
// Lancement : node --test tests/Js
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const lire = (fichier) => readFileSync(new URL(`../../assets/styles/${fichier}`, import.meta.url), 'utf8');

function regle(css, selecteur) {
  const debut = css.indexOf(`${selecteur} {`);
  assert.ok(debut >= 0, `${selecteur} existe`);

  return css.slice(debut, css.indexOf('}', debut));
}

test('la zone de tableau contient le texte masqué (sr-only) de ses cellules, qui sinon élargit la page', () => {
  const zone = regle(lire('tableau.css'), '.table-donnees__zone');

  assert.match(zone, /overflow-x:\s*auto/);
  assert.match(zone, /position:\s*relative/);
});

test('le champ de recherche du fil de notes fait au moins 44 px de haut', () => {
  assert.match(regle(lire('fil-notes.css'), '.fil-notes__recherche input'), /min-height:\s*var\(--target-min\)/);
});

test('le lien de retour de la fiche fait au moins 44 px de haut (audit UX, sprint 6)', () => {
  assert.match(regle(lire('fiche-projet.css'), '.fiche__retour a'), /min-height:\s*var\(--target-min\)/);
});
