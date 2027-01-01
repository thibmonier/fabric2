<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FiltresFinance;

/** Filtres client, type et chef de projet de l'écran Finance, à ajouter à une requête qui nomme sa table `projet` « p » : un filtre absent ne retire rien. */
final class FiltreProjets
{
    public const string SQL = '(CAST(:client AS uuid) IS NULL OR p.client_id = CAST(:client AS uuid)) AND (CAST(:type AS varchar) IS NULL OR p.type = CAST(:type AS varchar)) AND (CAST(:chef AS varchar) IS NULL OR p.chef_projet_code = CAST(:chef AS varchar))';

    /** @return array{client: ?string, type: ?string, chef: ?string} */
    public static function parametres(FiltresFinance $filtres): array
    {
        return ['client' => $filtres->client, 'type' => $filtres->type, 'chef' => $filtres->chefProjet];
    }
}
