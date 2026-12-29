<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\PointHebdoNouveau\PointHebdoPreRempli;

/**
 * Le point à ouvrir cette semaine : chiffres importés du jour, point de la semaine précédente (absent au premier point),
 * point déjà enregistré cette semaine (à proposer à la place d'un doublon) et valeurs reprises dans le formulaire.
 * Mêmes handlers et mêmes droits (ProjetVoter) que l'écran : saisie réservée au chef de projet du projet.
 */
#[ApiResource(
    uriTemplate: '/projets/{id}/points-hebdo/nouveau',
    shortName: 'PointHebdoNouveau',
    operations: [new Get(
        provider: PointHebdoNouveauProvider::class,
        openapi: new Operation(
            summary: 'Point hebdomadaire à ouvrir : chiffres importés et valeurs de la semaine précédente reprises',
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Projet qui n\'est pas celui de la personne connectée, ou profil sans droit de saisie : problème RFC 9457.'),
                '404' => new Response('Projet inconnu : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class PointHebdoNouveauApi
{
    /**
     * @param array{consomme: string, resteAFaire: ?string, atterrissage: ?string}                           $chiffres jours, null = non calculé
     * @param ?array{id: string, semaine: string, synthese: ?string}                                         $precedent
     * @param ?array{id: string, semaine: string}                                                            $pointExistant
     * @param array{synthese: ?string}                                                                       $valeurs
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $semaine,
        public array $chiffres,
        public ?array $precedent,
        public ?array $pointExistant,
        public array $valeurs,
    ) {}

    public static function depuis(PointHebdoPreRempli $nouveau): self
    {
        $precedent = $nouveau->precedent;
        $existant = $nouveau->existant;

        return new self(
            $nouveau->projetId,
            $nouveau->semaine->format('Y-m-d'),
            ['consomme' => $nouveau->chiffres->consomme, 'resteAFaire' => $nouveau->chiffres->resteAFaire, 'atterrissage' => $nouveau->chiffres->atterrissage],
            null === $precedent ? null : ['id' => $precedent->id, 'semaine' => $precedent->semaine->format('Y-m-d'), 'synthese' => $precedent->synthese],
            null === $existant ? null : ['id' => $existant->id, 'semaine' => $existant->semaine->format('Y-m-d')],
            ['synthese' => $nouveau->synthese],
        );
    }
}
