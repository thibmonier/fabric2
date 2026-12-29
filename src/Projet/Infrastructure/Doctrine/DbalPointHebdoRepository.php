<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Uid\Uuid;

/** Lecture et écriture en DBAL : l'unicité (projet, semaine) est tenue par la base, y compris sous deux requêtes simultanées. */
final readonly class DbalPointHebdoRepository implements PointHebdoRepository
{
    private const string COLONNES = 'id, projet_id, semaine, synthese, consomme_jours, reste_a_faire_jours, atterrissage_jours, saisi_par, saisi_le';

    public function __construct(private Connection $connexion) {}

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function ajouter(PointHebdo $point): void
    {
        try {
            $this->connexion->insert('point_hebdo', [
                'id' => $point->id,
                'projet_id' => $point->projetId,
                'semaine' => $point->semaine->format('Y-m-d'),
                'synthese' => $point->synthese,
                'consomme_jours' => $point->consommeJours,
                'reste_a_faire_jours' => $point->resteAFaireJours,
                'atterrissage_jours' => $point->atterrissageJours,
                'saisi_par' => $point->saisiPar,
                'saisi_le' => $point->saisiLe->format('Y-m-d\TH:i:sP'),
            ]);
        } catch (UniqueConstraintViolationException $erreur) {
            $existant = $this->deLaSemaine($point->projetId, $point->semaine);
            throw null === $existant ? $erreur : new PointHebdoDejaEnregistre($existant, $erreur);
        }
    }

    public function deLaSemaine(string $projetId, \DateTimeImmutable $semaine): ?PointHebdo
    {
        return $this->un('SELECT ' . self::COLONNES . ' FROM point_hebdo WHERE projet_id = :projet AND semaine = :semaine', ['projet' => $projetId, 'semaine' => $semaine->format('Y-m-d')]);
    }

    public function precedent(string $projetId, \DateTimeImmutable $avant): ?PointHebdo
    {
        return $this->un('SELECT ' . self::COLONNES . ' FROM point_hebdo WHERE projet_id = :projet AND semaine < :avant ORDER BY semaine DESC LIMIT 1', ['projet' => $projetId, 'avant' => $avant->format('Y-m-d')]);
    }

    public function historique(string $projetId): array
    {
        $lignes = $this->connexion->fetchAllAssociative('SELECT ' . self::COLONNES . ' FROM point_hebdo WHERE projet_id = :projet ORDER BY semaine DESC', ['projet' => $projetId]);

        return array_map($this->point(...), $lignes);
    }

    /** @param array<string, string> $parametres */
    private function un(string $sql, array $parametres): ?PointHebdo
    {
        $ligne = $this->connexion->fetchAssociative($sql, $parametres);

        return false === $ligne ? null : $this->point($ligne);
    }

    /** @param array<string, mixed> $ligne */
    private function point(array $ligne): PointHebdo
    {
        return new PointHebdo(
            self::texte($ligne['id']),
            self::texte($ligne['projet_id']),
            new \DateTimeImmutable(self::texte($ligne['semaine'])),
            self::texteOuNull($ligne['synthese']),
            self::texteOuNull($ligne['consomme_jours']),
            self::texteOuNull($ligne['reste_a_faire_jours']),
            self::texteOuNull($ligne['atterrissage_jours']),
            self::texte($ligne['saisi_par']),
            new \DateTimeImmutable(self::texte($ligne['saisi_le'])),
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }

    private static function texteOuNull(mixed $valeur): ?string
    {
        return null === $valeur ? null : self::texte($valeur);
    }
}
