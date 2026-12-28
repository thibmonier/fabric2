<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Put;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;

/** Préférences de la personne connectée (PUT /api/v1/moi/preferences). */
#[ApiResource(
    uriTemplate: '/moi/preferences',
    shortName: 'Preferences',
    operations: [new Put(
        read: false,
        deserialize: false,
        validate: false,
        processor: DefinirPreferencesProcessor::class,
        status: 200,
        openapi: new Operation(
            summary: 'Choisit le thème de l\'application (conservé d\'une session à l\'autre)',
            requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                'type' => 'object',
                'required' => ['theme'],
                'properties' => ['theme' => ['type' => 'string', 'enum' => ['clair', 'sombre']]],
            ]]])),
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '422' => new Response('Thème inconnu ou absent : problème RFC 9457, rien n\'est écrit.'),
            ],
        ),
    )],
)]
final readonly class Preferences
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $theme,
    ) {}
}
