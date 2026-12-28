<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Put;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Integration\Application\CorrespondanceVue;

/** Correspondances saisies à la main entre la clé d'un outil source et l'identifiant interne. Droit IMPORTER (administrateur). */
#[ApiResource(
    uriTemplate: '/correspondances',
    shortName: 'Correspondance',
    operations: [
        new GetCollection(
            provider: CorrespondancesProvider::class,
            paginationEnabled: false,
            openapi: new Operation(
                summary: 'Les correspondances enregistrées, par type puis clé source',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '403' => new Response('Réservé à l\'administrateur : problème RFC 9457.'),
                ],
            ),
        ),
        new Put(
            read: false,
            deserialize: false,
            validate: false,
            processor: EnregistrerCorrespondanceProcessor::class,
            status: 200,
            openapi: new Operation(
                summary: 'Relie une clé source à un objet interne (crée ou corrige la correspondance)',
                description: 'Rejouer ensuite l\'import : les lignes reliées sont appliquées et leur anomalie passe « résolue ».',
                requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['source', 'type', 'cleSource', 'idInterne'],
                    'properties' => [
                        'source' => ['type' => 'string', 'example' => 'csv_everwin'],
                        'type' => ['type' => 'string', 'enum' => ['clients', 'collaborateurs', 'projets', 'lots']],
                        'cleSource' => ['type' => 'string', 'example' => 'C999'],
                        'idInterne' => ['type' => 'string', 'format' => 'uuid'],
                    ],
                ]]])),
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Réservé à l\'administrateur : problème RFC 9457.'),
                    '422' => new Response('Source, type ou clé invalides, ou identifiant interne inexistant : problème RFC 9457, rien n\'est écrit.'),
                ],
            ),
        ),
    ],
)]
final readonly class CorrespondanceApi
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $source,
        public string $type,
        public string $cleSource,
        public string $idInterne,
        public string $creePar,
        public \DateTimeImmutable $creeLe,
    ) {}

    public static function depuis(CorrespondanceVue $vue): self
    {
        return new self($vue->id, $vue->source, $vue->type, $vue->cleSource, $vue->idInterne, $vue->creePar, $vue->creeLe);
    }
}
