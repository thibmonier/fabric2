<?php

declare(strict_types=1);

namespace App\Tests\Behat;

/**
 * Découvre les contextes Behat par motif (*Context.php) : un nouveau contexte n'est plus déclaré dans behat.dist.php (TASK-193).
 */
final class Contextes
{
    /**
     * @return list<class-string>
     */
    public static function decouvrir(string $dossier = __DIR__, string $espace = __NAMESPACE__ . '\\', bool $verifierClasses = true): array
    {
        $fichiers = glob($dossier . '/*Context.php') ?: [];
        sort($fichiers);

        $classes = [];
        foreach ($fichiers as $fichier) {
            $classe = $espace . basename($fichier, '.php');
            // Un fichier dont la classe ne porte pas son nom ne serait jamais chargé : on échoue plutôt que de l'ignorer.
            if ($verifierClasses && !class_exists($classe)) {
                throw new \LogicException(\sprintf('%s ne déclare pas la classe %s : contexte Behat non chargé.', basename($fichier), $classe));
            }
            $classes[] = $classe;
        }

        /* @var list<class-string> $classes */
        return $classes;
    }
}
