// Options ECharts d'un graphique en lignes, construites à partir des données du serveur et des couleurs des jetons CSS (US-022).
// Fonction pure, sans ECharts ni DOM : testée par node --test tests/Js. Une valeur absente (null) reste un trou, jamais un zéro.

const SYMBOLES = ['circle', 'diamond', 'rect', 'triangle'];

export function construireOptions(donnees, couleurs) {
  const unite = donnees.unite;
  const texteMuet = couleurs['--chart-text-muted'];
  const nombre = (valeur) => (null === valeur || undefined === valeur ? 'non calculé' : `${valeur} ${unite}`);

  return {
    animation: false,
    backgroundColor: couleurs['--chart-surface'],
    textStyle: { color: couleurs['--chart-text'], fontFamily: 'inherit' },
    aria: { enabled: true, label: { description: decrire(donnees) } },
    grid: { left: 8, right: 16, top: 16, bottom: 48, containLabel: true },
    legend: { bottom: 0, textStyle: { color: couleurs['--chart-text'] }, itemWidth: 24, itemHeight: 12 },
    tooltip: {
      trigger: 'axis',
      confine: true,
      valueFormatter: nombre,
      backgroundColor: couleurs['--chart-surface'],
      borderColor: couleurs['--chart-grid'],
      textStyle: { color: couleurs['--chart-text'] },
    },
    xAxis: {
      type: 'category',
      boundaryGap: false,
      data: donnees.categories,
      axisLabel: { color: texteMuet },
      axisLine: { lineStyle: { color: couleurs['--chart-axis'] } },
      axisTick: { lineStyle: { color: couleurs['--chart-axis'] } },
    },
    yAxis: {
      type: 'value',
      min: 0,
      axisLabel: { color: texteMuet, formatter: (valeur) => `${valeur} ${unite}` },
      splitLine: { lineStyle: { color: couleurs['--chart-grid'] } },
    },
    series: donnees.series.map((serie, rang) => construireSerie(serie, rang, couleurs[serie.jeton])),
  };
}

function construireSerie(serie, rang, couleur) {
  const pointille = 'pointille' === serie.trait;

  return {
    name: serie.nom,
    type: 'line',
    data: serie.valeurs,
    connectNulls: false,
    showSymbol: !pointille,
    symbol: SYMBOLES[rang % SYMBOLES.length],
    symbolSize: 8,
    lineStyle: { color: couleur, width: 2.4, type: pointille ? 'dashed' : 'solid' },
    itemStyle: { color: couleur },
  };
}

function decrire(donnees) {
  const noms = donnees.series.map((serie) => serie.nom.toLowerCase()).join(', ');
  const debut = donnees.categories[0];
  const fin = donnees.categories[donnees.categories.length - 1];

  return `${donnees.titre} : ${noms}, en ${donnees.unite}, du ${debut} au ${fin}. Le tableau de données sous le graphique donne toutes les valeurs.`;
}
