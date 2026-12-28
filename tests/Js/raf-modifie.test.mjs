// Les mêmes cas que tests/Unit/Projet/Presentation/ValeurSaisieTest.php : la règle JS suit la règle PHP.
// Lancement : node --test tests/Js
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { differe } from '../../assets/controllers/raf_modifie_logique.js';

const cas = [
  ['identique', '84', '84', false],
  ['virgule et point', '42,5', '42.5', false],
  ['zéros de fin', '84', '84.00', false],
  ['valeur modifiée', '85', '84', true],
  ['champ vidé', '', '84', false],
  ['lot sans saisie et champ vide', '', undefined, false],
  ['lot sans saisie et zéro', '0', undefined, true],
  ['texte non numérique', 'beaucoup', '84', true],
  ['espaces autour', ' 84 ', '84', false],
  ['nombre déjà converti par Stimulus', '84', 84, false],
];

for (const [nom, saisie, enregistree, attendu] of cas) {
  test(nom, () => assert.equal(differe(saisie, enregistree), attendu));
}
