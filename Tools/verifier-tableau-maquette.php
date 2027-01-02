<?php

declare(strict_types=1);

// Porte « Comparaison à la maquette » (TASK-481, action 2 de la rétro du sprint 8) : chaque fiche d'écran porte, sous
// « ## Comparaison à la maquette », un tableau « Élément de la maquette | Livré | Écart admis et raison » avec au moins une ligne,
// sans cellule vide ni reste du modèle (« … »). Les écrans de la maquette NON livrés y figurent aussi (Livré = « Non livré »).
// Usage : php Tools/verifier-tableau-maquette.php <fiche.md>...   (code 1 si une fiche est refusée, 2 si usage)
const TITRE = 'Comparaison à la maquette';
const COLONNES = ['élément de la maquette', 'livré', 'écart admis et raison'];

/** @return list<string> lignes du tableau de la section (hors séparateur), ou [] si section absente */
function lignesDeLaSection(string $contenu): array
{
    if (1 !== preg_match('/^##\s+' . preg_quote(TITRE, '/') . '\s*$(.*?)(?=^##\s|\z)/msu', $contenu, $section)) {
        return [];
    }
    $lignes = array_filter(array_map('trim', explode("\n", $section[1])), static fn (string $l): bool => str_starts_with($l, '|'));

    return array_values(array_filter($lignes, static fn (string $l): bool => 1 !== preg_match('/^\|[\s:|-]+\|?$/', $l)));
}

/** @return list<string> */
function cellules(string $ligne): array
{
    return array_map('trim', explode('|', trim($ligne, '| ')));
}

/** @return list<string> erreurs */
function controler(string $fiche): array
{
    $contenu = (string) file_get_contents($fiche);
    $lignes = lignesDeLaSection($contenu);
    if ([] === $lignes) {
        return ["{$fiche} : section « " . TITRE . " » absente, ou sans tableau."];
    }
    $entete = array_map(static fn (string $c): string => mb_strtolower($c), cellules(array_shift($lignes)));
    if (\array_slice($entete, 0, 3) !== COLONNES) {
        return ["{$fiche} : colonnes attendues « Élément de la maquette | Livré | Écart admis et raison »."];
    }
    if ([] === $lignes) {
        return ["{$fiche} : le tableau « " . TITRE . " » n'a aucune ligne."];
    }
    $erreurs = [];
    foreach ($lignes as $rang => $ligne) {
        $cellules = cellules($ligne);
        $vides = array_filter(\array_slice($cellules, 0, 3), static fn (string $c): bool => '' === $c || '…' === $c || '...' === $c);
        if (\count($cellules) < 3 || [] !== $vides) {
            $erreurs[] = \sprintf('%s : ligne %d du tableau vide ou incomplète.', $fiche, $rang + 1);
        }
    }

    return $erreurs;
}

$fiches = \array_slice($argv, 1);
if ([] === $fiches) {
    fwrite(STDERR, "Usage : php Tools/verifier-tableau-maquette.php <fiche.md>...\n");
    exit(2);
}
$erreurs = [];
foreach ($fiches as $fiche) {
    $erreurs = [...$erreurs, ...(is_file($fiche) ? controler($fiche) : ["{$fiche} : fiche introuvable."])];
}
foreach ($erreurs as $erreur) {
    fwrite(STDERR, "ECHEC : {$erreur}\n");
}
exit([] === $erreurs ? 0 : 1);
