<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\FilNotes\NoteVue;
use App\Projet\Domain\Note;

/**
 * Fil de notes d'un projet : note, décision ou action, datée et attribuée, non modifiable après publication. Mêmes handlers et
 * mêmes droits (ProjetVoter) que le composant FilNotes de la fiche projet : le chef de projet sur ses projets, le directeur sur tous.
 */
#[ApiResource(
    uriTemplate: '/projets/{projetId}/notes',
    shortName: 'Note',
    operations: [
        new GetCollection(
            provider: NotesProvider::class,
            paginationEnabled: false,
            uriVariables: ['projetId'],
            openapi: new Operation(
                summary: 'Fil de notes du projet, la plus récente en premier',
                parameters: [
                    new Parameter('q', 'query', 'Mots à trouver dans le contenu (recherche plein texte française, sans casse).', false, schema: ['type' => 'string']),
                    new Parameter('type', 'query', 'Ne liste que ce type de note.', false, schema: ['type' => 'string', 'enum' => ['note', 'decision', 'action']]),
                ],
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '403' => new Response('Projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                    '404' => new Response('Projet inconnu : problème RFC 9457.'),
                    '422' => new Response('Type de filtre inconnu : problème RFC 9457 qui désigne le champ.'),
                ],
            ),
        ),
        new Post(
            read: false,
            deserialize: false,
            validate: false,
            processor: AjouterNoteProcessor::class,
            uriVariables: ['projetId'],
            status: 201,
            openapi: new Operation(
                summary: 'Publie une note, une décision ou une action (non modifiable ensuite)',
                description: 'Le contenu n\'est jamais journalisé. Le responsable et l\'échéance ne valent que pour une action.',
                requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['type', 'contenu'],
                    'properties' => [
                        'type' => ['type' => 'string', 'enum' => ['note', 'decision', 'action']],
                        'contenu' => ['type' => 'string', 'maxLength' => 2000],
                        'responsable' => ['type' => 'string', 'example' => 'camille-cp', 'description' => 'Code de la personne responsable (action seulement).'],
                        'echeance' => ['type' => 'string', 'format' => 'date', 'example' => '2027-01-14', 'description' => 'Échéance facultative (action seulement).'],
                    ],
                ]]])),
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Projet qui n\'est pas dans le périmètre de la personne connectée (chef de projet d\'un autre projet, administrateur) : problème RFC 9457.'),
                    '404' => new Response('Projet inconnu : problème RFC 9457.'),
                    '422' => new Response('Contenu vide ou trop long, type ou échéance invalide, corps invalide : problème RFC 9457 qui désigne chaque champ, rien n\'est écrit.'),
                ],
            ),
        ),
    ],
)]
final readonly class NoteApi
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $projetId,
        public string $type,
        public string $contenu,
        public string $auteur,
        public \DateTimeImmutable $creeLe,
        public ?string $responsable,
        public ?string $echeance,
        public ?int $echueDepuisJours,
    ) {}

    public static function depuis(Note $note, ?int $echueDepuisJours = null): self
    {
        return new self($note->id, $note->projetId, $note->type->value, $note->contenu, $note->auteur, $note->creeLe, $note->responsable, $note->echeance?->format('Y-m-d'), $echueDepuisJours);
    }

    public static function depuisVue(NoteVue $vue): self
    {
        return self::depuis($vue->note, $vue->echueDepuisJours);
    }
}
