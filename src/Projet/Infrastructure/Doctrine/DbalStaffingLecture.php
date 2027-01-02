<?php

declare(strict_types=1);

// Story: US-010, US-061

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\AbsenceSemaine;
use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\StaffingLecture;
use App\Shared\Application\FicheCollaborateur;
use App\Shared\Application\FichesCollaborateurs;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

#[AsAlias(StaffingLecture::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'affectation'])]
#[AutoconfigureTag('app.table_dbal', ['table' => 'absence'])]
final readonly class DbalStaffingLecture implements StaffingLecture
{
    public function __construct(private Connection $connexion, private FichesCollaborateurs $fiches) {}

    public function affectations(string $projetId, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        if (!Uuid::isValid($projetId)) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT a.projet_id, a.collaborateur_id, a.semaine, a.jours::text AS jours, a.nature
             FROM affectation a
             WHERE a.projet_id = :projet AND a.semaine BETWEEN :debut AND :fin
             ORDER BY a.semaine, a.id',
            ['projet' => $projetId, 'debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')],
        );

        // Nom et profil viennent du port du module Integration (propriétaire de la table collaborateur) ; le tri par nom se fait donc ici.
        $fiches = $this->fiches->parIdentifiants(array_values(array_unique(array_map(static fn(array $l): string => self::texte($l['collaborateur_id']), $lignes))));
        $affectations = array_map(static function (array $l) use ($fiches): AffectationSemaine {
            $fiche = $fiches[self::texte($l['collaborateur_id'])] ?? new FicheCollaborateur('', null);

            return new AffectationSemaine(
                self::texte($l['projet_id']),
                self::texte($l['collaborateur_id']),
                $fiche->nom,
                $fiche->profil,
                new \DateTimeImmutable(self::texte($l['semaine'])),
                self::texte($l['jours']),
                NatureAffectation::from(self::texte($l['nature'])),
            );
        }, $lignes);
        usort($affectations, static fn(AffectationSemaine $a, AffectationSemaine $b): int => [$a->semaine, $a->nom] <=> [$b->semaine, $b->nom]);

        return $affectations;
    }

    public function absences(array $collaborateurIds, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        if ([] === $collaborateurIds) {
            return [];
        }
        // Aucune colonne de motif n'existe : seule la durée sort d'ici.
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT collaborateur_id, semaine, jours::text AS jours FROM absence WHERE collaborateur_id IN (:ids) AND semaine BETWEEN :debut AND :fin',
            ['ids' => $collaborateurIds, 'debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')],
            ['ids' => ArrayParameterType::STRING],
        );

        return array_map(static fn(array $l): AbsenceSemaine => new AbsenceSemaine(self::texte($l['collaborateur_id']), new \DateTimeImmutable(self::texte($l['semaine'])), self::texte($l['jours'])), $lignes);
    }

    public function finPrevue(string $projetId): ?\DateTimeImmutable
    {
        if (!Uuid::isValid($projetId)) {
            return null;
        }
        $fin = $this->connexion->fetchOne('SELECT fin_prevue FROM projet WHERE id = :projet', ['projet' => $projetId]);

        return \is_string($fin) ? new \DateTimeImmutable($fin) : null;
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
