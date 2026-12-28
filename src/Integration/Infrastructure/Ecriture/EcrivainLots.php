<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Jours;

final class EcrivainLots extends EcrivainDbal
{
    public function type(): TypeObjet
    {
        return TypeObjet::Lots;
    }

    protected function table(): string
    {
        return 'lot';
    }

    protected function colonnes(): array
    {
        return ['projet_id', 'libelle', 'budget_jours'];
    }

    protected function references(): array
    {
        return ['projet' => TypeObjet::Projets];
    }

    protected function valeurs(LigneImport $ligne, array $ids): array
    {
        $budget = $ligne->valeur('budget_jours');

        return [
            'projet_id' => $this->reference($ligne, $ids, 'projet'),
            'libelle' => $ligne->valeur('libelle'),
            'budget_jours' => '' === $budget ? null : Jours::depuis($budget)->valeur,
        ];
    }
}
