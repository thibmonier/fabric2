<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\FiltresProjets;

/**
 * Projets actifs et filtres du dashboard Projets, à ajouter à une requête qui nomme sa table `projet` « p » : un filtre absent ne retire rien.
 * La santé est celle du dernier fait (alias « f » de RequeteProjetsDashboard) : le filtre n'a de sens que dans cette requête.
 */
final class FiltreProjetsDashboard
{
    public const string ACTIF = '(p.fin_prevue IS NULL OR p.fin_prevue >= CAST(:jour AS date))';

    public const string SQL = self::ACTIF . ' AND (CAST(:client AS uuid) IS NULL OR p.client_id = CAST(:client AS uuid)) AND (CAST(:type AS varchar) IS NULL OR p.type = CAST(:type AS varchar))'
        . ' AND (CAST(:chef AS varchar) IS NULL OR p.chef_projet_code = CAST(:chef AS varchar)) AND (CAST(:sante AS varchar) IS NULL OR f.sante_calculee = CAST(:sante AS varchar))';

    /** @return array{jour: string, client: ?string, type: ?string, chef: ?string, sante: ?string} */
    public static function parametres(FiltresProjets $filtres, \DateTimeImmutable $jour): array
    {
        return ['jour' => $jour->format('Y-m-d'), 'client' => $filtres->client, 'type' => $filtres->type, 'chef' => $filtres->chefProjet, 'sante' => $filtres->sante?->value];
    }
}
