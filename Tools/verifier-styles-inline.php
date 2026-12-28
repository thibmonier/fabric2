<?php

declare(strict_types=1);

// Échoue si un gabarit contient un attribut style= : la CSP (style-src 'self', sans nonce) le bloquerait.
// Les styles passent par des classes CSS (assets/styles/). Usage : php Tools/verifier-styles-inline.php [dossier]
$dossier = $argv[1] ?? __DIR__ . '/../templates';
if (!is_dir($dossier)) {
    fwrite(STDERR, "Dossier introuvable : {$dossier}\n");
    exit(2);
}

$fautifs = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS)) as $fichier) {
    if (!$fichier instanceof SplFileInfo || !$fichier->isFile()) {
        continue;
    }
    foreach (file($fichier->getPathname()) ?: [] as $numero => $ligne) {
        // « style » précédé d'un espace et suivi de = : attribut HTML (le mot dans un texte ou une classe n'y correspond pas).
        if (1 === preg_match('/\sstyle\s*=/i', $ligne)) {
            $fautifs[] = \sprintf('%s:%d', $fichier->getPathname(), $numero + 1);
        }
    }
}

if ([] !== $fautifs) {
    fwrite(STDERR, "style= interdit dans les gabarits (CSP style-src 'self') :\n  " . implode("\n  ", $fautifs) . "\n");
    exit(1);
}

echo "Aucun style= dans {$dossier}\n";
