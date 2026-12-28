<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;

final class EcrivainClients extends EcrivainDbal
{
    public function type(): TypeObjet
    {
        return TypeObjet::Clients;
    }

    protected function table(): string
    {
        return 'client';
    }

    protected function colonnes(): array
    {
        return ['nom'];
    }

    protected function valeurs(LigneImport $ligne, array $ids): array
    {
        return ['nom' => $ligne->valeur('nom')];
    }
}
