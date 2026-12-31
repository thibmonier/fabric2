<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\Periode;

/**
 * Les mois demandés sous forme de table `mois(rang, debut, fin, ouvres)` à glisser en tête d'une requête (CTE) et ses paramètres liés.
 * Interface stable pour les lectures qui comptent par mois (écran Finance, US-048) : `injecter()` met la table à la place du `%s` d'une requête.
 */
final readonly class MoisSql
{
    /** @param array<string, int|string> $parametres */
    private function __construct(public string $table, public array $parametres) {}

    /** @param list<Periode> $periodes */
    public static function depuis(array $periodes): self
    {
        $valeurs = [];
        $parametres = [];
        foreach ($periodes as $rang => $periode) {
            $valeurs[] = \sprintf('(%d, CAST(:d%d AS date), CAST(:f%d AS date), CAST(:o%d AS int))', $rang, $rang, $rang, $rang);
            $parametres += ['d' . $rang => $periode->debut->format('Y-m-d'), 'f' . $rang => $periode->fin->format('Y-m-d'), 'o' . $rang => $periode->joursOuvres];
        }

        return new self('SELECT * FROM (VALUES ' . implode(', ', $valeurs) . ') AS m(rang, debut, fin, ouvres)', $parametres);
    }

    /** @param string $requete une requête dont le seul `%s` est la table des mois */
    public function injecter(string $requete): string
    {
        return \sprintf($requete, $this->table);
    }
}
