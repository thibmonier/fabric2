<?php

declare(strict_types=1);

// Story: US-047

namespace App\Shared\Application;

/** Port : nom affiché et profil de collaborateurs connus par leur identifiant ; la table appartient au module Integration. */
interface FichesCollaborateurs
{
    /**
     * @param list<string> $identifiants
     *
     * @return array<string, FicheCollaborateur> par identifiant ; un identifiant inconnu est absent
     */
    public function parIdentifiants(array $identifiants): array;
}
