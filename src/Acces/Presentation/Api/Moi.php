<?php

declare(strict_types=1);

// Story: US-001, US-021, US-022

namespace App\Acces\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Acces\Domain\Theme;
use App\Acces\Domain\Utilisateur;
use Symfony\Component\Serializer\Attribute\SerializedName;

/** Profil de la personne connectée (GET /api/v1/moi). */
#[ApiResource(
    uriTemplate: '/moi',
    shortName: 'Moi',
    operations: [new Get(
        provider: MoiProvider::class,
        openapi: new Operation(
            summary: 'Profil de la personne connectée',
            responses: ['401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).')],
        ),
    )],
)]
final readonly class Moi
{
    public function __construct(
        public string $code,
        public string $nom,
        public string $role,
        public string $libelleRole,
        public string $theme,
        #[SerializedName('theme_graphiques')]
        public string $themeGraphiques,
    ) {}

    public static function depuis(Utilisateur $utilisateur, Theme $theme, Theme $themeGraphiques): self
    {
        return new self($utilisateur->code, $utilisateur->nom, $utilisateur->role->value, $utilisateur->role->libelle(), $theme->value, $themeGraphiques->value);
    }
}
