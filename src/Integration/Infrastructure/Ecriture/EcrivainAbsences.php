<?php

declare(strict_types=1);

// Story: US-010

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Jours;

/** Une absence est un nombre de jours sur une semaine : le motif, s'il figure dans le fichier, n'est jamais lu ni stocké. */
final class EcrivainAbsences extends EcrivainDbal
{
    public function type(): TypeObjet
    {
        return TypeObjet::Absences;
    }

    protected function table(): string
    {
        return 'absence';
    }

    protected function colonnes(): array
    {
        return ['collaborateur_id', 'semaine', 'jours'];
    }

    protected function references(): array
    {
        return ['collaborateur' => TypeObjet::Collaborateurs];
    }

    protected function valeurs(LigneImport $ligne, array $ids): array
    {
        return [
            'collaborateur_id' => $this->reference($ligne, $ids, 'collaborateur'),
            'semaine' => $ligne->valeur('semaine'),
            'jours' => Jours::depuis($ligne->valeur('jours'))->valeur,
        ];
    }
}
