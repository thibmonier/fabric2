<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\LigneImport;

/** Lignes du format commun (valeurs brutes) pour construire un petit univers cohérent. */
final class JeuDeDonnees
{
    /** @return list<LigneImport> */
    public static function clients(): array
    {
        return [new LigneImport(2, ['cle_source' => 'K1', 'nom' => 'Client Alpha'])];
    }

    /** @return list<LigneImport> */
    public static function collaborateurs(): array
    {
        return [new LigneImport(2, ['cle_source' => 'C1', 'code' => 'C001', 'nom_affiche' => 'Collaborateur 001', 'facturable' => 'oui', 'capacite_hebdo_jours' => '5', 'profil' => 'dev'])];
    }

    /** @return list<LigneImport> */
    public static function projets(): array
    {
        return [new LigneImport(2, [
            'cle_source' => 'P1', 'code' => 'P001', 'nom' => 'Refonte', 'client' => 'K1', 'type' => 'forfait',
            'chef_projet' => 'camille-cp', 'montant_contrat' => '120000', 'debut' => '2026-01-05', 'fin_prevue' => '',
            'cout_prevu' => '84000.50', 'achats' => '2500',
        ])];
    }

    /** @return list<LigneImport> */
    public static function lots(): array
    {
        return [new LigneImport(2, ['cle_source' => 'L1', 'projet' => 'P1', 'libelle' => 'Cadrage', 'budget_jours' => '40'])];
    }

    /** @return list<LigneImport> */
    public static function coutsProfil(): array
    {
        return [
            new LigneImport(2, ['cle_source' => 'CP1', 'profil' => 'dev', 'cout_journalier' => '480', 'valable_du' => '2026-01-01']),
            new LigneImport(3, ['cle_source' => 'CP2', 'profil' => 'dev', 'cout_journalier' => '510.50', 'valable_du' => '2026-07-01']),
        ];
    }

    /** @return list<LigneImport> */
    public static function temps(int $nombre): array
    {
        $lignes = [];
        for ($i = 1; $i <= $nombre; ++$i) {
            $lignes[] = new LigneImport($i + 1, [
                'cle_source' => 'T' . $i, 'collaborateur' => 'C1', 'projet' => 'P1', 'lot' => 'L1',
                'jour' => (new \DateTimeImmutable('2026-01-05'))->modify(\sprintf('+%d days', $i))->format('Y-m-d'),
                'jours' => '0.5', 'facturable' => 'oui',
            ]);
        }

        return $lignes;
    }

    /** CSV du format commun à partir de lignes (les en-têtes sont ceux du premier jeu de valeurs). */
    /** @param list<LigneImport> $lignes */
    public static function csv(array $lignes): string
    {
        $sortie = '';
        foreach ($lignes as $position => $ligne) {
            if (0 === $position) {
                $sortie .= implode(';', array_keys($ligne->valeurs)) . "\n";
            }
            $sortie .= implode(';', $ligne->valeurs) . "\n";
        }

        return $sortie;
    }
}
