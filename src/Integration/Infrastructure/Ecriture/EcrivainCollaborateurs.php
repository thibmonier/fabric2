<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Jours;

final class EcrivainCollaborateurs extends EcrivainDbal
{
    public function type(): TypeObjet
    {
        return TypeObjet::Collaborateurs;
    }

    protected function table(): string
    {
        return 'collaborateur';
    }

    protected function colonnes(): array
    {
        return ['code', 'nom_affiche', 'facturable', 'capacite_hebdo_jours'];
    }

    protected function valeurs(LigneImport $ligne, array $ids): array
    {
        return [
            'code' => $ligne->valeur('code'),
            'nom_affiche' => $ligne->valeur('nom_affiche'),
            'facturable' => 'oui' === $ligne->valeur('facturable'),
            'capacite_hebdo_jours' => Jours::depuis($ligne->valeur('capacite_hebdo_jours'))->valeur,
        ];
    }
}
