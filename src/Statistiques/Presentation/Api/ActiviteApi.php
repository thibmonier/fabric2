<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\Response;
use App\Statistiques\Application\ActiviteQuatreSemaines\ActiviteQuatreSemaines;
use App\Statistiques\Application\ActiviteQuatreSemaines\SemaineActivite;

/**
 * Activité des personnes facturables sur les 4 semaines suivantes (1 à 12 avec `semaines`) : par semaine, effectifs ferme, provisoire,
 * en congés et sans mission, taux d'intercontrat en pourcentage et niveau (normal, orange, rouge). Effectifs seulement : ni nom ni motif d'absence.
 * Mêmes handler et droit (ActiviteVoter, directeur seul) que la carte « Staffing et ressources » de l'accueil.
 * Une semaine se désigne par son lundi ; le taux est null sans personne disponible.
 */
#[ApiResource(
    uriTemplate: '/bu/activite',
    shortName: 'ActiviteBu',
    operations: [new Get(
        provider: ActiviteProvider::class,
        openapi: new Operation(
            summary: 'Activité des personnes facturables sur les semaines suivantes et alertes d\'intercontrat',
            parameters: [new Parameter('semaines', 'query', 'Nombre de semaines à partir du lundi suivant, de 1 à 12 (4 par défaut).', false, schema: ['type' => 'integer', 'minimum' => 1, 'maximum' => 12, 'default' => 4])],
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Réservé au directeur de projets : problème RFC 9457.'),
                '422' => new Response('Nombre de semaines hors de 1 à 12 ou non numérique : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class ActiviteApi
{
    /**
     * @param array{orange: string, rouge: string}                                                                                                                            $seuils
     * @param list<array{debut: string, numero: int, ferme: int, provisoire: int, conges: int, sansMission: int, tauxIntercontrat: ?string, niveau: string}> $semaines
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $debut,
        public string $fin,
        public int $personnes,
        public array $seuils,
        public ?string $moyenneIntercontrat,
        public array $semaines,
    ) {}

    public static function depuis(ActiviteQuatreSemaines $activite): self
    {
        $premiere = $activite->semaines[0]->debut;
        $derniere = $activite->semaines[\count($activite->semaines) - 1]->debut;

        return new self(
            'activite',
            $premiere->format('Y-m-d'),
            $derniere->format('Y-m-d'),
            $activite->personnes,
            ['orange' => $activite->seuils->orange->enTexte(), 'rouge' => $activite->seuils->rouge->enTexte()],
            $activite->moyenne()?->pourcentage->enTexte(),
            array_map(static fn(SemaineActivite $s): array => [
                'debut' => $s->debut->format('Y-m-d'),
                'numero' => $s->numero,
                'ferme' => $s->ferme,
                'provisoire' => $s->provisoire,
                'conges' => $s->conges,
                'sansMission' => $s->sansMission,
                'tauxIntercontrat' => $s->taux?->pourcentage->enTexte(),
                'niveau' => $s->niveau->value,
            ], $activite->semaines),
        );
    }
}
