<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\AbsenceSemaine;
use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\StaffingLecture;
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
    public function __construct(private Connection $connexion) {}

    public function affectations(string $projetId, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        if (!Uuid::isValid($projetId)) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT a.projet_id, a.collaborateur_id, c.nom_affiche, c.profil_code, a.semaine, a.jours::text AS jours, a.nature
             FROM affectation a JOIN collaborateur c ON c.id = a.collaborateur_id
             WHERE a.projet_id = :projet AND a.semaine BETWEEN :debut AND :fin
             ORDER BY a.semaine, c.nom_affiche, a.id',
            ['projet' => $projetId, 'debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')],
        );

        return array_map(static fn(array $l): AffectationSemaine => new AffectationSemaine(
            self::texte($l['projet_id']),
            self::texte($l['collaborateur_id']),
            self::texte($l['nom_affiche']),
            \is_string($l['profil_code']) ? $l['profil_code'] : null,
            new \DateTimeImmutable(self::texte($l['semaine'])),
            self::texte($l['jours']),
            NatureAffectation::from(self::texte($l['nature'])),
        ), $lignes);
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

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
