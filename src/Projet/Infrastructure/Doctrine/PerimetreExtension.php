<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Infrastructure\Doctrine;

use App\Shared\Domain\PerimetreProjets;
use Doctrine\DBAL\Query\QueryBuilder;

/** Limite toute requête sur la table projet au périmètre de la personne : un CP ne charge jamais les lignes d'un autre. */
final class PerimetreExtension
{
    public function appliquer(QueryBuilder $requete, PerimetreProjets $perimetre, string $alias): void
    {
        if ($perimetre->estVide()) {
            $requete->andWhere('1 = 0');

            return;
        }

        $chefProjetCode = $perimetre->chefProjetCode();
        if (null !== $chefProjetCode) {
            $requete->andWhere($alias . '.chef_projet_code = :perimetre_chef_projet')->setParameter('perimetre_chef_projet', $chefProjetCode);
        }
    }
}
