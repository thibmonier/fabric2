<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\Besoin;
use App\Projet\Domain\BesoinRepository;
use App\Projet\Domain\CertitudeBesoin;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

/** DBAL : les invariants sont aussi des CHECK de la table `besoin` ; le dernier garde-fou reste la base. */
#[AsAlias(BesoinRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'besoin'])]
final readonly class DbalBesoinRepository implements BesoinRepository
{
    private const string COLONNES = 'id, projet_id, profil_code, jours_par_semaine::text AS jours, du, au, certitude, declare_par, declare_le';

    public function __construct(private Connection $connexion) {}

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function ajouter(Besoin $besoin): void
    {
        $this->connexion->insert('besoin', [
            'id' => $besoin->id,
            'projet_id' => $besoin->projetId,
            'profil_code' => $besoin->profil,
            'jours_par_semaine' => $besoin->joursParSemaine,
            'du' => $besoin->du->format('Y-m-d'),
            'au' => $besoin->au->format('Y-m-d'),
            'certitude' => $besoin->certitude->value,
            'declare_par' => $besoin->declarePar,
            'declare_le' => $besoin->declareLe->format('Y-m-d\TH:i:sP'),
        ]);
    }

    public function supprimer(string $id): void
    {
        Uuid::isValid($id) && $this->connexion->delete('besoin', ['id' => $id]);
    }

    public function parId(string $id): ?Besoin
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $ligne = $this->connexion->fetchAssociative('SELECT ' . self::COLONNES . ' FROM besoin WHERE id = :id', ['id' => $id]);

        return false === $ligne ? null : $this->besoin($ligne);
    }

    public function duProjet(string $projetId): array
    {
        if (!Uuid::isValid($projetId)) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative('SELECT ' . self::COLONNES . ' FROM besoin WHERE projet_id = :projet ORDER BY du, profil_code, id', ['projet' => $projetId]);

        return array_map($this->besoin(...), $lignes);
    }

    /** @param array<string, mixed> $l */
    private function besoin(array $l): Besoin
    {
        return new Besoin(
            self::texte($l['id']),
            self::texte($l['projet_id']),
            self::texte($l['profil_code']),
            self::texte($l['jours']),
            new \DateTimeImmutable(self::texte($l['du'])),
            new \DateTimeImmutable(self::texte($l['au'])),
            CertitudeBesoin::from(self::texte($l['certitude'])),
            self::texte($l['declare_par']),
            new \DateTimeImmutable(self::texte($l['declare_le'])),
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
