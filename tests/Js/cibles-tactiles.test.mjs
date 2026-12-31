// Vérification mobile du sprint 6 : les liens de tableaux et de listes, les en-têtes de tri, le fil d'Ariane et le
// sélecteur de lot atteignent 44 px (--target-min) sur petit écran ; le panneau « Relier une clé » ne déborde pas.
// Garde sur les feuilles de style ; le rendu réel est mesuré par Tools/verifier-mobile.sh.
// Lancement : node --test tests/Js
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const lire = (fichier) => readFileSync(new URL(`../../assets/styles/${fichier}`, import.meta.url), 'utf8');

/** Corps de la première règle de l'@media (max-width: 760px) qui cite `selecteur`. */
function enPetitEcran(css, selecteur) {
  const bloc = css.match(/@media \(max-width: 760px\) \{([\s\S]*?)\n\}/g)?.find((b) => b.includes(selecteur));
  assert.ok(bloc, `${selecteur} est traité sous @media (max-width: 760px)`);
  const debut = bloc.indexOf(selecteur);

  return bloc.slice(debut, bloc.indexOf('}', debut));
}


for (const [fichier, selecteur] of [
  ['tableau.css', ".table-donnees tbody th[scope='row'] a"],
  ['tableau.css', '.table-donnees__tri'],
  ['alertes.css', '.fil-ariane a'],
  ['alertes.css', '.alerte-ligne__projet a'],
]) {
  test(`${selecteur} fait au moins 44 px de haut sur petit écran`, () => {
    assert.match(enPetitEcran(lire(fichier), selecteur), /min-height:\s*var\(--target-min\)/);
  });
}

test('les champs du formulaire en ligne ne dépassent pas leur panneau', () => {
  const css = lire('formulaire.css');
  const debut = css.indexOf('.formulaire--ligne .champ select');
  assert.ok(debut >= 0, 'les contrôles du formulaire en ligne sont bornés');
  assert.match(css.slice(debut, css.indexOf('}', debut)), /max-width:\s*100%/);
});
