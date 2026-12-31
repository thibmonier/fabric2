<?php

declare(strict_types=1);

// Story: US-044

namespace App\Statistiques\Infrastructure\Doctrine\Requetes;

use App\Statistiques\Domain\ActiviteLecture;
use App\Statistiques\Domain\CategorieActivite;
use App\Statistiques\Domain\Periode;

/**
 * Personnes facturables sans mission la semaine de la fin de chaque période : la règle est celle de l'activité sur quatre semaines (ActivitePersonneSemaine::categorie),
 * lue en une seule requête pour toutes les semaines concernées.
 */
final readonly class RequeteSansMission
{
    public function __construct(private ActiviteLecture $activite) {}

    /**
     * @param list<Periode> $periodes
     *
     * @return array<int, ?int> par rang de période ; nul quand aucune personne facturable n'existe cette semaine-là
     */
    public function lire(array $periodes): array
    {
        if ([] === $periodes) {
            return [];
        }
        $lundis = array_map(static fn(Periode $p): \DateTimeImmutable => $p->fin->modify('monday this week'), $periodes);
        $parSemaine = [];
        foreach ($this->activite->personnes(min($lundis), max($lundis)) as $personne) {
            $parSemaine[$personne->semaine->format('Y-m-d')][] = CategorieActivite::SansMission === $personne->categorie();
        }

        return array_map(static fn(\DateTimeImmutable $lundi): ?int => isset($parSemaine[$lundi->format('Y-m-d')]) ? \count(array_filter($parSemaine[$lundi->format('Y-m-d')])) : null, $lundis);
    }
}
