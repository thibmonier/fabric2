<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\ContratProjets;
use App\Statistiques\Domain\Quantite;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

final readonly class DbalContratProjets implements ContratProjets
{
    public function __construct(private Connection $connexion) {}

    public function contrat(string $projetId): ?ContratProjet
    {
        if (!Uuid::isValid($projetId)) {
            return null;
        }
        $ligne = $this->connexion->fetchAssociative(
            'SELECT p.montant_contrat, p.budget_jours_revise, COALESCE((SELECT SUM(l.budget_jours) FROM lot l WHERE l.projet_id = p.id), 0) AS vendu FROM projet p WHERE p.id = :projet',
            ['projet' => $projetId],
        );
        if (false === $ligne) {
            return null;
        }

        return new ContratProjet(
            Quantite::depuis(self::texte($ligne['vendu'])),
            null === $ligne['montant_contrat'] ? null : self::texte($ligne['montant_contrat']),
            null === $ligne['budget_jours_revise'] ? null : Quantite::depuis(self::texte($ligne['budget_jours_revise'])),
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_scalar($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Nombre attendu.');
    }
}
