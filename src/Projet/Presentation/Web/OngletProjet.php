<?php

declare(strict_types=1);

// Story: US-064

namespace App\Projet\Presentation\Web;

/**
 * Les cinq onglets de la fiche projet, dans l'ordre de la maquette. Chaque onglet est une page à son adresse
 * (navigation étiquetée et aria-current, pas de rôle tablist : aucun panneau n'est masqué ni remplacé côté client).
 */
enum OngletProjet: string
{
    case Synthese = 'synthese';
    case Staffing = 'staffing';
    case Temps = 'temps';
    case PointHebdomadaire = 'point-hebdomadaire';
    case Echeancier = 'echeancier';

    public function libelle(): string
    {
        return match ($this) {
            self::Synthese => 'Synthèse',
            self::Staffing => 'Staffing',
            self::Temps => 'Temps',
            self::PointHebdomadaire => 'Point hebdomadaire',
            self::Echeancier => 'Échéancier',
        };
    }

    public function route(): string
    {
        return match ($this) {
            self::Synthese => 'projet_voir',
            self::Staffing => 'projet_staffing',
            self::Temps => 'projet_temps',
            self::PointHebdomadaire => 'projet_point_hebdo',
            self::Echeancier => 'projet_echeancier',
        };
    }

    /** Les autres écrans du projet (notes, reste à faire, arbitrage, historique) n'ont pas d'onglet : aucun n'est actif. */
    public static function depuisRoute(?string $route): ?self
    {
        foreach (self::cases() as $onglet) {
            if ($onglet->route() === $route) {
                return $onglet;
            }
        }

        return null;
    }

    /**
     * Le point hebdomadaire n'est ouvert qu'au chef de projet du projet : qui ne peut pas le saisir n'en voit pas l'onglet.
     *
     * @return list<self>
     */
    public static function visibles(bool $avecPointHebdomadaire): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn(self $onglet): bool => $avecPointHebdomadaire || self::PointHebdomadaire !== $onglet,
        ));
    }
}
