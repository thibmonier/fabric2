<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Application\MargePerdue;

/**
 * Marge perdue cumulée des projets critiques : euros (texte à 2 décimales) nuls si aucun projet n'est calculable ; `exclus` : projets critiques sans marge calculable ou masquée.
 * `lignes` : les projets chiffrés, du plus grand montant perdu au plus petit (le tableau de l'accueil).
 */
final readonly class MargePerdue
{
    /** @param list<LigneMargePerdue> $lignes */
    public function __construct(public ?string $euros, public int $projets, public int $exclus, public array $lignes = []) {}
}
