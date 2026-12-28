<?php

declare(strict_types=1);

// Story: US-002, US-008

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeObjet;

final class EcrivainProjets extends EcrivainDbal
{
    public function type(): TypeObjet
    {
        return TypeObjet::Projets;
    }

    protected function table(): string
    {
        return 'projet';
    }

    protected function colonnes(): array
    {
        return ['client_id', 'code', 'nom', 'type', 'chef_projet_code', 'montant_contrat', 'cout_prevu', 'achats', 'debut', 'fin_prevue'];
    }

    protected function references(): array
    {
        return ['client' => TypeObjet::Clients];
    }

    protected function valeurs(LigneImport $ligne, array $ids): array
    {
        return [
            'client_id' => $this->reference($ligne, $ids, 'client'),
            'code' => $ligne->valeur('code'),
            'nom' => $ligne->valeur('nom'),
            'type' => $ligne->valeur('type'),
            // Clé de rattachement au profil Utilisateur.code (US-003).
            'chef_projet_code' => $ligne->valeur('chef_projet'),
            'montant_contrat' => self::nullSiVide($ligne->valeur('montant_contrat')),
            'cout_prevu' => self::nullSiVide($ligne->valeur('cout_prevu')),
            'achats' => self::nullSiVide($ligne->valeur('achats')),
            'debut' => self::nullSiVide($ligne->valeur('debut')),
            'fin_prevue' => self::nullSiVide($ligne->valeur('fin_prevue')),
        ];
    }

    private static function nullSiVide(string $valeur): ?string
    {
        return '' === $valeur ? null : $valeur;
    }
}
