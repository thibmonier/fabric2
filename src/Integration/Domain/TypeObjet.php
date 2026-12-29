<?php

declare(strict_types=1);

// Story: US-002, US-008, US-009, US-010

namespace App\Integration\Domain;

/** Type d'objet d'un fichier du format commun ; un fichier ne contient qu'un type (docs/format-commun.md). */
enum TypeObjet: string
{
    case Clients = 'clients';
    case Collaborateurs = 'collaborateurs';
    case Projets = 'projets';
    case Lots = 'lots';
    case Temps = 'temps';
    case CoutsProfil = 'couts_profil';
    case Echeances = 'echeances';
    case Affectations = 'affectations';
    case Absences = 'absences';

    public const string CLE = 'cle_source';

    /** @return array<string, Regle> en-tête => règle, dans l'ordre documenté (hors cle_source, toujours obligatoire) */
    public function champs(): array
    {
        return match ($this) {
            self::Clients => ['nom' => Regle::Texte],
            self::Collaborateurs => [
                'code' => Regle::Texte, 'nom_affiche' => Regle::Texte, 'facturable' => Regle::Booleen,
                'capacite_hebdo_jours' => Regle::Jours, 'profil' => Regle::TexteOptionnel,
            ],
            self::Projets => [
                'code' => Regle::Texte, 'nom' => Regle::Texte, 'client' => Regle::Texte, 'type' => Regle::TypeProjet,
                'chef_projet' => Regle::Texte, 'montant_contrat' => Regle::MontantOptionnel,
                'debut' => Regle::DateOptionnelle, 'fin_prevue' => Regle::DateOptionnelle,
                'cout_prevu' => Regle::MontantOptionnel, 'achats' => Regle::MontantOptionnel,
            ],
            self::Lots => ['projet' => Regle::Texte, 'libelle' => Regle::Texte, 'budget_jours' => Regle::JoursOptionnels],
            self::Temps => [
                'collaborateur' => Regle::Texte, 'projet' => Regle::Texte, 'lot' => Regle::TexteOptionnel,
                'jour' => Regle::Date, 'jours' => Regle::Jours, 'facturable' => Regle::Booleen,
            ],
            self::CoutsProfil => ['profil' => Regle::Texte, 'cout_journalier' => Regle::Montant, 'valable_du' => Regle::Date],
            self::Echeances => [
                'projet' => Regle::Texte, 'libelle' => Regle::Texte, 'date_prevue' => Regle::Date, 'montant' => Regle::Montant,
                'statut' => Regle::StatutEcheance, 'date_facturation' => Regle::DateOptionnelle,
            ],
            self::Affectations => [
                'collaborateur' => Regle::Texte, 'projet' => Regle::Texte, 'semaine' => Regle::Lundi,
                'jours' => Regle::Jours, 'nature' => Regle::NatureAffectation,
            ],
            // Aucune colonne de motif : une absence se dit en jours seulement, jamais par sa raison (US-010 CA-5).
            self::Absences => ['collaborateur' => Regle::Texte, 'semaine' => Regle::Lundi, 'jours' => Regle::Jours],
        };
    }

    /**
     * Colonnes ajoutées après la première version du format : les fichiers déjà exportés sans elles restent acceptés.
     *
     * @return list<string>
     */
    public function facultatives(): array
    {
        return match ($this) {
            self::Collaborateurs => ['profil'],
            self::Projets => ['cout_prevu', 'achats'],
            default => [],
        };
    }

    /** @return list<string> en-têtes exigés dans le fichier */
    public function entetes(): array
    {
        return [self::CLE, ...array_values(array_diff(array_keys($this->champs()), $this->facultatives()))];
    }

    /** Un objet que d'autres lignes désignent par sa clé : seuls ceux-là reçoivent une correspondance. */
    public function estReference(): bool
    {
        return !\in_array($this, [self::Temps, self::CoutsProfil, self::Echeances, self::Affectations, self::Absences], true);
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Clients => 'Clients',
            self::Collaborateurs => 'Collaborateurs',
            self::Projets => 'Projets',
            self::Lots => 'Lots',
            self::Temps => 'Temps',
            self::CoutsProfil => 'Coûts par profil',
            self::Echeances => 'Échéances',
            self::Affectations => 'Affectations',
            self::Absences => 'Absences',
        };
    }
}
