<?php

declare(strict_types=1);

// Story: US-068

namespace App\Shared\Domain;

/** Pourquoi une source n'est pas « disponible » (FR-055). Le code est stable : l'API le publie. */
enum RaisonIndisponibilite: string
{
    /** Le dernier import a échoué : les chiffres restent ceux du dernier import appliqué. */
    case ImportEnEchec = 'import_en_echec';
    /** Aucun import appliqué depuis plus que le seuil d'heures ouvrées. */
    case AucunImportRecent = 'aucun_import_recent';
    /** Aucun import n'a jamais abouti : il n'y a pas de dernière valeur à garder. */
    case AucuneDonnee = 'aucune_donnee';

    public function libelle(int $heuresOuvrees = SourceDisponible::SEUIL_PAR_DEFAUT_HEURES): string
    {
        return match ($this) {
            self::ImportEnEchec => 'le dernier import a échoué',
            self::AucunImportRecent => \sprintf('aucun import depuis %d heures ouvrées', $heuresOuvrees),
            self::AucuneDonnee => 'aucune donnée importée',
        };
    }
}
