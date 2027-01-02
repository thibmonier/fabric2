<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\Response;
use App\Integration\Application\ConsulterEcartsSources\EcartsSources;
use App\Integration\Application\ConsulterEcartsSources\LigneEcart;

/**
 * Écarts entre Float (planifié ferme) et Everwin (temps saisis) sur les 8 dernières semaines passées, au-delà de la tolérance (`tolerance`, en jours, table `seuil`).
 * Deux listes : `planifiesSansTemps` (Float planifie plus que le temps saisi) et `tempsSansAffectation` (du temps saisi que Float ne planifie pas), une ligne par personne, projet et semaine (son lundi).
 * `floatLe` et `everwinLe` : dernier import appliqué de chaque source, nul si aucun. Mêmes handler et droit (directeur et administrateur ; le chef de projet reçoit 404) que l'écran « Écarts entre sources ».
 */
#[ApiResource(
    uriTemplate: '/integration/ecarts',
    shortName: 'EcartsSources',
    operations: [new Get(
        provider: EcartsSourcesProvider::class,
        openapi: new Operation(
            summary: 'Écarts entre les sources : planifié sans temps et temps sans affectation',
            parameters: [
                new Parameter('projet', 'query', 'Identifiant d\'un projet.', false, schema: ['type' => 'string', 'format' => 'uuid']),
                new Parameter('semaine', 'query', 'Lundi de l\'une des 8 dernières semaines passées (aaaa-mm-jj).', false, schema: ['type' => 'string', 'format' => 'date']),
            ],
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '404' => new Response('Réservé au directeur et à l\'administrateur : le chef de projet reçoit un problème RFC 9457.'),
                '422' => new Response('Projet ou semaine hors de la liste admise : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class EcartsSourcesApi
{
    /**
     * @param list<array<string, string>> $planifiesSansTemps
     * @param list<array<string, string>> $tempsSansAffectation
     */
    public function __construct(
        #[\ApiPlatform\Metadata\ApiProperty(identifier: true)]
        public string $id,
        public string $tolerance,
        public string $du,
        public string $au,
        public bool $aucunEcart,
        public array $planifiesSansTemps,
        public array $tempsSansAffectation,
        public ?\DateTimeImmutable $floatLe,
        public ?\DateTimeImmutable $everwinLe,
    ) {}

    public static function depuis(EcartsSources $ecarts): self
    {
        return new self(
            'ecarts',
            self::jours($ecarts->tolerance),
            $ecarts->du->format('Y-m-d'),
            $ecarts->au->format('Y-m-d'),
            $ecarts->aucunEcart(),
            array_map(self::ligne(...), $ecarts->planifiesSansTemps),
            array_map(self::ligne(...), $ecarts->tempsSansAffectation),
            $ecarts->floatLe,
            $ecarts->everwinLe,
        );
    }

    /** @return array<string, string> */
    private static function ligne(LigneEcart $ligne): array
    {
        return [
            'personneId' => $ligne->personneId,
            'personne' => $ligne->personne,
            'projetId' => $ligne->projetId,
            'projet' => $ligne->projet,
            'semaine' => $ligne->semaine->format('Y-m-d'),
            'planifie' => self::jours($ligne->planifie),
            'saisi' => self::jours($ligne->saisi),
            'ecart' => self::jours($ligne->ecart()),
        ];
    }

    private static function jours(int $centiemes): string
    {
        return number_format($centiemes / 100, 2, '.', '');
    }
}
