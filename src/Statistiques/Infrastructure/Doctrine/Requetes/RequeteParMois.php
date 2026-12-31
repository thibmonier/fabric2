<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use Doctrine\DBAL\Connection;

/** Une requête de lecture des chiffres, jointe aux mois demandés une seule fois : jamais de sous-requête corrélée dans le SELECT (JIT de PostgreSQL, rétro du sprint 5). */
abstract readonly class RequeteParMois
{
    public function __construct(private Connection $connexion) {}

    /** @return list<array<string, mixed>> */
    protected function lignes(string $requete, MoisSql $mois): array
    {
        return $this->connexion->fetchAllAssociative($mois->injecter($requete), $mois->parametres);
    }

    /** @return array<int, list<array<string, mixed>>> les lignes de chaque mois, par rang */
    protected function parRang(string $requete, MoisSql $mois): array
    {
        $parRang = [];
        foreach ($this->lignes($requete, $mois) as $ligne) {
            $parRang[Valeurs::entier($ligne['rang'])][] = $ligne;
        }

        return $parRang;
    }
}
