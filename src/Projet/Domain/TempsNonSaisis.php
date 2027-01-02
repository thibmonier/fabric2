<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Domain;

/**
 * Temps non saisis : pour une personne et une semaine passée, les jours d'affectation ferme qui dépassent ses temps saisis sur le projet
 * (même règle que « Temps saisis » de l'accueil, US-017, au niveau de la personne). La semaine en cours et celles à venir ne sont pas encore
 * attendues ; le provisoire non plus. Les temps « non validés » ne sont pas modélisés : la source n'a aucun statut de validation (écart admis).
 */
final class TempsNonSaisis
{
    /**
     * @param list<AffectationSemaine> $affectations du projet ; seules les fermes comptent
     * @param list<LigneTemps>         $temps        du projet
     *
     * @return list<NonSaisi> semaine la plus ancienne d'abord, puis par nom
     */
    public static function depuis(array $affectations, array $temps, \DateTimeImmutable $lundiCourant): array
    {
        $attendus = [];
        foreach ($affectations as $a) {
            if (NatureAffectation::Ferme === $a->nature && $a->semaine < $lundiCourant) {
                $cle = $a->collaborateurId . '|' . $a->semaine->format('Y-m-d');
                $attendus[$cle] = [$a, ($attendus[$cle][1] ?? 0) + Centiemes::depuis($a->jours)];
            }
        }
        $saisis = self::saisis($temps);
        $nonSaisis = [];
        foreach ($attendus as $cle => [$a, $attendu]) {
            $manque = $attendu - ($saisis[$cle] ?? 0);
            $manque > 0 && $nonSaisis[] = new NonSaisi($a->collaborateurId, $a->nom, $a->profil, $a->semaine, $manque);
        }
        usort($nonSaisis, static fn(NonSaisi $x, NonSaisi $y): int => [$x->semaine, $x->personne] <=> [$y->semaine, $y->personne]);

        return $nonSaisis;
    }

    /**
     * @param list<LigneTemps> $temps
     *
     * @return array<string, int> centièmes de jour par « personne|semaine »
     */
    private static function saisis(array $temps): array
    {
        $saisis = [];
        foreach ($temps as $ligne) {
            $cle = $ligne->personneId . '|' . $ligne->semaine->format('Y-m-d');
            $saisis[$cle] = ($saisis[$cle] ?? 0) + $ligne->jours;
        }

        return $saisis;
    }
}
