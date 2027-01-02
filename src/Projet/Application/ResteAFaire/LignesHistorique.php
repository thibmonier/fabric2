<?php

declare(strict_types=1);

// Story: US-034

namespace App\Projet\Application\ResteAFaire;

use App\Projet\Domain\ResteAFaire;

/** L'historique d'un lot, annoté des valeurs remplacées. Le jour se lit en heure de Paris, comme la date de référence des indicateurs. */
final class LignesHistorique
{
    /**
     * @param list<ResteAFaire> $saisies la plus récente en premier
     *
     * @return list<LigneHistorique>
     */
    public static function depuis(array $saisies): array
    {
        $lignes = [];
        foreach ($saisies as $rang => $saisie) {
            $precedente = self::precedente($saisies, $rang);
            $lignes[] = new LigneHistorique($saisie, null !== $precedente && self::remplace($saisie, $precedente) ? $precedente->jours : null);
        }

        return $lignes;
    }

    /**
     * La saisie suivante dans la liste (donc plus ancienne) du même profil : un profil n'en remplace jamais un autre.
     *
     * @param list<ResteAFaire> $saisies
     */
    private static function precedente(array $saisies, int $rang): ?ResteAFaire
    {
        foreach (\array_slice($saisies, $rang + 1) as $candidate) {
            if ($candidate->profilCode === $saisies[$rang]->profilCode) {
                return $candidate;
            }
        }

        return null;
    }

    private static function remplace(ResteAFaire $saisie, ResteAFaire $precedente): bool
    {
        return $saisie->saisiPar === $precedente->saisiPar && self::jour($saisie) === self::jour($precedente);
    }

    private static function jour(ResteAFaire $saisie): string
    {
        return $saisie->saisiLe->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d');
    }
}
