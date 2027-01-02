<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013, US-060

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\PointHebdoNouveau\PointHebdoPreRempli;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\RisqueSuivi;
use App\Projet\Domain\Statut;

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
                '403' => new Response('Projet visible mais profil sans droit de saisie (le directeur) : problème RFC 9457.'),
                '404' => new Response('Projet inconnu ou hors du périmètre de la personne connectée (même réponse) : problème RFC 9457.'),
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
     * @param array{synthese: ?string, statutGlobal: ?string, cotations: ?list<array{axe: string, niveau: string, tendance: string}>, confianceJalon: ?int, dateJalon: ?string} $valeurs reprises de la semaine précédente (null au premier point)
     * @param ?string                                                                                        $statutImpose `rouge` quand le seuil critique est franchi : le statut affiché sera rouge quoi qu'il soit saisi
     * @param ?array{id: string, libelle: string, datePrevue: string, datePrecedente: ?string} $jalon prochain jalon (absent : pas de jalon à venir)
     * @param ?string $confianceMotif pourquoi la confiance est désactivée (absent quand elle est active)
     * @param list<array{id: string, libelle: string, gravite: string, action: string, responsable: string, echeance: string, joursDeRetard: int}> $risquesEchus risques ouverts dont l'action est échue, les plus anciens d'abord (bandeau en tête du point)
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $semaine,
        public array $chiffres,
        public ?array $precedent,
        public ?array $pointExistant,
        public array $valeurs,
        public ?string $statutImpose,
        public ?array $jalon,
        public bool $confianceActive,
        public ?string $confianceMotif,
        public array $risquesEchus = [],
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
            [
                'synthese' => $nouveau->synthese,
                'statutGlobal' => $nouveau->statutGlobal?->value,
                'confianceJalon' => $nouveau->confiance,
                'dateJalon' => $nouveau->jalon?->datePrevue->format('Y-m-d'),
                'cotations' => null === $nouveau->cotations ? null : array_map(static fn(Cotation $c): array => ['axe' => $c->axe->value, 'niveau' => $c->niveau->value, 'tendance' => $c->tendance->value], $nouveau->cotations->toutes()),
            ],
            $nouveau->seuilCritique ? Statut::Rouge->value : null,
            null === $nouveau->jalon ? null : ['id' => $nouveau->jalon->id, 'libelle' => $nouveau->jalon->libelle, 'datePrevue' => $nouveau->jalon->datePrevue->format('Y-m-d'), 'datePrecedente' => $nouveau->jalon->datePrecedente?->format('Y-m-d')],
            null !== $nouveau->jalon,
            null === $nouveau->jalon ? 'aucun jalon à venir' : null,
            array_map(static fn(RisqueSuivi $s): array => ['id' => $s->risque->id, 'libelle' => $s->risque->libelle, 'gravite' => $s->risque->gravite->value, 'action' => $s->risque->action, 'responsable' => $s->risque->responsable, 'echeance' => $s->risque->echeance->format('Y-m-d'), 'joursDeRetard' => $s->joursDeRetard ?? 0], $nouveau->risquesEchus),
        );
    }
}
