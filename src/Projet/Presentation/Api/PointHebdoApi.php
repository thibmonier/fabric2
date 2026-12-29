<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Domain\PointHebdo;

/**
 * Points hebdomadaires d'un projet, le plus récent en premier. Un seul point par projet et par semaine (le lundi la désigne).
 * Mêmes handlers et mêmes droits (ProjetVoter) que l'écran : lecture pour qui voit le projet, saisie pour son chef de projet seul.
 */
#[ApiResource(
    uriTemplate: '/projets/{projetId}/points-hebdo',
    shortName: 'PointHebdo',
    operations: [
        new GetCollection(
            provider: PointHebdoProvider::class,
            paginationEnabled: false,
            uriVariables: ['projetId'],
            openapi: new Operation(
                summary: 'Points hebdomadaires du projet, le plus récent en premier',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '403' => new Response('Projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                    '404' => new Response('Projet inconnu : problème RFC 9457.'),
                ],
            ),
        ),
        new Post(
            read: false,
            deserialize: false,
            validate: false,
            processor: EnregistrerPointHebdoProcessor::class,
            uriVariables: ['projetId'],
            status: 201,
            openapi: new Operation(
                summary: 'Enregistre le point de la semaine du projet (chiffres importés figés à l\'enregistrement)',
                description: 'Les chiffres (consommé, reste à faire, atterrissage) sont relus côté serveur, jamais reçus. Un second point de la même semaine est refusé (409) : le point existant est cité.',
                requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                    'type' => 'object',
                    'properties' => [
                        'synthese' => ['type' => 'string', 'maxLength' => 2000, 'description' => 'Note de la semaine.'],
                    ],
                ]]])),
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Projet qui n\'est pas celui de la personne connectée, ou profil sans droit de saisie : problème RFC 9457.'),
                    '404' => new Response('Projet inconnu : problème RFC 9457.'),
                    '409' => new Response('Un point existe déjà pour la semaine : problème RFC 9457 qui cite le point existant, rien n\'est écrit.'),
                    '422' => new Response('Champ invalide ou corps invalide : problème RFC 9457 qui désigne le champ, rien n\'est écrit.'),
                ],
            ),
        ),
    ],
)]
final readonly class PointHebdoApi
{
    /** @param array{consomme: ?string, resteAFaire: ?string, atterrissage: ?string} $chiffres jours figés à l'enregistrement */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $projetId,
        public string $semaine,
        public ?string $synthese,
        public array $chiffres,
        public string $saisiPar,
        public \DateTimeImmutable $saisiLe,
    ) {}

    public static function depuis(PointHebdo $point): self
    {
        return new self(
            $point->id,
            $point->projetId,
            $point->semaine->format('Y-m-d'),
            $point->synthese,
            ['consomme' => $point->consommeJours, 'resteAFaire' => $point->resteAFaireJours, 'atterrissage' => $point->atterrissageJours],
            $point->saisiPar,
            $point->saisiLe,
        );
    }
}
