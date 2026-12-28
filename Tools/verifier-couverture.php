<?php

declare(strict_types=1);

// Échoue si la couverture de lignes du rapport Clover est inférieure au seuil (règle 07 : 80 %).
$fichier = $argv[1] ?? 'var/coverage/clover.xml';
$seuil = (float) ($argv[2] ?? 80);

$xml = simplexml_load_file($fichier);
if (false === $xml) {
    fwrite(STDERR, "Rapport illisible : {$fichier}\n");
    exit(2);
}

$metriques = $xml->project->metrics;
$total = (int) $metriques['statements'];
$couvertes = (int) $metriques['coveredstatements'];
$taux = $total > 0 ? 100 * $couvertes / $total : 0.0;

printf("Couverture des lignes : %.2f %% (seuil %.0f %%)\n", $taux, $seuil);
exit($taux >= $seuil ? 0 : 1);
