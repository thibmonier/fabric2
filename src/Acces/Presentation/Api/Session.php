<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;

/**
 * Session de la personne connectée. L'ouverture par profil simulé est réservée aux environnements dev, demo et test :
 * l'authenticator ne la traite pas en production, et le processeur répond alors 404 (CA-4).
 */
#[ApiResource(
    uriTemplate: '/session',
    shortName: 'Session',
    operations: [
        new Post(
            status: 201,
            input: ProfilChoisi::class,
            output: Moi::class,
            processor: OuvrirSessionProcessor::class,
            openapi: new Operation(
                summary: 'Ouvre une session avec un profil simulé (hors production)',
                responses: [
                    '401' => new Response('Profil inconnu : problème RFC 9457 (application/problem+json).'),
                    '404' => new Response('Environnement de production : l\'opération n\'existe pas.'),
                ],
            ),
        ),
        new Delete(
            status: 204,
            read: false,
            output: false,
            processor: FermerSessionProcessor::class,
            openapi: new Operation(
                summary: 'Ferme la session et invalide le cookie',
                responses: ['401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).')],
            ),
        ),
    ],
)]
final class Session {}
