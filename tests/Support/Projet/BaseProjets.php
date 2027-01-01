<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Tests\Support\HorlogeFigee;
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

    public function creerProjet(string $chefProjetCode = 'camille-cp', ?string $montantContrat = null, ?string $budgetJoursRevise = null, ?string $coutPrevu = null, ?string $achats = null, ?string $clientId = null, string $type = 'forfait'): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('projet', [
            'id' => $id,
            'client_id' => $clientId ?? $this->client(),
            'code' => 'PRJ-' . ++$this->sequence,
            'nom' => 'Projet ' . $this->sequence,
            'type' => $type,
            'chef_projet_code' => $chefProjetCode,
            'montant_contrat' => $montantContrat,
            'budget_jours_revise' => $budgetJoursRevise,
            'cout_prevu' => $coutPrevu,
            'achats' => $achats,
            'source_id' => $this->source(),
            'cle_source' => 'P' . $this->sequence,
        ]);

        return $id;
    }

    /** Un client de plus que celui des projets par défaut (filtre « client » de l'écran Finance). */
    public function creerClient(string $nom): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('client', ['id' => $id, 'nom' => $nom, 'source_id' => $this->source(), 'cle_source' => 'K' . ++$this->sequence]);

        return $id;
    }

    public function creerJalon(string $projetId, string $datePrevue, string $libelle = 'Recette usager'): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('jalon', ['id' => $id, 'projet_id' => $projetId, 'libelle' => $libelle, 'date_prevue' => $datePrevue]);

        return $id;
    }

    public function creerLot(string $projetId, ?string $budgetJours, ?string $libelle = null): string
    {
        $id = Uuid::v7()->toRfc4122();
        ++$this->sequence;
        $this->connexion->insert('lot', [
            'id' => $id,
            'projet_id' => $projetId,
            'libelle' => $libelle ?? 'Lot ' . $this->sequence,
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

    /** Une personne de profil donné (coût journalier par profil : jamais par personne). */
    public function creerCollaborateur(?string $profilCode): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('collaborateur', [
            'id' => $id,
            'code' => 'COL-' . ++$this->sequence,
            'nom_affiche' => 'Collaborateur ' . $this->sequence,
            'facturable' => 'true',
            'capacite_hebdo_jours' => '5',
            'profil_code' => $profilCode,
            'source_id' => $this->source(),
            'cle_source' => 'C-' . $this->sequence,
        ], ['facturable' => \Doctrine\DBAL\ParameterType::BOOLEAN]);

        return $id;
    }

    public function definirCoutProfil(string $profilCode, string $coutJournalier, string $valableDu = '2020-01-01'): void
    {
        $this->connexion->insert('cout_profil', [
            'id' => Uuid::v7()->toRfc4122(),
            'profil_code' => $profilCode,
            'cout_journalier' => $coutJournalier,
            'valable_du' => $valableDu,
            'source_id' => $this->source(),
            'cle_source' => 'CP-' . ++$this->sequence,
        ]);
    }

    public function ajouterTempsDe(string $collaborateurId, string $projetId, ?string $lotId, string $jour, string $jours): void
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
            'collaborateur_id' => $collaborateurId,
        ], ['facturable' => \Doctrine\DBAL\ParameterType::BOOLEAN]);
    }

    /**
     * Un projet dont `$jours` (une ligne de temps par personne) sont valorisés par profil : renvoie [projet, lot].
     *
     * @param list<string> $profils un profil par personne, 10 j chacune le 2026-01-05
     *
     * @return array{string, string}
     */
    public function creerProjetValorise(string $chef, array $profils, ?string $montantContrat, ?string $coutPrevu, ?string $achats = null): array
    {
        $projet = $this->creerProjet($chef, $montantContrat, null, $coutPrevu, $achats);
        $lot = $this->creerLot($projet, '135');
        foreach ($profils as $profil) {
            $this->ajouterTempsDe($this->creerCollaborateur($profil), $projet, $lot, '2026-01-05', '10');
        }

        return [$projet, $lot];
    }

    /** Une échéance de facturation (US-009), insérée en SQL ; la date de facturation est exigée par la base pour une échéance facturée. */
    public function ajouterEcheance(string $projetId, string $libelle, string $datePrevue, string $montant, string $statut = 'a_facturer', ?string $dateFacturation = null): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('echeance', [
            'id' => $id,
            'projet_id' => $projetId,
            'libelle' => $libelle,
            'date_prevue' => $datePrevue,
            'montant' => $montant,
            'statut' => $statut,
            'date_facturation' => $dateFacturation,
            'source_id' => $this->source(),
            'cle_source' => 'E' . ++$this->sequence,
        ]);

        return $id;
    }

    /** Alerte « échéance non facturée » ouverte, comme le recalcul de l'échéancier la crée (US-009). */
    public function ouvrirAlerteEcheance(string $projetId, string $echeanceId, string $niveau = 'orange'): void
    {
        $this->connexion->insert('alerte', [
            'id' => Uuid::v7()->toRfc4122(),
            'projet_id' => $projetId,
            'echeance_id' => $echeanceId,
            'regle' => 'echeance_non_facturee',
            'niveau' => $niveau,
            'ouverte_le' => (HorlogeFigee::instant())->format('Y-m-d H:i:sP'),
        ]);
    }

    /** L'échéance vient d'être facturée, son alerte n'a pas encore été recalculée. */
    public function marquerFacturee(string $echeanceId): void
    {
        $this->connexion->update('echeance', ['statut' => 'facturee', 'date_facturation' => (HorlogeFigee::instant())->format('Y-m-d')], ['id' => $echeanceId]);
    }

    /** Une affectation (US-010) : `$semaine` est le lundi de la semaine. */
    public function ajouterAffectation(string $projetId, string $collaborateurId, string $semaine, string $jours, string $nature = 'ferme'): void
    {
        $this->connexion->insert('affectation', [
            'id' => Uuid::v7()->toRfc4122(),
            'collaborateur_id' => $collaborateurId,
            'projet_id' => $projetId,
            'semaine' => $semaine,
            'jours' => $jours,
            'nature' => $nature,
            'source_id' => $this->source(),
            'cle_source' => 'A' . ++$this->sequence,
        ]);
    }

    public function ajouterAbsence(string $collaborateurId, string $semaine, string $jours): void
    {
        $this->connexion->insert('absence', [
            'id' => Uuid::v7()->toRfc4122(),
            'collaborateur_id' => $collaborateurId,
            'semaine' => $semaine,
            'jours' => $jours,
            'source_id' => $this->source(),
            'cle_source' => 'AB' . ++$this->sequence,
        ]);
    }

    /** Un besoin déclaré (US-047) : `$du` et `$au` sont des dates quelconques, la semaine se déduit du lundi. */
    public function ajouterBesoin(string $projetId, string $profil, string $joursParSemaine, string $du, string $au, string $certitude = 'ferme'): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('besoin', [
            'id' => $id,
            'projet_id' => $projetId,
            'profil_code' => $profil,
            'jours_par_semaine' => $joursParSemaine,
            'du' => $du,
            'au' => $au,
            'certitude' => $certitude,
            'declare_par' => 'camille-cp',
            'declare_le' => '2027-01-04T09:00:00+01:00',
        ]);

        return $id;
    }

    /** Un risque majeur (US-060) ; `$echeance` est un jour « aaaa-mm-jj ». */
    public function ajouterRisque(string $projetId, string $libelle, string $echeance, string $statut = 'ouvert', string $gravite = 'moyenne'): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('risque', [
            'id' => $id,
            'projet_id' => $projetId,
            'libelle' => $libelle,
            'gravite' => $gravite,
            'action' => 'Agir sur ' . $libelle,
            'responsable' => 'Camille',
            'echeance' => $echeance,
            'statut' => $statut,
            'cree_par' => 'camille-cp',
            'cree_le' => '2026-12-01T09:00:00+01:00',
            'clos_le' => 'clos' === $statut ? '2026-12-10T09:00:00+01:00' : null,
        ]);

        return $id;
    }

    public function nombreNotes(): int
    {
        $nombre = $this->connexion->fetchOne('SELECT COUNT(*) FROM note');

        return \is_int($nombre) ? $nombre : throw new \UnexpectedValueException('Entier attendu.');
    }

    public function nombreArbitrages(): int
    {
        $nombre = $this->connexion->fetchOne('SELECT COUNT(*) FROM arbitrage');

        return \is_int($nombre) ? $nombre : throw new \UnexpectedValueException('Entier attendu.');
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
