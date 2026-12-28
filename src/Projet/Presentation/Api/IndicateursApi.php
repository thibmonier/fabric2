<?php

declare(strict_types=1);

// Story: US-006

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Statistiques\Application\IndicateurCalcule;
use App\Statistiques\Application\IndicateursProjet;

/**
 * Vendu, consommé, reste à faire, atterrissage, dérive et avancement d'un projet, avec la formule et les termes de chaque
 * calcul (mêmes valeurs que la fiche projet). Une valeur nulle est « non calculée » : jamais un zéro trompeur.
 */
#[ApiResource(
    uriTemplate: '/projets/{id}/indicateurs',
    shortName: 'IndicateursProjet',
    operations: [new Get(
        provider: IndicateursProvider::class,
        openapi: new Operation(
            summary: 'Indicateurs d\'un projet : valeurs, formule et termes (jours ; euros du vendu)',
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                '404' => new Response('Projet inconnu : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class IndicateursApi
{
    /**
     * @param array{au: string}                                                         $periode
     * @param array{jours: string, euros: ?string}                                      $vendu
     * @param array{jours: string}                                                      $consomme
     * @param array{jours: ?string, saisi: bool}                                        $resteAFaire
     * @param array{jours: ?string, formule: string, termes: array<string, ?string>}    $atterrissage
     * @param array{jours: ?string, pourcentage: ?string, formule: string, termes: array<string, ?string>} $derive
     * @param array{pourcentage: ?string, formule: string, termes: array<string, ?string>} $avancement
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public array $periode,
        public array $vendu,
        public array $consomme,
        public array $resteAFaire,
        public array $atterrissage,
        public array $derive,
        public array $avancement,
    ) {}

    public static function depuis(IndicateursProjet $i): self
    {
        return new self(
            $i->projetId,
            ['au' => $i->au->format('Y-m-d')],
            ['jours' => $i->venduJours, 'euros' => $i->venduEuros],
            ['jours' => $i->consommeJours],
            ['jours' => $i->resteAFaireJours, 'saisi' => null !== $i->resteAFaireJours],
            self::calcul($i->atterrissage),
            self::calcul($i->derive) + ['pourcentage' => $i->derivePourcentage],
            ['pourcentage' => $i->avancement->valeur, 'formule' => $i->avancement->formule, 'termes' => $i->avancement->termes],
        );
    }

    /** @return array{jours: ?string, formule: string, termes: array<string, ?string>} */
    private static function calcul(IndicateurCalcule $calcul): array
    {
        return ['jours' => $calcul->valeur, 'formule' => $calcul->formule, 'termes' => $calcul->termes];
    }
}
