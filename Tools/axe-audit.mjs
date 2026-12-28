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

async function auditer(page, nom) {
  await page.evaluate(axeSource);
  const { violations } = await page.evaluate(() =>
    axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] } }),
  );
  console.log(`${nom} : ${violations.length} violation(s)`);
  for (const v of violations) {
    console.log(`  - ${v.id} (${v.impact}) : ${v.help}\n    ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`);
  }
  erreurs += violations.length;
}

for (const profil of ['(connexion)', ...profils]) {
  const contexte = await navigateur.createBrowserContext();
  const page = await contexte.newPage();
  await page.goto(`${urlApp}/connexion`, { waitUntil: 'networkidle0' });
  if (profil === '(connexion)') {
    await auditer(page, 'Page de connexion');
  } else {
    const [bouton] = await page.$$(`xpath/.//button[normalize-space()="${profil}"]`);
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), bouton.click()]);
    await auditer(page, `Accueil de « ${profil} »`);
  }
  await contexte.close();
}

await navigateur.disconnect();
process.exit(erreurs === 0 ? 0 : 1);
