<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueSuivi;

/**
 * Risque majeur d'un projet (au plus trois ouverts) : libellé, gravité, une action, son responsable, son échéance.
 * Mêmes handlers et mêmes droits (ProjetVoter) que l'écran : le chef de projet du projet gère, le directeur lit.
 */
#[ApiResource(
    shortName: 'Risque',
    operations: [
        new GetCollection(
            uriTemplate: '/projets/{projetId}/risques',
            provider: RisquesProvider::class,
            paginationEnabled: false,
            uriVariables: ['projetId'],
            openapi: new Operation(
                summary: 'Risques ouverts du projet, échéance la plus proche d\'abord, avec les jours de retard de leur action',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '404' => new Response('Projet inconnu ou hors du périmètre de la personne connectée (même réponse) : problème RFC 9457.'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/projets/{projetId}/risques',
            read: false,
            deserialize: false,
            validate: false,
            processor: DeclarerRisqueProcessor::class,
            uriVariables: ['projetId'],
            status: 201,
            openapi: new Operation(
                summary: 'Déclare un risque majeur (chef de projet du projet seulement)',
                description: 'Au plus trois risques ouverts par projet : un risque clos ne compte plus.',
                requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['libelle', 'gravite', 'action', 'responsable', 'echeance'],
                    'properties' => [
                        'libelle' => ['type' => 'string', 'maxLength' => 200, 'example' => 'Dépendance à un prestataire unique'],
                        'gravite' => ['type' => 'string', 'enum' => ['faible', 'moyenne', 'elevee']],
                        'action' => ['type' => 'string', 'maxLength' => 500, 'example' => 'Sécuriser un second prestataire'],
                        'responsable' => ['type' => 'string', 'maxLength' => 100, 'example' => 'Camille'],
                        'echeance' => ['type' => 'string', 'format' => 'date', 'example' => '2027-01-29'],
                    ],
                ]]])),
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Projet visible mais non gérable par la personne connectée (le directeur) : problème RFC 9457.'),
                    '404' => new Response('Projet inconnu ou hors du périmètre (autre chef de projet, administrateur) : problème RFC 9457.'),
                    '415' => new Response('Content-Type différent de application/json : problème RFC 9457 ; rien n\'est écrit.'),
                    '422' => new Response('Un champ manquant ou invalide, ou trois risques déjà ouverts (« Trois risques majeurs au plus : clos ou modifie l\'un d\'eux ») : problème RFC 9457 dont le détail nomme chaque champ ; rien n\'est écrit.'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/projets/{projetId}/risques/{risqueId}/cloture',
            read: false,
            deserialize: false,
            validate: false,
            output: false,
            status: 204,
            processor: CloreRisqueProcessor::class,
            uriVariables: ['projetId', 'risqueId'],
            openapi: new Operation(
                summary: 'Clôt un risque : il sort de la liste, ne compte plus dans les trois et n\'apparaît plus en tête du point hebdomadaire',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Projet visible mais non gérable par la personne connectée (le directeur) : problème RFC 9457.'),
                    '404' => new Response('Projet hors du périmètre, ou projet ou risque inconnu (un risque d\'un autre projet est inconnu) : problème RFC 9457.'),
                ],
            ),
        ),
    ],
)]
final readonly class RisqueApi
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $projetId,
        public string $libelle,
        public string $gravite,
        public string $action,
        public string $responsable,
        public string $echeance,
        public string $statut,
        public string $creePar,
        public \DateTimeImmutable $creeLe,
        public bool $actionEchue = false,
        public ?int $joursDeRetard = null,
    ) {}

    public static function depuis(Risque $r): self
    {
        return new self($r->id, $r->projetId, $r->libelle, $r->gravite->value, $r->action, $r->responsable, $r->echeance->format('Y-m-d'), $r->statut->value, $r->creePar, $r->creeLe);
    }

    public static function depuisSuivi(RisqueSuivi $suivi): self
    {
        $r = $suivi->risque;

        return new self($r->id, $r->projetId, $r->libelle, $r->gravite->value, $r->action, $r->responsable, $r->echeance->format('Y-m-d'), $r->statut->value, $r->creePar, $r->creeLe, $suivi->estEchu(), $suivi->joursDeRetard);
    }
}
