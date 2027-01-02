<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\Arbitrage\ArbitrageVue;
use App\Projet\Domain\Arbitrage;

/**
 * Demande d'arbitrage d'un chef de projet au directeur : une question, au moins deux options, une échéance souhaitée ; le directeur
 * choisit une option et répond. Mêmes handlers et mêmes droits (ProjetVoter) que les composants DemandeArbitrage et ReponseArbitrage.
 * Une demande dont l'échéance passe reste ouverte et porte `enRetard`.
 */
#[ApiResource(
    shortName: 'Arbitrage',
    operations: [
        new GetCollection(
            uriTemplate: '/projets/{projetId}/arbitrages',
            provider: ArbitragesProvider::class,
            paginationEnabled: false,
            uriVariables: ['projetId'],
            openapi: new Operation(
                summary: 'Demandes d\'arbitrage du projet (les retirées n\'y figurent plus), les ouvertes d\'abord',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '404' => new Response('Projet inconnu ou hors du périmètre de la personne connectée (même réponse) : problème RFC 9457.'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/projets/{projetId}/arbitrages',
            read: false,
            deserialize: false,
            validate: false,
            processor: DemanderArbitrageProcessor::class,
            uriVariables: ['projetId'],
            status: 201,
            openapi: new Operation(
                summary: 'Demande un arbitrage au directeur (chef de projet du projet seulement)',
                description: 'La demande est enregistrée « ouverte » et apparaît sur l\'accueil du directeur.',
                requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['cause', 'options', 'echeance'],
                    'properties' => [
                        'cause' => ['type' => 'string', 'maxLength' => 1000, 'description' => 'La question posée au directeur.'],
                        'options' => ['type' => 'array', 'minItems' => 2, 'items' => ['type' => 'string', 'maxLength' => 500], 'example' => ['Réduire le périmètre', 'Ajouter 40 jours']],
                        'echeance' => ['type' => 'string', 'format' => 'date', 'example' => '2027-02-05', 'description' => 'Échéance souhaitée de la décision.'],
                    ],
                ]]])),
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Projet visible mais profil sans droit de demande (le directeur) : problème RFC 9457.'),
                    '404' => new Response('Projet inconnu ou hors du périmètre de la personne connectée (même réponse) : problème RFC 9457.'),
                    '422' => new Response('Cause, options (au moins deux) ou échéance manquantes : problème RFC 9457 dont le détail nomme chaque champ manquant ; rien n\'est écrit.'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/arbitrages/{id}/reponse',
            read: false,
            deserialize: false,
            validate: false,
            processor: RepondreArbitrageProcessor::class,
            uriVariables: ['id'],
            status: 200,
            openapi: new Operation(
                summary: 'Tranche une demande : option retenue, commentaire facultatif (directeur seulement)',
                description: 'La demande passe « tranchée » avec la réponse, son auteur et la date.',
                requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['option'],
                    'properties' => [
                        'option' => ['type' => 'integer', 'minimum' => 1, 'example' => 1, 'description' => 'Rang de l\'option retenue, à partir de 1.'],
                        'commentaire' => ['type' => 'string', 'maxLength' => 1000],
                    ],
                ]]])),
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Profil autre que le directeur (chef de projet compris) : problème RFC 9457.'),
                    '404' => new Response('Demande inconnue ou d\'un projet hors du périmètre (même réponse) : problème RFC 9457.'),
                    '409' => new Response('Demande déjà tranchée ou retirée : problème RFC 9457.'),
                    '422' => new Response('Option absente ou hors des options de la demande : problème RFC 9457 qui désigne le champ.'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/arbitrages/{id}/retrait',
            read: false,
            deserialize: false,
            validate: false,
            processor: RetirerArbitrageProcessor::class,
            uriVariables: ['id'],
            status: 200,
            openapi: new Operation(
                summary: 'Retire une demande non tranchée (chef de projet du projet seulement)',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Demande visible mais retrait réservé au chef de projet responsable : problème RFC 9457.'),
                    '404' => new Response('Demande inconnue ou d\'un projet hors du périmètre (même réponse) : problème RFC 9457.'),
                    '409' => new Response('Demande déjà tranchée ou retirée : problème RFC 9457.'),
                ],
            ),
        ),
    ],
)]
final readonly class ArbitrageApi
{
    /** @param list<string> $options */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $projetId,
        public string $cause,
        public array $options,
        public string $echeance,
        public string $statut,
        public bool $enRetard,
        public string $demandePar,
        public \DateTimeImmutable $demandeLe,
        public ?int $optionRetenue,
        public ?string $reponse,
        public ?string $reponduPar,
        public ?\DateTimeImmutable $reponduLe,
    ) {}

    public static function depuis(Arbitrage $a, bool $enRetard = false): self
    {
        return new self($a->id, $a->projetId, $a->cause, $a->options, $a->echeance->format('Y-m-d'), $a->statut->value, $enRetard, $a->demandePar, $a->demandeLe, $a->optionRetenue, $a->reponse, $a->reponduPar, $a->reponduLe);
    }

    public static function depuisVue(ArbitrageVue $vue): self
    {
        return self::depuis($vue->arbitrage, $vue->enRetard);
    }
}
