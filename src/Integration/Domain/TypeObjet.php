<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/** Type d'objet d'un fichier du format commun ; un fichier ne contient qu'un type (docs/format-commun.md). */
enum TypeObjet: string
{
    case Clients = 'clients';
    case Collaborateurs = 'collaborateurs';
    case Projets = 'projets';
    case Lots = 'lots';
    case Temps = 'temps';

    public const string CLE = 'cle_source';

    /** @return array<string, Regle> en-tête => règle, dans l'ordre documenté (hors cle_source, toujours obligatoire) */
    public function champs(): array
    {
        return match ($this) {
            self::Clients => ['nom' => Regle::Texte],
            self::Collaborateurs => [
                'code' => Regle::Texte, 'nom_affiche' => Regle::Texte, 'facturable' => Regle::Booleen,
                'capacite_hebdo_jours' => Regle::Jours,
            ],
            self::Projets => [
                'code' => Regle::Texte, 'nom' => Regle::Texte, 'client' => Regle::Texte, 'type' => Regle::TypeProjet,
                'chef_projet' => Regle::Texte, 'montant_contrat' => Regle::MontantOptionnel,
                'debut' => Regle::DateOptionnelle, 'fin_prevue' => Regle::DateOptionnelle,
            ],
            self::Lots => ['projet' => Regle::Texte, 'libelle' => Regle::Texte, 'budget_jours' => Regle::JoursOptionnels],
            self::Temps => [
                'collaborateur' => Regle::Texte, 'projet' => Regle::Texte, 'lot' => Regle::TexteOptionnel,
                'jour' => Regle::Date, 'jours' => Regle::Jours, 'facturable' => Regle::Booleen,
            ],
        };
    }

    /** @return list<string> */
    public function entetes(): array
    {
        return [self::CLE, ...array_keys($this->champs())];
    }

    /** Un objet que d'autres lignes désignent par sa clé : seuls ceux-là reçoivent une correspondance. */
    public function estReference(): bool
    {
        return self::Temps !== $this;
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Clients => 'Clients',
            self::Collaborateurs => 'Collaborateurs',
            self::Projets => 'Projets',
            self::Lots => 'Lots',
            self::Temps => 'Temps',
        };
    }
}
