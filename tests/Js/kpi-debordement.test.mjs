// US-041 : la carte KPI ne laisse rien dépasser son bord (badge de variation d'un libellé long, à 1 470 px comme à 375 px).
// Garde sur la feuille de style ; le rendu réel est vérifié dans le navigateur (aperçu de la story).
// Lancement : node --test tests/Js
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const css = readFileSync(new URL('../../assets/styles/kpi.css', import.meta.url), 'utf8');

function regle(selecteur) {
  const debut = css.indexOf(`${selecteur} {`);
  assert.ok(debut >= 0, `${selecteur} existe`);

  return css.slice(debut, css.indexOf('}', debut));
}

test('la ligne valeur et badge passe à la ligne au lieu de dépasser la carte', () => {
  assert.match(regle('.kpi__ligne'), /flex-wrap:\s*wrap/);
});

test('le badge d\'une carte peut revenir à la ligne et ne dépasse pas la largeur de la carte', () => {
  const badge = regle('.kpi .badge');

  assert.match(badge, /white-space:\s*normal/);
  assert.match(badge, /max-width:\s*100%/);
});

test('la valeur longue se coupe plutôt que de sortir de la carte', () => {
  assert.match(regle('.kpi__valeur'), /max-width:\s*100%/);
  assert.match(regle('.kpi__valeur'), /overflow-wrap:\s*anywhere/);
});
