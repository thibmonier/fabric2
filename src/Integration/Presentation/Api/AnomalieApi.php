<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Integration\Application\AnomalieVue;

/** Les anomalies d'un import (résolues comprises) : ce qu'il faut relier pour les corriger. Droit IMPORTER. */
#[ApiResource(
    uriTemplate: '/imports/{importId}/anomalies',
    shortName: 'Anomalie',
    uriVariables: ['importId' => new Link(fromClass: ImportApi::class)],
    operations: [
        new GetCollection(
            provider: AnomaliesProvider::class,
            paginationEnabled: false,
            openapi: new Operation(
                summary: 'Les anomalies d\'un import, par ligne (1 000 au plus)',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '403' => new Response('Réservé à l\'administrateur : problème RFC 9457.'),
                    '404' => new Response('Import inconnu : problème RFC 9457.'),
                ],
            ),
        ),
    ],
)]
final readonly class AnomalieApi
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $ligne,
        public string $type,
        public string $libelleType,
        public string $message,
        public bool $resolue,
        public ?string $typeObjetReference,
        public ?string $cleReference,
    ) {}

    public static function depuis(AnomalieVue $vue): self
    {
        return new self($vue->ligne, $vue->code, $vue->type, $vue->message, $vue->resolue, $vue->typeObjetReference, $vue->cleReference);
    }
}
