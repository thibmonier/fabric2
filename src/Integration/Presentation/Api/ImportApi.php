<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Integration\Application\AnomalieVue;
use App\Integration\Application\SuiviImport;

/** Import de données au format commun : dépôt multipart (202, traitement en tâche de fond) puis suivi. Droit IMPORTER. */
#[ApiResource(
    uriTemplate: '/imports',
    shortName: 'Import',
    operations: [
        new Post(
            status: 202,
            deserialize: false,
            validate: false,
            inputFormats: ['multipart' => ['multipart/form-data']],
            processor: DeposerImportProcessor::class,
            openapi: new Operation(
                summary: 'Dépose un fichier CSV au format commun',
                description: 'Traité en tâche de fond : suivre l\'avancement avec GET /api/v1/imports/{id}. Redéposer le même fichier rejoue l\'import : appliqué sans anomalie ouverte, il passe « deja_applique » sans rien écrire ; sinon il est retraité (anomalies corrigées par une correspondance).',
                requestBody: new RequestBody(content: new \ArrayObject(['multipart/form-data' => ['schema' => [
                    'type' => 'object',
                    'required' => ['source', 'type', 'fichier'],
                    'properties' => [
                        'source' => ['type' => 'string', 'example' => 'csv_everwin'],
                        'type' => ['type' => 'string', 'enum' => ['clients', 'collaborateurs', 'projets', 'lots', 'temps']],
                        'fichier' => ['type' => 'string', 'format' => 'binary', 'description' => 'CSV UTF-8, séparateur « ; », 10 Mo au plus'],
                    ],
                ]]])),
                responses: [
                    '403' => new Response('Réservé à l\'administrateur : problème RFC 9457 (application/problem+json).'),
                    '409' => new Response('Un import est déjà en cours pour cette source : problème RFC 9457, rien n\'est écrit.'),
                    '422' => new Response('Fichier invalide (en-têtes manquants, plus de 10 Mo, pas un CSV) ou source inconnue : problème RFC 9457, rien n\'est écrit.'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/imports/float',
            status: 202,
            read: false,
            deserialize: false,
            validate: false,
            processor: LancerImportFloatProcessor::class,
            openapi: new Operation(
                summary: 'Lance l\'import des affectations depuis Float (lecture seule)',
                description: 'Même import que celui de 06:00 et de la commande app:importer-float, traité en tâche de fond : suivre avec GET /api/v1/imports/{id}. Sans corps de requête. Réservé à l\'administrateur.',
                responses: [
                    '403' => new Response('Réservé à l\'administrateur : problème RFC 9457.'),
                    '409' => new Response('Un import Float est déjà en cours : problème RFC 9457.'),
                ],
            ),
        ),
        new Get(
            uriTemplate: '/imports/{id}',
            provider: ImportProvider::class,
            openapi: new Operation(
                summary: 'Suivi d\'un import : statut, nombre de lignes et anomalies',
                responses: [
                    '403' => new Response('Réservé à l\'administrateur : problème RFC 9457.'),
                    '404' => new Response('Import inconnu : problème RFC 9457.'),
                ],
            ),
        ),
    ],
)]
final readonly class ImportApi
{
    /** @param list<AnomalieVue> $anomalies les 200 premières, triées par ligne */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $source,
        public string $type,
        public string $statut,
        public string $libelleStatut,
        public bool $termine,
        public int $lignes,
        public int $nombreAnomalies,
        public array $anomalies,
        public \DateTimeImmutable $recuLe,
        public ?\DateTimeImmutable $appliqueLe,
        public string $suivi,
    ) {}

    public static function depuis(SuiviImport $suivi): self
    {
        return new self(
            $suivi->id,
            $suivi->source,
            $suivi->type,
            $suivi->statut,
            $suivi->libelleStatut,
            $suivi->termine,
            $suivi->lignes,
            $suivi->nombreAnomalies,
            $suivi->anomalies,
            $suivi->recuLe,
            $suivi->appliqueLe,
            '/api/v1/imports/' . $suivi->id,
        );
    }
}
