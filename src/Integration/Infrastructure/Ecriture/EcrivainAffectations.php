<?php

declare(strict_types=1);

// Story: US-010

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Jours;

final class EcrivainAffectations extends EcrivainDbal
{
    public function type(): TypeObjet
    {
        return TypeObjet::Affectations;
    }

    protected function table(): string
    {
        return 'affectation';
    }

    protected function colonnes(): array
    {
        return ['collaborateur_id', 'projet_id', 'semaine', 'jours', 'nature'];
    }

    protected function references(): array
    {
        return ['collaborateur' => TypeObjet::Collaborateurs, 'projet' => TypeObjet::Projets];
    }

    protected function valeurs(LigneImport $ligne, array $ids): array
    {
        return [
            'collaborateur_id' => $this->reference($ligne, $ids, 'collaborateur'),
            'projet_id' => $this->reference($ligne, $ids, 'projet'),
            'semaine' => $ligne->valeur('semaine'),
            'jours' => Jours::depuis($ligne->valeur('jours'))->valeur,
            'nature' => $ligne->valeur('nature'),
        ];
    }
}
