<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/** Données minimales d'un projet pour les tests : insérées en SQL, sans passer par l'import. */
final class BaseProjets
{
    private ?string $sourceId = null;
    private ?string $clientId = null;
    private ?string $collaborateurId = null;
    private int $sequence = 0;

    public function __construct(private readonly Connection $connexion) {}

    public function creerProjet(string $chefProjetCode = 'camille-cp', ?string $montantContrat = null, ?string $budgetJoursRevise = null): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('projet', [
            'id' => $id,
            'client_id' => $this->client(),
            'code' => 'PRJ-' . ++$this->sequence,
            'nom' => 'Projet ' . $this->sequence,
            'type' => 'forfait',
            'chef_projet_code' => $chefProjetCode,
            'montant_contrat' => $montantContrat,
            'budget_jours_revise' => $budgetJoursRevise,
            'source_id' => $this->source(),
            'cle_source' => 'P' . $this->sequence,
        ]);

        return $id;
    }

    public function creerLot(string $projetId, ?string $budgetJours): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('lot', [
            'id' => $id,
            'projet_id' => $projetId,
            'libelle' => 'Lot ' . ++$this->sequence,
            'budget_jours' => $budgetJours,
            'source_id' => $this->source(),
            'cle_source' => 'L' . $this->sequence,
        ]);

        return $id;
    }

    public function ajouterTemps(string $projetId, ?string $lotId, string $jour, string $jours): void
    {
        $this->connexion->insert('temps', [
            'id' => Uuid::v7()->toRfc4122(),
            'projet_id' => $projetId,
            'lot_id' => $lotId,
            'jour' => $jour,
            'jours' => $jours,
            'facturable' => 'true',
            'source_id' => $this->source(),
            'cle_source' => 'T' . ++$this->sequence,
            'collaborateur_id' => $this->collaborateur(),
        ], ['facturable' => \Doctrine\DBAL\ParameterType::BOOLEAN]);
    }

    public function ajouterResteAFaire(string $lotId, string $jours, string $saisiLe = '2026-12-01T09:00:00+01:00', ?string $profilCode = null): void
    {
        $this->connexion->insert('reste_a_faire', [
            'id' => Uuid::v7()->toRfc4122(),
            'lot_id' => $lotId,
            'profil_code' => $profilCode,
            'jours' => $jours,
            'commentaire' => null,
            'saisi_par' => 'camille-cp',
            'saisi_le' => $saisiLe,
        ]);
    }

    public function nombreRestesAFaire(): int
    {
        $nombre = $this->connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire');

        return \is_int($nombre) ? $nombre : throw new \UnexpectedValueException('Entier attendu.');
    }

    private function source(): string
    {
        if (null === $this->sourceId) {
            $this->sourceId = Uuid::v7()->toRfc4122();
            $this->connexion->insert('source', ['id' => $this->sourceId, 'code' => 'test', 'libelle' => 'Source de test']);
        }

        return $this->sourceId;
    }

    private function client(): string
    {
        if (null === $this->clientId) {
            $this->clientId = Uuid::v7()->toRfc4122();
            $this->connexion->insert('client', ['id' => $this->clientId, 'nom' => 'Client de test', 'source_id' => $this->source(), 'cle_source' => 'K1']);
        }

        return $this->clientId;
    }

    private function collaborateur(): string
    {
        if (null === $this->collaborateurId) {
            $this->collaborateurId = Uuid::v7()->toRfc4122();
            $this->connexion->insert('collaborateur', [
                'id' => $this->collaborateurId,
                'code' => 'COL1',
                'nom_affiche' => 'Collaborateur 1',
                'facturable' => 'true',
                'capacite_hebdo_jours' => '5',
                'source_id' => $this->source(),
                'cle_source' => 'C1',
            ], ['facturable' => \Doctrine\DBAL\ParameterType::BOOLEAN]);
        }

        return $this->collaborateurId;
    }
}
