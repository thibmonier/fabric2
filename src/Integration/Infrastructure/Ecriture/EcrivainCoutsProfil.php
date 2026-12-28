<?php

declare(strict_types=1);

// Story: US-008

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;

/** Coût journalier d'un profil à partir d'une date : le coût est celui du profil, jamais celui d'une personne. */
final class EcrivainCoutsProfil extends EcrivainDbal
{
    public function type(): TypeObjet
    {
        return TypeObjet::CoutsProfil;
    }

    protected function table(): string
    {
        return 'cout_profil';
    }

    protected function colonnes(): array
    {
        return ['profil_code', 'cout_journalier', 'valable_du'];
    }

    protected function valeurs(LigneImport $ligne, array $ids): array
    {
        return [
            'profil_code' => $ligne->valeur('profil'),
            'cout_journalier' => $ligne->valeur('cout_journalier'),
            'valable_du' => $ligne->valeur('valable_du'),
        ];
    }
}
