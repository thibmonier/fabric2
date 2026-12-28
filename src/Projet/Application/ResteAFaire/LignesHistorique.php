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
            $precedente = $saisies[$rang + 1] ?? null;
            $lignes[] = new LigneHistorique($saisie, null !== $precedente && self::remplace($saisie, $precedente) ? $precedente->jours : null);
        }

        return $lignes;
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
