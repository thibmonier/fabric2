<?php

declare(strict_types=1);

// Story: US-013

namespace App\Integration\Infrastructure\Fixtures;

use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/** Un prochain jalon par projet, daté d'après le lundi de la semaine de chargement (au moins 8 jours : il reste à venir quel que soit le jour). */
final readonly class JalonsDemo
{
    /** @var array<string, array{string, int, ?int}> code projet => libellé, jours après le lundi, date précédente (jalon décalé) */
    private const array JALONS = [
        'PRJ-001' => ['Livraison du lot 2', 24, null], 'PRJ-002' => ['Version bêta', 11, null], 'PRJ-003' => ['Recette usager', 38, 24],
        'PRJ-004' => ['Livraison du lot 2', 17, null], 'PRJ-005' => ['Recette de réservation', 31, null], 'PRJ-006' => ['Recette de jalon', 10, null],
        'PRJ-007' => ['Version 2.4', 8, null], 'PRJ-008' => ['Mise en production', 45, null], 'PRJ-009' => ['Revue mensuelle', 12, null],
        'PRJ-010' => ['Revue mensuelle', 14, null], 'PRJ-011' => ['Recette du paiement', 52, null], 'PRJ-012' => ['Livraison de la campagne de tests', 33, null],
    ];

    public function __construct(private Connection $connexion) {}

    public function poser(\DateTimeImmutable $maintenant): void
    {
        $lundi = $maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->modify('monday this week');
        foreach (self::JALONS as $code => [$libelle, $jours, $precedent]) {
            $projet = $this->connexion->fetchOne('SELECT id FROM projet WHERE code = :code', ['code' => $code]);
            if (!\is_string($projet)) {
                continue;
            }
            $this->connexion->insert('jalon', [
                'id' => Uuid::v7()->toRfc4122(),
                'projet_id' => $projet,
                'libelle' => $libelle,
                'date_prevue' => $lundi->modify(\sprintf('+%d days', $jours))->format('Y-m-d'),
                'date_precedente' => null === $precedent ? null : $lundi->modify(\sprintf('+%d days', $precedent))->format('Y-m-d'),
            ]);
        }
    }
}
