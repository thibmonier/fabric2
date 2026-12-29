<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetLecture;
use App\Shared\Domain\PerimetreProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

/** Une seule requête (jointure et somme) : pas de N+1, quel que soit le nombre de projets. */
#[AsAlias(ProjetLecture::class)]
final readonly class DbalProjetLecture implements ProjetLecture
{
    public function __construct(private Connection $connexion, private PerimetreExtension $perimetre) {}

    public function lister(PerimetreProjets $perimetre, ColonneTri $tri, bool $descendant, ?string $recherche = null): array
    {
        $requete = $this->base();
        $this->perimetre->appliquer($requete, $perimetre, 'p');
        $this->rechercher($requete, $recherche);
        $sens = $descendant ? 'DESC' : 'ASC';
        $requete->orderBy($this->colonne($tri), $sens)->addOrderBy('p.nom', 'ASC')->addOrderBy('p.id', 'ASC');

        return array_map($this->projet(...), $requete->executeQuery()->fetchAllAssociative());
    }

    public function trouver(string $id): ?ProjetConsomme
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $ligne = $this->base()->andWhere('p.id = :id')->setParameter('id', $id)->executeQuery()->fetchAssociative();

        return false === $ligne ? null : $this->projet($ligne);
    }

    private function base(): QueryBuilder
    {
        return $this->connexion->createQueryBuilder()
            ->select('p.id', 'p.code', 'p.nom', 'c.nom AS client', 'p.type', 'p.chef_projet_code', 'CAST(COALESCE(SUM(t.jours), 0) AS NUMERIC(10, 2)) AS consomme')
            ->from('projet', 'p')
            ->innerJoin('p', 'client', 'c', 'c.id = p.client_id')
            ->leftJoin('p', 'temps', 't', 't.projet_id = p.id')
            ->groupBy('p.id', 'c.nom');
    }

    /** Sous-chaîne du nom ou du client, sans casse ; % _ et \ de la saisie sont littéraux (jamais des jokers). */
    private function rechercher(QueryBuilder $requete, ?string $recherche): void
    {
        $texte = trim($recherche ?? '');
        if ('' === $texte) {
            return;
        }
        $requete->andWhere('(p.nom ILIKE :recherche OR c.nom ILIKE :recherche)')
            ->setParameter('recherche', '%' . addcslashes($texte, '%_\\') . '%');
    }

    private function colonne(ColonneTri $tri): string
    {
        return match ($tri) {
            // La dérive est calculée par l'application (indicateurs) : la base ne fournit que l'ordre stable des ex æquo.
            ColonneTri::Derive, ColonneTri::Nom => 'p.nom',
            ColonneTri::Client => 'c.nom',
            ColonneTri::Consomme => 'consomme',
        };
    }

    /** @param array<string, mixed> $ligne */
    private function projet(array $ligne): ProjetConsomme
    {
        return new ProjetConsomme(
            self::texte($ligne['id']),
            self::texte($ligne['code']),
            self::texte($ligne['nom']),
            self::texte($ligne['client']),
            self::texte($ligne['type']),
            self::texte($ligne['chef_projet_code']),
            self::texte($ligne['consomme']),
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_scalar($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
