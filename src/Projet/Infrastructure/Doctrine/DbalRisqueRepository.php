<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\GraviteRisque;
use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueRepository;
use App\Projet\Domain\StatutRisque;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

/** DBAL : les invariants sont aussi des CHECK de la table `risque` ; le plafond de trois se tient sous le verrou de la ligne du projet. */
#[AsAlias(RisqueRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'risque'])]
final readonly class DbalRisqueRepository implements RisqueRepository
{
    private const string COLONNES = 'id, projet_id, libelle, gravite, action, responsable, echeance, statut, cree_par, cree_le, clos_le';

    public function __construct(private Connection $connexion) {}

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function verrouillerProjet(string $projetId): void
    {
        Uuid::isValid($projetId) && $this->connexion->fetchOne('SELECT id FROM projet WHERE id = :id FOR UPDATE', ['id' => $projetId]);
    }

    public function nombreOuverts(string $projetId): int
    {
        if (!Uuid::isValid($projetId)) {
            return 0;
        }

        $nombre = $this->connexion->fetchOne('SELECT COUNT(*) FROM risque WHERE projet_id = :projet AND statut = :statut', ['projet' => $projetId, 'statut' => StatutRisque::Ouvert->value]);

        return \is_int($nombre) ? $nombre : throw new \UnexpectedValueException('Entier attendu.');
    }

    public function ajouter(Risque $risque): void
    {
        $this->connexion->insert('risque', ['id' => $risque->id, 'projet_id' => $risque->projetId, 'cree_par' => $risque->creePar, 'cree_le' => $risque->creeLe->format('Y-m-d\TH:i:sP')] + $this->modifiables($risque));
    }

    public function mettreAJour(Risque $risque): void
    {
        $this->connexion->update('risque', $this->modifiables($risque), ['id' => $risque->id]);
    }

    public function parId(string $id): ?Risque
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $ligne = $this->connexion->fetchAssociative('SELECT ' . self::COLONNES . ' FROM risque WHERE id = :id', ['id' => $id]);

        return false === $ligne ? null : $this->risque($ligne);
    }

    public function ouvertsDuProjet(string $projetId): array
    {
        if (!Uuid::isValid($projetId)) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative('SELECT ' . self::COLONNES . ' FROM risque WHERE projet_id = :projet AND statut = :statut ORDER BY echeance, id', ['projet' => $projetId, 'statut' => StatutRisque::Ouvert->value]);

        return array_map($this->risque(...), $lignes);
    }

    /** @return array<string, string|null> */
    private function modifiables(Risque $r): array
    {
        return [
            'libelle' => $r->libelle,
            'gravite' => $r->gravite->value,
            'action' => $r->action,
            'responsable' => $r->responsable,
            'echeance' => $r->echeance->format('Y-m-d'),
            'statut' => $r->statut->value,
            'clos_le' => $r->closLe?->format('Y-m-d\TH:i:sP'),
        ];
    }

    /** @param array<string, mixed> $l */
    private function risque(array $l): Risque
    {
        return new Risque(
            self::texte($l['id']),
            self::texte($l['projet_id']),
            self::texte($l['libelle']),
            GraviteRisque::from(self::texte($l['gravite'])),
            self::texte($l['action']),
            self::texte($l['responsable']),
            new \DateTimeImmutable(self::texte($l['echeance'])),
            StatutRisque::from(self::texte($l['statut'])),
            self::texte($l['cree_par']),
            new \DateTimeImmutable(self::texte($l['cree_le'])),
            null === $l['clos_le'] ? null : new \DateTimeImmutable(self::texte($l['clos_le'])),
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
