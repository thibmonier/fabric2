// Audit d'accessibilité axe-core de la coque (TASK-010). Lancé dans Docker : voir README, section « Accessibilité ».
// Usage : node axe-audit.mjs <urlNavigateur> <urlApplication>
import puppeteer from 'puppeteer-core';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const [, , urlNavigateur, urlApp] = process.argv;
const axeSource = readFileSync(createRequire(import.meta.url).resolve('axe-core/axe.min.js'), 'utf8');
const navigateur = await puppeteer.connect({ browserURL: urlNavigateur });
const profils = ['Camille', 'Dominique', 'Administrateur démo'];
let erreurs = 0;

// US-021 CA-5 : chaque écran est audité dans les deux thèmes (contraste texte/fond ≥ 4,5:1, règle color-contrast).
// Le thème est celui que le serveur pose sur <html> (data-theme) ; on le bascule ici sans repasser par la base.
async function auditer(page, nom) {
  await page.evaluate(axeSource);
  for (const theme of ['light', 'dark']) {
    await page.evaluate((t) => document.documentElement.setAttribute('data-theme', t), theme);
    const { violations } = await page.evaluate(() =>
      axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] } }),
    );
    console.log(`${nom} [${theme}] : ${violations.length} violation(s)`);
    for (const v of violations) {
      console.log(`  - ${v.id} (${v.impact}) : ${v.help}\n    ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`);
    }
    erreurs += violations.length;
  }
  await page.evaluate(() => document.documentElement.setAttribute('data-theme', 'light'));
}

for (const profil of ['(connexion)', ...profils]) {
  const contexte = await navigateur.createBrowserContext();
  const page = await contexte.newPage();
  await page.goto(`${urlApp}/connexion`, { waitUntil: 'networkidle0' });
  if (profil === '(connexion)') {
    await auditer(page, 'Page de connexion');
  } else {
    const [bouton] = await page.$$(`xpath/.//button[contains(normalize-space(), "${profil}")]`);
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), bouton.click()]);
    await auditer(page, `Accueil de « ${profil} »`);
    if (profil !== 'Administrateur démo') {
      // US-003 : liste des projets (CP et DP) puis page d'un projet.
      await page.goto(`${urlApp}/projets`, { waitUntil: 'networkidle0' });
      await auditer(page, `Liste des projets de « ${profil} »`);
      const [projet] = await page.$$('xpath/.//tbody//a');
      await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), projet.click()]);
      await auditer(page, `Page projet de « ${profil} »`);
    }
    if (profil === 'Administrateur démo') {
      // US-002 : écran Imports et suivi d'un import (au moins un import doit exister : voir README).
      await page.goto(`${urlApp}/imports`, { waitUntil: 'networkidle0' });
      await auditer(page, 'Écran Imports');
      // US-004 : écran Correspondances.
      await page.goto(`${urlApp}/correspondances`, { waitUntil: 'networkidle0' });
      await auditer(page, 'Écran Correspondances');
      await page.goto(`${urlApp}/imports`, { waitUntil: 'networkidle0' });
      const [suivi] = await page.$$('xpath/.//a[starts-with(normalize-space(), "Suivre")]');
      if (suivi) {
        await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), suivi.click()]);
        await auditer(page, "Suivi d'un import");
      }
    }
  }
  await contexte.close();
}

await navigateur.disconnect();
process.exit(erreurs === 0 ? 0 : 1);
