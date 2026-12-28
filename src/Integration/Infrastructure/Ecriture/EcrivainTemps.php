<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Jours;

final class EcrivainTemps extends EcrivainDbal
{
    public function type(): TypeObjet
    {
        return TypeObjet::Temps;
    }

    protected function table(): string
    {
        return 'temps';
    }

    protected function colonnes(): array
    {
        return ['collaborateur_id', 'projet_id', 'lot_id', 'jour', 'jours', 'facturable'];
    }

    protected function references(): array
    {
        return ['collaborateur' => TypeObjet::Collaborateurs, 'projet' => TypeObjet::Projets, 'lot' => TypeObjet::Lots];
    }

    protected function valeurs(LigneImport $ligne, array $ids): array
    {
        return [
            'collaborateur_id' => $this->reference($ligne, $ids, 'collaborateur'),
            'projet_id' => $this->reference($ligne, $ids, 'projet'),
            'lot_id' => $this->referenceFacultative($ligne, $ids, 'lot'),
            'jour' => $ligne->valeur('jour'),
            'jours' => Jours::depuis($ligne->valeur('jours'))->valeur,
            'facturable' => 'oui' === $ligne->valeur('facturable'),
        ];
    }
}
