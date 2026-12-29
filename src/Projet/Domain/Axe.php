<?php

declare(strict_types=1);

// Story: US-012

namespace App\Projet\Domain;

/** Les quatre axes cotés chaque semaine. */
enum Axe: string
{
    case Delais = 'delais';
    case PerimetreQualite = 'perimetre_qualite';
    case Budget = 'budget';
    case RelationClient = 'relation_client';

    public function libelle(): string
    {
        return match ($this) {
            self::Delais => 'Délais',
            self::PerimetreQualite => 'Périmètre et qualité',
            self::Budget => 'Budget',
            self::RelationClient => 'Relation client',
        };
    }
}
