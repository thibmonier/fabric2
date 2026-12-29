<?php

declare(strict_types=1);

// Échoue si deux définitions d'étapes Behat ont la même phrase (« Ambiguous step » à la fusion des lanes, TASK-127).
// Les arguments (:nom) sont neutralisés : « la carte :kpi affiche :valeur » et « la carte :nom affiche :montant » sont la même phrase.
// Given, When et Then sont comparés ensemble : Behat ne distingue pas le mot-clé lors de la résolution.
// Usage : php Tools/verifier-etapes-behat.php [dossier]
$dossier = $argv[1] ?? __DIR__ . '/../tests/Behat';
if (!is_dir($dossier)) {
    fwrite(STDERR, "Dossier introuvable : {$dossier}\n");
    exit(2);
}

/** @var array<string, list<string>> $definitions phrase normalisée => emplacements */
$definitions = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS)) as $fichier) {
    if (!$fichier instanceof SplFileInfo || !$fichier->isFile() || 'php' !== $fichier->getExtension()) {
        continue;
    }
    foreach (file($fichier->getPathname()) ?: [] as $numero => $ligne) {
        if (1 !== preg_match('/#\[(?:Given|When|Then)\(\s*(["\'])(.*)\1\s*\)\]/', $ligne, $correspondance)) {
            continue;
        }
        $phrase = preg_replace('/:\w+/', ':p', stripslashes($correspondance[2])) ?? $correspondance[2];
        $definitions[$phrase][] = \sprintf('%s:%d', $fichier->getPathname(), $numero + 1);
    }
}

$doublons = array_filter($definitions, static fn (array $emplacements): bool => \count($emplacements) > 1);
if ([] !== $doublons) {
    fwrite(STDERR, "Phrases d'étapes Behat en double (préfixer par l'écran) :\n");
    foreach ($doublons as $phrase => $emplacements) {
        fwrite(STDERR, \sprintf("  « %s » :\n    %s\n", $phrase, implode("\n    ", $emplacements)));
    }
    exit(1);
}

echo \sprintf("%d phrases d'étapes Behat, aucune en double dans %s\n", \count($definitions), $dossier);
