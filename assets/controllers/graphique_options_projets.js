// Options ECharts du dashboard Projets (US-057) : dérive par projet en barres horizontales avec le seuil, et nuage « marge selon la dérive ».
// Fonctions pures, sans ECharts ni DOM : testées par node --test tests/Js. Le libellé complet de chaque projet vient du serveur, jamais reconstruit ici.

const MOINS = '−';

// « +12,5 % », « −0,8 % », « 0,0 % » : le signe est toujours dit, jamais la couleur seule.
export function pourcentSigne(valeur) {
  const texte = Math.abs(valeur).toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

  return `${valeur > 0 ? '+' : valeur < 0 ? MOINS : ''}${texte} %`;
}

function base(donnees, couleurs, description) {
  return {
    animation: false,
    backgroundColor: 'transparent',
    textStyle: { color: couleurs['--chart-text'], fontFamily: 'inherit' },
    aria: { enabled: true, label: { description } },
  };
}

function infobulle(couleurs, formatter) {
  return { trigger: 'item', confine: true, formatter, backgroundColor: couleurs['--chart-surface'], borderColor: couleurs['--chart-grid'], textStyle: { color: couleurs['--chart-text'] } };
}

function jetonDerive(valeur, seuils) {
  if (valeur > seuils.rouge) {
    return '--chart-critical';
  }

  return valeur >= seuils.orange ? '--chart-warning' : '--chart-good';
}

export function construireOptionsDerive(donnees, couleurs) {
  const texte = couleurs['--chart-text'];
  const valeurs = donnees.series[0].valeurs;
  // Le repère est écrit en haut de la ligne, dans la marge du haut : jamais sur la graduation de l'axe.
  const reperes = [{ xAxis: donnees.seuils.rouge, label: { formatter: () => `Seuil ${donnees.seuils.rouge} %`, color: texte, position: 'insideEndTop', distance: 4 } }];

  return {
    ...base(donnees, couleurs, `${donnees.titre}, en pourcentage du budget vendu : ${donnees.details.join(' ; ')}. Le tableau de données sous le graphique donne toutes les valeurs.`),
    grid: { left: 8, right: 64, top: 24, bottom: 8, containLabel: true },
    tooltip: infobulle(couleurs, (point) => donnees.details[point.dataIndex] ?? ''),
    xAxis: { type: 'value', axisLabel: { color: couleurs['--chart-text-muted'], formatter: (v) => `${v} %` }, splitLine: { lineStyle: { color: couleurs['--chart-grid'] } } },
    yAxis: { type: 'category', inverse: true, data: donnees.categories, axisLabel: { color: texte, fontWeight: 600 }, axisLine: { lineStyle: { color: couleurs['--chart-axis'] } }, axisTick: { show: false } },
    series: [{
      name: donnees.series[0].nom,
      type: 'bar',
      barMaxWidth: 18,
      data: valeurs.map((valeur) => ({ value: valeur, itemStyle: { color: couleurs[jetonDerive(valeur, donnees.seuils)], borderRadius: 3 } })),
      label: { show: true, position: 'right', color: texte, fontWeight: 600, formatter: (point) => pourcentSigne(point.value) },
      markLine: { silent: true, symbol: 'none', lineStyle: { type: 'dashed', color: couleurs['--chart-axis'] }, data: reperes },
    }],
  };
}

export function construireOptionsNuage(donnees, couleurs) {
  const texte = couleurs['--chart-text'];
  const muet = couleurs['--chart-text-muted'];
  const reperes = [
    { xAxis: donnees.seuils.rouge, label: { formatter: () => `Seuil ${donnees.seuils.rouge} %`, color: texte, position: 'insideEndTop', distance: 4 } },
    // À gauche de la ligne : le bord droit est celui des projets les plus dérivés, où les libellés se pressent.
    ...(null === donnees.margeVendue || undefined === donnees.margeVendue ? [] : [{ yAxis: donnees.margeVendue, label: { formatter: () => 'Marge vendue', color: texte, position: 'insideStartTop', distance: 4 } }]),
  ];

  return {
    ...base(donnees, couleurs, `${donnees.titre} : ${donnees.points.map((p) => `${p.nom}, dérive ${pourcentSigne(p.derive)}, marge ${formaterPourcent(p.marge)}`).join(' ; ')}. Le tableau de données sous le graphique donne toutes les valeurs.`),
    grid: { left: 8, right: 24, top: 32, bottom: 32, containLabel: true },
    tooltip: infobulle(couleurs, (point) => `${point.name} : dérive ${pourcentSigne(point.value[0])}, marge ${formaterPourcent(point.value[1])}`),
    xAxis: { type: 'value', boundaryGap: [0, '8%'], name: 'Dérive', nameLocation: 'middle', nameGap: 28, nameTextStyle: { color: muet }, axisLabel: { color: muet, formatter: (v) => `${v} %` }, splitLine: { lineStyle: { color: couleurs['--chart-grid'] } }, axisLine: { lineStyle: { color: couleurs['--chart-axis'] } } },
    yAxis: { type: 'value', name: 'Marge à terminaison', nameTextStyle: { color: muet }, axisLabel: { color: muet, formatter: (v) => `${v} %` }, splitLine: { lineStyle: { color: couleurs['--chart-grid'] } } },
    series: [{
      name: 'Projets',
      type: 'scatter',
      symbolSize: 12,
      // Un projet critique est un losange, les autres des ronds : la forme porte l'état, la couleur n'est qu'un renfort.
      data: donnees.points.map((p, i) => ({ name: p.nom, label: { offset: [0, decalageLibelle(donnees.points, i)] }, value: [p.derive, p.marge], symbol: p.critique ? 'diamond' : 'circle', symbolSize: p.critique ? 16 : 12, itemStyle: { color: couleurs[p.critique ? '--chart-critical' : '--chart-1'] } })),
      // Libellé à gauche du losange (les critiques sont à droite du nuage) ; les libellés se répartissent en hauteur, du point le plus haut au plus bas.
      label: { show: true, position: 'left', distance: 8, color: texte, fontWeight: 600, formatter: (point) => (donnees.points[point.dataIndex].critique ? point.name : '') },
      markLine: { silent: true, symbol: 'none', lineStyle: { type: 'dashed', color: couleurs['--chart-axis'] }, data: reperes },
    }],
  };
}

function formaterPourcent(valeur) {
  return `${valeur.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} %`;
}

const PAS_LIBELLE = 16;

// Décalage vertical (px) du libellé d'un projet critique : les libellés sont espacés de 16 px autour du milieu, du marge la plus haute à la plus basse, sans superposition même quand les points se touchent.
export function decalageLibelle(points, indice) {
  const critiques = points.map((p, i) => ({ i, p })).filter(({ p }) => p.critique).sort((a, b) => b.p.marge - a.p.marge);
  const rang = critiques.findIndex(({ i }) => i === indice);

  return rang < 0 ? 0 : (rang - (critiques.length - 1) / 2) * PAS_LIBELLE;
}
