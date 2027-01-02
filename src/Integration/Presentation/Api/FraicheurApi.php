<?php

declare(strict_types=1);

// Story: US-023, US-068

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Shared\Application\FraicheurSource;

/** Date du dernier import appliqué de chaque source. Aucune donnée sensible : toute session ouverte (pas de droit particulier). */
#[ApiResource(
    uriTemplate: '/sources/fraicheur',
    shortName: 'FraicheurSource',
    operations: [
        new GetCollection(
            provider: FraicheurProvider::class,
            paginationEnabled: false,
            openapi: new Operation(
                summary: 'Fraîcheur des données : dernier import appliqué de chaque source',
                description: '`derniereImportLe` est la date du dernier import appliqué (un import rejeté ne compte pas), `null` avec `aucunImport` à vrai si la source n\'a jamais abouti. `ancienne` est vrai au-delà du seuil (2 jours, table `seuil`). `disponible` est faux quand le dernier import a échoué ou qu\'aucun import n\'a été appliqué depuis 48 heures ouvrées (table `seuil`) : `raison` vaut alors `import_en_echec`, `aucun_import_recent` ou `aucune_donnee`, et `derniereValeurConnue` garde la date de la dernière valeur, `null` si la source n\'a jamais livré de données.',
                responses: ['401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).')],
            ),
        ),
    ],
)]
final readonly class FraicheurApi
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $code,
        public string $libelle,
        public ?\DateTimeImmutable $derniereImportLe,
        public bool $ancienne,
        public bool $aucunImport,
        public bool $disponible,
        public ?\DateTimeImmutable $derniereValeurConnue,
        public ?string $raison,
    ) {}

    public static function depuis(FraicheurSource $source): self
    {
        return new self($source->code, $source->libelle, $source->derniereLe, $source->ancienne, $source->aucunImport(), $source->disponible, $source->derniereValeurConnue(), $source->raison?->value);
    }
}
