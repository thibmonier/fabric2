<?php

declare(strict_types=1);

// Story: US-063

namespace App\Projet\Presentation\Api;

use App\Projet\Domain\Centiemes;
use App\Projet\Domain\ConfrontationParProfil;
use App\Projet\Domain\LigneConfrontation;
use App\Shared\Domain\LibelleProfil;

/**
 * Forme JSON de la confrontation par profil (ADR-014), lue par l'écran et l'API depuis le même `ConfrontationParProfil`.
 * Reste à faire non saisi : `resteAFaire` est nul et les écarts sont absents, jamais un zéro. `nonVentile` et `total` n'existent que s'il y a un reste à faire.
 */
final class ConfrontationParProfilApi
{
    /** @return array{profils: list<array<string, mixed>>, nonVentile?: string, total?: array<string, mixed>} */
    public static function depuis(ConfrontationParProfil $confrontation): array
    {
        $donnees = ['profils' => array_map(self::ligne(...), $confrontation->lignes)];
        if ($confrontation->nonVentile > 0) {
            $donnees['nonVentile'] = Centiemes::texte($confrontation->nonVentile);
        }
        if (null !== $confrontation->total) {
            $donnees['total'] = self::ligne($confrontation->total);
        }

        return $donnees;
    }

    /** @return array<string, mixed> */
    private static function ligne(LigneConfrontation $ligne): array
    {
        $base = [
            'profil' => $ligne->profil,
            'libelle' => null === $ligne->profil ? 'Sans profil' : LibelleProfil::de($ligne->profil),
            'resteAFaire' => null === $ligne->reste ? null : Centiemes::texte($ligne->reste),
            'ferme' => Centiemes::texte($ligne->ferme),
            'provisoire' => Centiemes::texte($ligne->provisoire),
        ];
        if (null === $ligne->ecart || null === $ligne->fin) {
            return $base;
        }

        return $base + array_filter([
            'ecartFerme' => $ligne->ecart->ecartFermeTexte(),
            'ecartAvecProvisoire' => $ligne->ecart->ecartAvecProvisoireTexte(),
            'couvert' => $ligne->ecart->estCouvert(),
            'manque' => $ligne->fin->manqueTexte(),
            'dateFinResultante' => $ligne->fin->semaine?->format('Y-m-d'),
        ], static fn(mixed $valeur): bool => null !== $valeur);
    }
}
