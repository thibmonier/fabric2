// Vérification mobile (TASK-248) : Playwright (Chromium) parcourt les écrans principaux à 375 px et 1 470 px, thèmes
// clair et sombre, capture chaque variante et échoue sur défilement horizontal, débordement de badge ou de carte,
// cible tactile < 44 px (mobile seulement). Lancé par Tools/verifier-mobile.sh dans l'image mcr.microsoft.com/playwright.
// Usage : node verifier-mobile.mjs <urlApplication> <dossierCaptures> [--forcer-defilement]
//         node verifier-mobile.mjs <urlApplication> <dossierCaptures> --maquette [--ecran=<profil>:<chemin>=<maquette>]...
// --maquette (TASK-310) : au lieu des mesures mobiles, compare chaque écran à sa maquette (design/maquettes, montée sur /maquettes)
// à 1 470 px, en clair et en sombre : captures côte à côte et rapport rapport.md dans <dossierCaptures>/comparaison/[<lane>/] (--lane=<lane> --tete=<sha>, posés par verifier-mobile.sh).
import { chromium } from 'playwright';
import { mkdirSync, writeFileSync, existsSync } from 'node:fs';
import { analyserEcran, analyserLane, comparerStructure, dossierComparaison, nomMaquette, rapportMarkdown } from './comparaison-maquette.mjs';

const [, , urlApp, dossier, ...options] = process.argv;
const modeMaquette = options.includes('--maquette');
const forcerDefilement = options.includes('--forcer-defilement'); // essai de non-régression : l'outil doit alors échouer
const TAILLES = [{ nom: '375', largeur: 375, hauteur: 812, mobile: true }, { nom: '1470', largeur: 1470, hauteur: 900, mobile: false }];
const THEMES = ['clair', 'sombre'];
const CIBLE_MIN = 44;

// Exceptions documentées (README, « Vérification mobile ») : liens dans un texte courant (WCAG 2.5.8, exception « inline »)
// et lien d'évitement masqué hors focus. Tout autre cas est un défaut.
const EXCEPTIONS_CIBLES = { lienEnLigne: true, selecteursIgnores: ['.lien-evitement', '.sr-only', '.visually-hidden'] };

// /projets/{id}/historique est un fragment de cadre Turbo (sans gabarit) : il se mesure dans l'écran du reste à faire.
const PROFILS = [
  { nom: 'Camille', ecrans: ['/accueil', '/projets', '@projet', '@projet/point-hebdomadaire', '@projet/reste-a-faire', '@projet/notes', '@projet/echeancier', '@projet/staffing', '@projet/arbitrage', '/alertes', '@alerte', '/mon-compte'] },
  { nom: 'Dominique', ecrans: ['/accueil', '/projets', '@projet', '@projet/point-hebdomadaire', '/staffing', '/finance', '/alertes', '/mon-compte'] },
  { nom: 'Administrateur démo', ecrans: ['/accueil', '/finance', '/imports', '/imports/ecarts', '@import', '/correspondances', '/alertes', '/mon-compte'] },
];

// Écrans comparés par défaut : profil, écran (même notation que PROFILS) et maquette (sans extension ; variante « -sombre »).
// Un écran nouveau se compare sans modifier cette liste : --ecran=<profil>:<chemin>=<maquette>.
const MAQUETTES = [
  { profil: 'Camille', ecran: '/accueil', maquette: 'accueil-chef-de-projet' },
  { profil: 'Camille', ecran: '/projets', maquette: 'liste-projets' },
  { profil: 'Camille', ecran: '@projet', maquette: 'fiche-projet' },
  { profil: 'Camille', ecran: '@projet/point-hebdomadaire', maquette: 'point-hebdomadaire' },
  { profil: 'Camille', ecran: '@projet/reste-a-faire', maquette: 'saisie-reste-a-faire' },
  { profil: 'Camille', ecran: '@projet/notes', maquette: 'fil-notes' },
  { profil: 'Camille', ecran: '@projet/echeancier', maquette: 'echeancier-projet' },
  { profil: 'Camille', ecran: '@projet/staffing', maquette: 'staffing-projet' },
  { profil: 'Camille', ecran: '@projet/arbitrage', maquette: 'arbitrage' },
  { profil: 'Camille', ecran: '/alertes', maquette: 'alertes' },
  { profil: 'Camille', ecran: '@alerte', maquette: 'alerte-detail' },
  { profil: 'Camille', ecran: '/mon-compte', maquette: 'mon-compte' },
  { profil: 'Dominique', ecran: '/accueil', maquette: 'accueil-directeur' },
  { profil: 'Dominique', ecran: '/staffing', maquette: 'dashboard-staffing-sprint7' },
  { profil: 'Administrateur démo', ecran: '/accueil', maquette: 'accueil-administrateur' },
  { profil: 'Administrateur démo', ecran: '/imports', maquette: 'imports' },
  { profil: 'Administrateur démo', ecran: '/correspondances', maquette: 'correspondances' },
];
const DOSSIER_MAQUETTES = '/maquettes';

const slug = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const defauts = [];
let captures = 0;
mkdirSync(dossier, { recursive: true });

// Exécuté dans la page : retourne la liste des défauts mesurés.
function mesurer({ mobile, cibleMin, exceptions, forcer }) {
  const trouves = [];
  const decrire = (el) => {
    const id = el.id ? `#${el.id}` : '';
    const cl = typeof el.className === 'string' && el.className.trim() ? `.${el.className.trim().split(/\s+/).slice(0, 2).join('.')}` : '';
    const texte = (el.textContent || el.getAttribute('aria-label') || '').trim().replace(/\s+/g, ' ').slice(0, 40);
    return `${el.tagName.toLowerCase()}${id}${cl} « ${texte} »`;
  };
  if (forcer) { const d = document.createElement('div'); d.textContent = 'x'; d.setAttribute('data-essai', ''); d.style.width = '2000px'; document.body.appendChild(d); }
  const racine = document.documentElement;
  if (racine.scrollWidth > racine.clientWidth) trouves.push({ type: 'defilement-horizontal', detail: `scrollWidth ${racine.scrollWidth} > clientWidth ${racine.clientWidth}` });

  const visible = (el) => {
    const r = el.getBoundingClientRect(); const s = getComputedStyle(el);
    return r.width > 1 && r.height > 1 && s.visibility !== 'hidden' && s.display !== 'none' && s.opacity !== '0';
  };
  const defilable = (el) => /(auto|scroll)/.test(getComputedStyle(el).overflowX);
  for (const el of document.querySelectorAll('.badge, [class*="badge--"], .panneau, .carte, [class*="kpi"]')) {
    if (!visible(el)) continue;
    const r = el.getBoundingClientRect(); const p = el.parentElement; const pr = p.getBoundingClientRect();
    if (!defilable(p) && (r.right > pr.right + 1 || r.left < pr.left - 1)) trouves.push({ type: 'debordement-conteneur', detail: `${decrire(el)} sort de ${decrire(p)} (${Math.round(r.left)}→${Math.round(r.right)} pour ${Math.round(pr.left)}→${Math.round(pr.right)})` });
    else if (!defilable(el) && el.scrollWidth > el.clientWidth + 1 && getComputedStyle(el).display !== 'inline') trouves.push({ type: 'debordement-contenu', detail: `${decrire(el)} : contenu ${el.scrollWidth} px dans ${el.clientWidth} px` });
  }
  if (mobile) {
    for (const el of document.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, summary, [role=button], [role=tab]')) {
      if (!visible(el) || el.disabled) continue;
      if (exceptions.selecteursIgnores.some((s) => el.matches(s) || el.closest(s))) continue;
      if (el.matches('input[type=radio], input[type=checkbox]') && el.closest('label') && el.closest('label').getBoundingClientRect().height >= cibleMin) continue;
      if (exceptions.lienEnLigne && el.tagName === 'A' && getComputedStyle(el).display === 'inline' && el.closest('p, li, td, dd')) continue;
      const r = el.getBoundingClientRect();
      if (r.width < cibleMin - 0.5 || r.height < cibleMin - 0.5) trouves.push({ type: 'cible-tactile', detail: `${decrire(el)} : ${Math.round(r.width)}×${Math.round(r.height)} px` });
    }
  }
  return trouves;
}

async function connecter(navigateur, profil) {
  const contexte = await navigateur.newContext({ ignoreHTTPSErrors: true, viewport: { width: 375, height: 812 } });
  const page = await contexte.newPage();
  await page.goto(`${urlApp}/connexion`, { waitUntil: 'networkidle' });
  await Promise.all([page.waitForURL((u) => !u.pathname.endsWith('/connexion')), page.locator('button', { hasText: profil }).first().click()]);
  return { contexte, page };
}

async function lienDe(page, motif) {
  const href = await page.evaluate((m) => [...document.querySelectorAll('a[href]')].map((a) => a.getAttribute('href')).find((h) => new RegExp(m).test(h)), motif);
  return href;
}

async function resoudre(page, ecran, ctx) {
  if (!ecran.startsWith('@')) return ecran;
  const [cle, suite = ''] = ecran.slice(1).split('/');
  if (!ctx[cle]) {
    const motifs = { projet: ['/projets', '^/projets/[0-9a-f-]+$'], alerte: ['/alertes', '^/alertes/[0-9a-f-]+$'], import: ['/imports', '^/imports/[0-9a-f-]+$'] };
    const [liste, motif] = motifs[cle];
    await page.goto(`${urlApp}${liste}`, { waitUntil: 'networkidle' });
    ctx[cle] = await lienDe(page, motif);
  }
  return ctx[cle] ? `${ctx[cle]}${suite ? `/${suite}` : ''}` : null;
}

async function verifierEcran(page, profil, chemin) {
  for (const t of TAILLES) {
    await page.setViewportSize({ width: t.largeur, height: t.hauteur });
    for (const theme of THEMES) {
      const reponse = await page.goto(`${urlApp}${chemin}`, { waitUntil: 'networkidle' });
      const statut = reponse ? reponse.status() : 0;
      // Le thème serveur est posé sur <html data-theme> ; on le bascule sans repasser par la base (comme Tools/axe-audit.mjs).
      await page.evaluate((v) => document.documentElement.setAttribute('data-theme', v), theme === 'sombre' ? 'dark' : 'light');
      const fichier = `${dossier}/${slug(profil)}__${slug(chemin) || 'racine'}__${t.nom}__${theme}.png`;
      // Un écran en erreur (4xx/5xx) n'est pas mesuré : ses défauts seraient ceux de la page d'erreur. 403 = accès refusé par le
      // rôle (attendu pour certains écrans), signalé sans échec ; tout autre statut est un défaut.
      const trouves = statut >= 400 ? [{ type: statut === 403 ? 'acces-refuse' : 'ecran-en-erreur', detail: `HTTP ${statut}` }] : await page.evaluate(mesurer, { mobile: t.mobile, cibleMin: CIBLE_MIN, exceptions: EXCEPTIONS_CIBLES, forcer: forcerDefilement });
      await page.screenshot({ path: fichier, fullPage: true });
      captures++;
      for (const d of trouves) defauts.push({ profil, chemin, taille: t.nom, theme, ...d, capture: fichier });
    }
  }
}

// Exécuté dans la page (application ou maquette) : titres, en-têtes de colonnes et tuiles, sans dépendre des classes.
// Tuile = plus petit élément à grand corps (≥ 22 px, hors titres et navigation) dont le texte court contient un chiffre.
function extraire() {
  const racine = document.querySelector('main') ?? document.body;
  const dehors = (el) => el.closest('nav, [aria-hidden="true"]');
  const texte = (el) => (el.textContent || '').replace(/\s+/g, ' ').trim();
  const titres = [...racine.querySelectorAll('h1, h2, h3')].filter((el) => !dehors(el)).map(texte).filter(Boolean);
  const colonnes = [...racine.querySelectorAll('th, [role="columnheader"]')].filter((el) => !dehors(el) && (el.closest('thead') || el.getAttribute('scope') === 'col' || el.getAttribute('role') === 'columnheader')).map(texte).filter(Boolean);
  const grand = (el) => parseFloat(getComputedStyle(el).fontSize) >= 22;
  const tuiles = [...racine.querySelectorAll('body *')].filter((el) => {
    if (dehors(el) || el.closest('h1, h2, h3, h4, h5, h6, svg') || !grand(el)) return false;
    const t = texte(el);
    return t.length > 0 && t.length <= 30 && /\d/.test(t) && ![...el.children].some((c) => grand(c) && /\d/.test(texte(c)));
  }).length;
  return { titres, colonnes, tuiles };
}

// Maquette à gauche, application à droite, dans une page jetable (la maquette n'est pas versionnée avec ce style).
async function coteACote(navigateur, fichier, gauche, droite) {
  const page = await navigateur.newPage({ viewport: { width: 2 * TAILLE_COMPARAISON.largeur + 8, height: 900 } });
  const img = (b) => `<img src="data:image/png;base64,${b.toString('base64')}" style="display:block;width:${TAILLE_COMPARAISON.largeur}px">`;
  await page.setContent(`<body style="margin:0;display:flex;align-items:flex-start;gap:8px;background:#888">${img(gauche)}${img(droite)}</body>`);
  await page.screenshot({ path: fichier, fullPage: true });
  await page.close();
}
const TAILLE_COMPARAISON = { largeur: 1470, hauteur: 900 };

async function comparerEcrans(navigateur) {
  const { lane, tete } = analyserLane(options);
  const dossierRapport = dossierComparaison(dossier, lane);
  mkdirSync(dossierRapport, { recursive: true });
  const personnalises = options.filter((o) => o.startsWith('--ecran=')).map((o) => analyserEcran(o.slice('--ecran='.length)));
  const liste = personnalises.length ? personnalises : MAQUETTES;
  const entrees = [];
  const sessions = new Map();
  const pageMaquette = await navigateur.newPage({ viewport: { width: TAILLE_COMPARAISON.largeur, height: TAILLE_COMPARAISON.hauteur } });
  // Pas de réseau pour la maquette (polices distantes) : rendu déterminé par ce qui est versionné.
  await pageMaquette.route((u) => u.protocol !== 'file:', (r) => r.abort());
  for (const { profil, ecran, maquette } of liste) {
    if (!sessions.has(profil)) sessions.set(profil, { ...(await connecter(navigateur, profil)), ctx: {} });
    const { page, ctx } = sessions.get(profil);
    await page.setViewportSize({ width: TAILLE_COMPARAISON.largeur, height: TAILLE_COMPARAISON.hauteur });
    const chemin = await resoudre(page, ecran, ctx);
    for (const theme of THEMES) {
      const base = { profil, ecran: chemin ?? ecran, maquette, theme };
      const source = `${DOSSIER_MAQUETTES}/${nomMaquette(maquette, theme)}`;
      if (!chemin) { entrees.push({ ...base, erreur: 'aucun lien trouvé pour cet écran (données fictives chargées ?)' }); continue; }
      if (!existsSync(source)) { entrees.push({ ...base, erreur: `maquette ${nomMaquette(maquette, theme)} absente` }); continue; }
      const reponse = await page.goto(`${urlApp}${chemin}`, { waitUntil: 'networkidle' });
      if (!reponse || reponse.status() >= 400) { entrees.push({ ...base, erreur: `HTTP ${reponse ? reponse.status() : 0}` }); continue; }
      await page.evaluate((v) => document.documentElement.setAttribute('data-theme', v), theme === 'sombre' ? 'dark' : 'light');
      await pageMaquette.goto(`file://${source}`, { waitUntil: 'load' });
      const [vueMaquette, vueApp] = [await pageMaquette.evaluate(extraire), await page.evaluate(extraire)];
      const nom = `${slug(profil)}__${slug(chemin)}__${theme}`;
      const [imgMaquette, imgApp] = [await pageMaquette.screenshot({ fullPage: true }), await page.screenshot({ fullPage: true })];
      await coteACote(navigateur, `${dossierRapport}/${nom}.png`, imgMaquette, imgApp);
      captures++;
      entrees.push({ ...base, diff: comparerStructure(vueMaquette, vueApp), image: `${nom}.png` });
    }
  }
  writeFileSync(`${dossierRapport}/rapport.md`, rapportMarkdown(entrees, tete));
  const ecarts = entrees.filter((e) => e.diff).length;
  for (const e of entrees.filter((x) => !x.diff)) console.log(`DEFAUT [non-compare] ${e.profil} ${e.ecran} (${e.theme}) : ${e.erreur}`);
  console.log(`${captures} comparaison(s) côte à côte et rapport dans ${dossierRapport}/ (${ecarts} comparée(s), ${entrees.length - ecarts} non comparée(s))`);
  return entrees.length - ecarts;
}

const navigateur = await chromium.launch();
if (modeMaquette) {
  const nonComparees = await comparerEcrans(navigateur);
  await navigateur.close();
  process.exit(nonComparees > 0 ? 1 : 0);
}
// Page de connexion sans session, puis les profils simulés.
{
  const contexte = await navigateur.newContext({ ignoreHTTPSErrors: true });
  await verifierEcran(await contexte.newPage(), '(connexion)', '/connexion');
  await contexte.close();
}
for (const profil of PROFILS) {
  const { contexte, page } = await connecter(navigateur, profil.nom);
  const ctx = {};
  for (const ecran of profil.ecrans) {
    const chemin = await resoudre(page, ecran, ctx);
    if (!chemin) { defauts.push({ profil: profil.nom, chemin: ecran, taille: '-', theme: '-', type: 'ecran-introuvable', detail: 'aucun lien trouvé pour cet écran (données fictives chargées ?)', capture: '' }); continue; }
    await verifierEcran(page, profil.nom, chemin);
  }
  await contexte.close();
}
await navigateur.close();

console.log(`${captures} capture(s) dans ${dossier}`);
// Une ligne par défaut distinct (les 4 variantes taille × thème sont regroupées).
const regroupes = new Map();
for (const d of defauts) {
  const cle = `${d.type}|${d.profil}|${d.chemin}|${d.detail}`;
  regroupes.set(cle, [...(regroupes.get(cle) ?? []), `${d.taille}/${d.theme}`]);
}
const bloquants = defauts.filter((d) => d.type !== 'acces-refuse');
for (const [cle, variantes] of regroupes) {
  const [type, profil, chemin, detail] = cle.split('|');
  console.log(`${type === 'acces-refuse' ? 'INFO  ' : 'DEFAUT'} [${type}] ${profil} ${chemin} (${variantes.join(' ')}) : ${detail}`);
}
console.log(`${bloquants.length} défaut(s) mesuré(s), ${regroupes.size} ligne(s) distincte(s)`);
process.exit(bloquants.length > 0 ? 1 : 0);
