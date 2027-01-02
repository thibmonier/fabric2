// Logique pure de la comparaison écran / maquette (TASK-310), sans navigateur : testée par
// Tools/tests/comparaison-maquette.test.mjs, utilisée par Tools/verifier-mobile.mjs (option --maquette).

export const normaliser = (t) => String(t).replace(/\s+/g, ' ').trim().toLowerCase().replace(/\s*:$/, '');

export const nomMaquette = (maquette, theme) => `${maquette}${theme === 'sombre' ? '-sombre' : ''}.html`;

// --ecran=<profil>:<chemin>=<maquette> ; le chemin peut être « @projet/staffing » (voir verifier-mobile.mjs).
export function analyserEcran(valeur) {
  const m = /^([^:=]+):([^=]+)=(.+)$/.exec(valeur);
  if (!m) throw new Error(`--ecran attend profil:chemin=maquette, reçu « ${valeur} »`);
  if (!/^[a-z0-9-]+$/.test(m[3])) throw new Error(`nom de maquette invalide « ${m[3]} » (sans extension ni dossier)`);
  return { profil: m[1], ecran: m[2], maquette: m[3] };
}

// Différence de multiensembles : « Jours » deux fois dans la maquette et une fois dans l'application est signalé.
function difference(a, b) {
  const restant = new Map();
  for (const x of b.map(normaliser)) restant.set(x, (restant.get(x) ?? 0) + 1);
  const seul = [];
  for (const x of a.map(normaliser)) {
    if ((restant.get(x) ?? 0) > 0) restant.set(x, restant.get(x) - 1);
    else seul.push(x);
  }
  return seul;
}

const comparerListes = (maquette, app) => ({ maquetteSeule: difference(maquette, app), appSeule: difference(app, maquette) });

export function comparerStructure(maquette, app) {
  return {
    titres: comparerListes(maquette.titres, app.titres),
    colonnes: comparerListes(maquette.colonnes, app.colonnes),
    tuiles: { maquette: maquette.tuiles, app: app.tuiles, ecart: app.tuiles - maquette.tuiles },
  };
}

export function aDesDifferences(d) {
  return ['titres', 'colonnes'].some((k) => d[k].maquetteSeule.length || d[k].appSeule.length) || d.tuiles.ecart !== 0;
}

function lignesDifferences(d) {
  const lignes = [];
  for (const [cle, nom] of [['titres', 'Titres'], ['colonnes', 'Colonnes']]) {
    if (d[cle].maquetteSeule.length) lignes.push(`- ${nom} dans la maquette seulement : ${d[cle].maquetteSeule.join(' ; ')}`);
    if (d[cle].appSeule.length) lignes.push(`- ${nom} dans l'application seulement : ${d[cle].appSeule.join(' ; ')}`);
  }
  if (d.tuiles.ecart !== 0) lignes.push(`- Tuiles : maquette ${d.tuiles.maquette}, application ${d.tuiles.app} (écart ${d.tuiles.ecart})`);
  return lignes;
}

// Dossier du rapport : un sous-dossier par lane, lu par Tools/fusionner-lane.sh (TASK-378).
export function dossierComparaison(dossier, lane) {
  if (lane === undefined) return `${dossier}/comparaison`;
  if (!/^[A-Za-z0-9][A-Za-z0-9._-]*$/.test(lane) || lane.includes('..')) throw new Error(`nom de lane invalide « ${lane} »`);
  return `${dossier}/comparaison/${lane}`;
}

export function analyserLane(options) {
  const valeur = (nom) => options.find((o) => o.startsWith(`--${nom}=`))?.slice(nom.length + 3);
  return { lane: valeur('lane'), tete: valeur('tete') };
}

export function rapportMarkdown(entrees, tete) {
  const comparees = entrees.filter((e) => e.diff);
  const avec = comparees.filter((e) => aDesDifferences(e.diff)).length;
  const non = entrees.length - comparees.length;
  const sections = entrees.map((e) => {
    const titre = `## ${e.profil} · ${e.ecran} · ${e.maquette} (${e.theme})`;
    if (!e.diff) return `${titre}\n\nNon comparé : ${e.erreur}\n`;
    const corps = aDesDifferences(e.diff) ? lignesDifferences(e.diff).join('\n') : 'Aucune différence de structure.';
    return `${titre}\n\n${corps}\n\n![${e.image}](${e.image})\n`;
  });
  const bilan = `${entrees.length} comparaison(s), ${comparees.length - avec} sans différence, ${avec} avec différences, ${non} non comparée(s)`;
  const teteLane = tete ? `Tête de la lane : ${tete}\n\n` : '';
  return `# Comparaison écran / maquette\n\n${teteLane}Côte à côte : maquette à gauche, application à droite. Différences de structure (titres, colonnes, tuiles) : informatives, à consigner dans « Écarts admis avec la maquette » si elles sont voulues.\n\n${bilan}\n\n${sections.join('\n')}`;
}
