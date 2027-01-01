<?php

declare(strict_types=1);

// Story: US-047

namespace App\Integration\Infrastructure\Fixtures;

use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/** Trois besoins déclarés par les chefs de projet, datés d'après le lundi de la semaine de chargement, pour que l'écran Staffing ait un besoin à couvrir. */
final readonly class BesoinsDemo
{
    /** @var list<array{string, string, string, int, int, string, string}> code projet, profil, jours par semaine, semaine de début, semaine de fin, certitude, déclarant */
    private const array BESOINS = [
        ['PRJ-001', 'dev', '4.5', 1, 4, 'ferme', 'camille-cp'],
        ['PRJ-002', 'testeur', '2', 2, 5, 'probable', 'camille-cp'],
        ['PRJ-003', 'architecte', '1.5', 3, 6, 'ferme', 'camille-cp'],
    ];

    public function __construct(private Connection $connexion) {}

    public function poser(\DateTimeImmutable $maintenant): void
    {
        $lundi = $maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->modify('monday this week');
        foreach (self::BESOINS as [$code, $profil, $jours, $debut, $fin, $certitude, $declarant]) {
            $projet = $this->connexion->fetchOne('SELECT id FROM projet WHERE code = :code', ['code' => $code]);
            if (!\is_string($projet)) {
                continue;
            }
            $this->connexion->insert('besoin', [
                'id' => Uuid::v7()->toRfc4122(),
                'projet_id' => $projet,
                'profil_code' => $profil,
                'jours_par_semaine' => $jours,
                'du' => $lundi->modify(\sprintf('+%d weeks', $debut))->format('Y-m-d'),
                'au' => $lundi->modify(\sprintf('+%d weeks', $fin))->modify('+4 days')->format('Y-m-d'),
                'certitude' => $certitude,
                'declare_par' => $declarant,
                'declare_le' => $maintenant->format('Y-m-d\TH:i:sP'),
            ]);
        }
    }
}
