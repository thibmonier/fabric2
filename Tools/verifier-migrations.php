<?php

declare(strict_types=1);

// Contrôle des migrations Doctrine avant la fusion des lanes (TASK-196) :
//  - chaque fichier s'appelle VersionAAAAMMJJHHMMSS.php et déclare la classe du même nom, sinon il est illisible pour Doctrine ;
//  - une version n'est déclarée qu'une fois (deux lanes qui créent la même version) ;
//  - les migrations NOUVELLES de la lane (fichiers passés en arguments) restent dans la plage de la lane (--plage=PREFIXE, ex. 2026123001).
// Usage : php Tools/verifier-migrations.php [dossier] [--plage=PREFIXE] [fichier-nouveau...]
$dossier = 'migrations';
$plage = null;
$nouvelles = [];
foreach (\array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--plage=')) {
        $plage = substr($argument, \strlen('--plage='));
    } elseif (is_dir($argument)) {
        $dossier = $argument;
    } else {
        $nouvelles[] = basename($argument);
    }
}
if (!is_dir($dossier)) {
    fwrite(STDERR, "Dossier introuvable : {$dossier}\n");
    exit(2);
}

$erreurs = [];
/** @var array<string, list<string>> $declarations version => fichiers */
$declarations = [];
foreach (glob($dossier . '/*.php') ?: [] as $chemin) {
    $nom = basename($chemin);
    preg_match_all('/^(?:final\s+|abstract\s+)?class\s+(Version\d{14})\b/m', (string) file_get_contents($chemin), $classes);
    foreach ($classes[1] as $classe) {
        $declarations[$classe][] = $nom;
    }
    if (1 !== preg_match('/^(Version\d{14})\.php$/', $nom, $correspondance) || [$correspondance[1]] !== $classes[1]) {
        $erreurs[] = "{$nom} : migration illisible (nom de fichier et classe VersionAAAAMMJJHHMMSS différents ou absents).";
    }
}

foreach ($declarations as $classe => $fichiers) {
    if (\count($fichiers) > 1) {
        $erreurs[] = \sprintf('%s en double : %s.', $classe, implode(', ', $fichiers));
    }
}

foreach ($nouvelles as $nom) {
    if (null !== $plage && 1 === preg_match('/^Version(\d{14})\.php$/', $nom, $correspondance) && !str_starts_with($correspondance[1], $plage)) {
        $erreurs[] = \sprintf('%s hors de la plage %s de la lane (renommer le fichier et sa classe).', basename($nom, '.php'), $plage);
    }
}

if ([] !== $erreurs) {
    fwrite(STDERR, implode("\n", $erreurs) . "\n");
    exit(1);
}

echo \sprintf("%d migrations, aucune en double%s\n", \count($declarations), null === $plage ? '' : ", nouvelles migrations dans la plage {$plage}");
