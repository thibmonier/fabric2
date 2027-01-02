<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\ProposerSynthese\PropositionSynthese;

/**
 * Proposition de synthèse du point en cours de saisie. Le point n'existe pas encore avant sa publication et ne se modifie plus ensuite :
 * la route est donc celle de la collection, pas celle d'un point. Rien n'est enregistré ; le chef de projet relit, modifie et publie.
 * Mêmes handler et même droit (PROJET_SAISIR_POINT_HEBDO) que l'écran.
 */
#[ApiResource(
    uriTemplate: '/projets/{projetId}/points-hebdo/synthese',
    shortName: 'SyntheseProposee',
    operations: [new Post(
        read: false,
        deserialize: false,
        validate: false,
        processor: ProposerSyntheseProcessor::class,
        uriVariables: ['projetId'],
        status: 200,
        openapi: new Operation(
            summary: 'Propose une synthèse du point en cours de saisie (proposition, à valider)',
            description: 'Envoie au fournisseur d\'IA les niveaux et tendances par axe et le texte libre (justification, notes) : les noms de personnes connues y sont remplacés par leur code et les suites de chiffres masquées ; un nom absent du référentiel n\'est pas détecté. Aucun projet, client ni coût n\'est envoyé. Plafond de vingt propositions par jour et par profil. Rien n\'est enregistré dans le point.',
            requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                'type' => 'object',
                'required' => ['statutGlobal', 'cotations'],
                'properties' => [
                    'statutGlobal' => ['type' => 'string', 'enum' => ['vert', 'orange', 'rouge']],
                    'justification' => ['type' => 'string', 'maxLength' => 2000],
                    'notes' => ['type' => 'string', 'maxLength' => 2000, 'description' => 'Notes de la semaine déjà saisies, pseudonymisées avant l\'envoi.'],
                    'cotations' => [
                        'type' => 'array',
                        'minItems' => 4,
                        'maxItems' => 4,
                        'items' => ['type' => 'object', 'required' => ['axe', 'niveau', 'tendance'], 'properties' => [
                            'axe' => ['type' => 'string', 'enum' => ['delais', 'perimetre_qualite', 'budget', 'relation_client']],
                            'niveau' => ['type' => 'string', 'enum' => ['vert', 'orange', 'rouge']],
                            'tendance' => ['type' => 'string', 'enum' => ['hausse', 'stable', 'baisse']],
                        ]],
                    ],
                ],
            ]]])),
            responses: [
                '200' => new Response('Proposition (`etat` = `proposition_a_valider`) : à relire et modifier avant de la copier dans la synthèse du point.'),
                '401' => new Response('Aucune session : problème RFC 9457.'),
                '403' => new Response('Projet visible mais profil sans droit de saisie (le directeur) : problème RFC 9457.'),
                '404' => new Response('Projet inconnu ou hors du périmètre de la personne connectée (même réponse) : problème RFC 9457.'),
                '422' => new Response('Champ ou corps invalide : problème RFC 9457 qui désigne le champ.'),
                '429' => new Response('Plafond de vingt propositions par jour atteint : aucun appel envoyé, problème RFC 9457.'),
                '502' => new Response('Le fournisseur d\'IA est indisponible ou a refusé la demande : problème RFC 9457, sans contenu ni clé.'),
                '503' => new Response('Fonction coupée (IA_ACTIVE différent de 1) : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class SyntheseApi
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $projetId,
        public string $etat,
        public string $libelle,
        public string $texte,
    ) {}

    public static function depuis(string $projetId, PropositionSynthese $proposition): self
    {
        return new self($projetId, PropositionSynthese::ETAT, 'Proposition, à valider', $proposition->texte);
    }
}
