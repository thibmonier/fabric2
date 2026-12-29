<?php

declare(strict_types=1);

// Story: US-009

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;

final class EcrivainEcheances extends EcrivainDbal
{
    public function type(): TypeObjet
    {
        return TypeObjet::Echeances;
    }

    protected function table(): string
    {
        return 'echeance';
    }

    protected function colonnes(): array
    {
        return ['projet_id', 'libelle', 'date_prevue', 'montant', 'statut', 'date_facturation'];
    }

    protected function references(): array
    {
        return ['projet' => TypeObjet::Projets];
    }

    protected function valeurs(LigneImport $ligne, array $ids): array
    {
        $facturation = $ligne->valeur('date_facturation');

        return [
            'projet_id' => $this->reference($ligne, $ids, 'projet'),
            'libelle' => $ligne->valeur('libelle'),
            'date_prevue' => $ligne->valeur('date_prevue'),
            'montant' => $ligne->valeur('montant'),
            'statut' => $ligne->valeur('statut'),
            'date_facturation' => '' === $facturation ? null : $facturation,
        ];
    }
}
