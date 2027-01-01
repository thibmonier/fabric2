<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\JournalAlertes;
use App\Projet\Domain\SanteProjets;
use App\Projet\Domain\Statut;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Lit et écrit fait_quotidien_projet.sante_calculee (table déclarée par le module Statistiques) ; le fait du jour existe déjà : le recalcul des chiffres l'a écrit. */
#[AsAlias(SanteProjets::class)]
final readonly class DbalSanteProjets implements SanteProjets
{
    public function __construct(private Connection $connexion, private JournalAlertes $journal) {}

    public function enregistrer(string $projetId, \DateTimeImmutable $jour, Statut $sante): void
    {
        $modifiees = $this->connexion->executeStatement(
            'UPDATE fait_quotidien_projet SET sante_calculee = :sante WHERE projet_id = :projet AND jour = :jour',
            ['sante' => $sante->value, 'projet' => $projetId, 'jour' => $jour->format('Y-m-d')],
        );
        // Journalisé plutôt que levé : un projet sans import n'a pas de fait du jour, et l'évaluation de ses alertes doit aller au bout.
        if (1 !== $modifiees) {
            $this->journal->santeNonEnregistree($projetId);
        }
    }

    public function dernieres(array $projetIds): array
    {
        if ([] === $projetIds) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT DISTINCT ON (projet_id) projet_id, sante_calculee FROM fait_quotidien_projet WHERE projet_id IN (:ids) AND sante_calculee IS NOT NULL ORDER BY projet_id, jour DESC',
            ['ids' => $projetIds],
            ['ids' => ArrayParameterType::STRING],
        );
        $sante = [];
        foreach ($lignes as $ligne) {
            $sante[self::texte($ligne['projet_id'])] = Statut::from(self::texte($ligne['sante_calculee']));
        }

        return $sante;
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
