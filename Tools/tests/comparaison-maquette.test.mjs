// Tests de Tools/comparaison-maquette.mjs (TASK-310) : node Tools/tests/comparaison-maquette.test.mjs
import assert from 'node:assert/strict';
import { analyserEcran, comparerStructure, aDesDifferences, rapportMarkdown, nomMaquette, dossierComparaison, analyserLane } from '../comparaison-maquette.mjs';

let echecs = 0;
const test = (nom, fn) => { try { fn(); console.log(`ok   ${nom}`); } catch (e) { echecs++; console.log(`ECHEC ${nom}\n${e.message}`); } };

test('structure identique : aucune différence, casse et espaces ignorés', () => {
  const a = { titres: ['Décisions à prendre', 'Staffing'], colonnes: ['Projet', 'Dérive'], tuiles: 4 };
  const b = { titres: [' décisions  à prendre ', 'STAFFING'], colonnes: ['projet', 'Dérive :'], tuiles: 4 };
  const d = comparerStructure(a, b);
  assert.equal(aDesDifferences(d), false);
});

test('titre, colonne et tuile en trop ou en moins sont listés', () => {
  const maquette = { titres: ['A', 'B'], colonnes: ['Projet', 'Marge'], tuiles: 8 };
  const app = { titres: ['A', 'C'], colonnes: ['Projet'], tuiles: 6 };
  const d = comparerStructure(maquette, app);
  assert.deepEqual(d.titres, { maquetteSeule: ['b'], appSeule: ['c'] });
  assert.deepEqual(d.colonnes, { maquetteSeule: ['marge'], appSeule: [] });
  assert.deepEqual(d.tuiles, { maquette: 8, app: 6, ecart: -2 });
  assert.equal(aDesDifferences(d), true);
});

test('un libellé présent deux fois dans la maquette et une fois dans l’app est signalé', () => {
  const d = comparerStructure({ titres: [], colonnes: ['Jours', 'Jours'], tuiles: 0 }, { titres: [], colonnes: ['Jours'], tuiles: 0 });
  assert.deepEqual(d.colonnes.maquetteSeule, ['jours']);
});

test('nombre de tuiles différent seul suffit à signaler une différence', () => {
  assert.equal(aDesDifferences(comparerStructure({ titres: [], colonnes: [], tuiles: 3 }, { titres: [], colonnes: [], tuiles: 4 })), true);
});

test('nomMaquette : variante sombre', () => {
  assert.equal(nomMaquette('accueil-directeur', 'clair'), 'accueil-directeur.html');
  assert.equal(nomMaquette('accueil-directeur', 'sombre'), 'accueil-directeur-sombre.html');
});

test('analyserEcran : option --ecran=profil:chemin=maquette', () => {
  assert.deepEqual(analyserEcran('Dominique:/staffing=dashboard-staffing'), { profil: 'Dominique', ecran: '/staffing', maquette: 'dashboard-staffing' });
  assert.deepEqual(analyserEcran('Camille:@projet/staffing=staffing-projet'), { profil: 'Camille', ecran: '@projet/staffing', maquette: 'staffing-projet' });
  assert.throws(() => analyserEcran('sans-separateurs'), /profil:chemin=maquette/);
  assert.throws(() => analyserEcran('Camille:/x=../etc/passwd'), /maquette/);
});

test('rapportMarkdown : une section par écran avec ses différences et ses captures', () => {
  const sans = comparerStructure({ titres: ['A'], colonnes: [], tuiles: 1 }, { titres: ['A'], colonnes: [], tuiles: 1 });
  const avec = comparerStructure({ titres: ['A', 'B'], colonnes: ['X'], tuiles: 2 }, { titres: ['A'], colonnes: [], tuiles: 1 });
  const md = rapportMarkdown([
    { profil: 'Dominique', ecran: '/accueil', maquette: 'accueil-directeur', theme: 'clair', diff: sans, image: 'a.png' },
    { profil: 'Dominique', ecran: '/accueil', maquette: 'accueil-directeur', theme: 'sombre', diff: avec, image: 'b.png' },
    { profil: 'Camille', ecran: '/x', maquette: 'm', theme: 'clair', erreur: 'HTTP 500' },
  ]);
  assert.match(md, /## Dominique · \/accueil · accueil-directeur \(clair\)/);
  assert.match(md, /Aucune différence de structure/);
  assert.match(md, /Titres dans la maquette seulement : b/);
  assert.match(md, /Colonnes dans la maquette seulement : x/);
  assert.match(md, /Tuiles : maquette 2, application 1 \(écart -1\)/);
  assert.match(md, /!\[a\.png\]\(a\.png\)/);
  assert.match(md, /Non comparé : HTTP 500/);
  assert.match(md, /3 comparaison\(s\), 1 sans différence, 1 avec différences, 1 non comparée\(s\)/);
});

process.exit(echecs ? 1 : 0);

test('rapportMarkdown : la tête de la lane est consignée pour la porte de fusion (TASK-378)', () => {
  assert.match(rapportMarkdown([], 'abc123'), /^# Comparaison écran \/ maquette\n\nTête de la lane : abc123\n/);
  assert.doesNotMatch(rapportMarkdown([]), /Tête de la lane/);
});

test('dossierComparaison : un sous-dossier par lane, sans sortir du dossier des captures', () => {
  assert.equal(dossierComparaison('/captures', undefined), '/captures/comparaison');
  assert.equal(dossierComparaison('/captures', 'lane-a'), '/captures/comparaison/lane-a');
  assert.throws(() => dossierComparaison('/captures', '../x'), /lane/);
});

test('analyserLane : --lane et --tete lus dans les options', () => {
  assert.deepEqual(analyserLane(['--maquette', '--lane=lane-a', '--tete=0123abcd']), { lane: 'lane-a', tete: '0123abcd' });
  assert.deepEqual(analyserLane(['--maquette']), { lane: undefined, tete: undefined });
});
