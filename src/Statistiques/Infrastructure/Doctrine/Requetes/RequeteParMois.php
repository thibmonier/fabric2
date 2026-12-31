<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use Doctrine\DBAL\Connection;

/** Une requête de lecture des chiffres, jointe aux mois demandés une seule fois : jamais de sous-requête corrélée dans le SELECT (JIT de PostgreSQL, rétro du sprint 5). */
abstract readonly class RequeteParMois
{
    public function __construct(private Connection $connexion) {}

    /**
     * @param array<string, mixed> $parametres paramètres de la requête en plus de ceux des mois (filtres de l'écran Finance, US-048)
     *
     * @return list<array<string, mixed>>
     */
    protected function lignes(string $requete, MoisSql $mois, array $parametres = []): array
    {
        return $this->connexion->fetchAllAssociative($mois->injecter($requete), $mois->parametres + $parametres);
    }

    /**
     * @param array<string, mixed> $parametres
     *
     * @return array<int, list<array<string, mixed>>> les lignes de chaque mois, par rang
     */
    protected function parRang(string $requete, MoisSql $mois, array $parametres = []): array
    {
        $parRang = [];
        foreach ($this->lignes($requete, $mois, $parametres) as $ligne) {
            $parRang[Valeurs::entier($ligne['rang'])][] = $ligne;
        }

        return $parRang;
    }
}
