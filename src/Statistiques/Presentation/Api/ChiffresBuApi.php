<?php

declare(strict_types=1);

// Story: US-020, US-051

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\Response;
use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Application\ChiffresBu\ChiffresBu;
use App\Statistiques\Application\ChiffresBu\Operande;
use App\Statistiques\Application\ChiffresBu\PointChiffre;

/**
 * Chiffres de pilotage de la BU d'un mois (mois en cours « à date » par défaut) : TACE, intercontrat, congés, CA produit, marge, TJM réalisé, carnet et facturation,
 * chacun avec sa formule, sa cible (quand elle existe), son niveau face à la cible, la fraîcheur de sa source et sa tendance sur six mois.
 * Mêmes handler et droit (BuVoter : directeur et administrateur) que le bloc de l'accueil. Marge et CA produit sont masqués selon le masquage des coûts (valeur nulle et motif).
 * `sousLigne` (facturation du mois, intercontrat) donne la phrase affichée sous la valeur et ses mesures : `prevuDuMois` et `pourcentageADate` (facturé ÷ prévu), ou `personnesSansMission` ;
 * nulle quand la donnée manque (aucune échéance prévue : texte « Aucune échéance prévue » et mesures nulles). Jamais un zéro inventé.
 * `repli` (AAAA-MM) n'est renseigné que sans paramètre `mois`, quand le mois courant n'a encore aucun temps saisi : `mois` donne alors le dernier mois qui en a, et `repli` le mois courant sans temps.
 * Un chiffre sans donnée importée a une valeur nulle et `disponible` faux : jamais un zéro inventé. Montants en euros, taux en pourcentage, deux décimales.
 */
#[ApiResource(
    uriTemplate: '/bu/chiffres',
    shortName: 'ChiffresBu',
    operations: [new Get(
        provider: ChiffresBuProvider::class,
        openapi: new Operation(
            summary: 'Chiffres de pilotage de la BU du mois et leur tendance sur six mois',
            parameters: [new Parameter('mois', 'query', 'Mois évalué, AAAA-MM, pas dans le futur (mois en cours par défaut).', false, schema: ['type' => 'string', 'pattern' => '^\d{4}-(0[1-9]|1[0-2])$'])],
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Réservé au directeur de projets et à l\'administrateur : problème RFC 9457.'),
                '422' => new Response('Mois mal formé ou dans le futur : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class ChiffresBuApi
{
    /** @param list<array<string, mixed>> $chiffres */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $mois,
        public string $fin,
        public int $joursOuvresEcoules,
        public int $joursOuvresDuMois,
        public int $effectif,
        public array $chiffres,
        public ?string $repli = null,
    ) {}

    public static function depuis(ChiffresBu $chiffres): self
    {
        return new self('chiffres-bu', $chiffres->mois, $chiffres->fin->format('Y-m-d'), $chiffres->joursOuvresEcoules, $chiffres->joursOuvresDuMois, $chiffres->effectif, array_map(self::chiffre(...), $chiffres->chiffres), $chiffres->repli);
    }

    /** @return array<string, mixed> */
    private static function chiffre(ChiffreBu $chiffre): array
    {
        return [
            'code' => $chiffre->code,
            'libelle' => $chiffre->libelle,
            'unite' => $chiffre->unite,
            'formule' => $chiffre->formule,
            'valeur' => $chiffre->valeur?->enTexte(),
            'cible' => null === $chiffre->cibleMin && null === $chiffre->cibleMax ? null : ['min' => $chiffre->cibleMin?->enTexte(), 'max' => $chiffre->cibleMax?->enTexte()],
            'niveau' => $chiffre->niveau?->value,
            'niveauLibelle' => $chiffre->niveau?->libelle(),
            'disponible' => $chiffre->disponible(),
            'masque' => $chiffre->masque,
            'fraicheur' => $chiffre->fraicheur?->format('c'),
            'operandes' => array_map(static fn(Operande $o): array => ['libelle' => $o->libelle, 'valeur' => $o->valeur?->enTexte(), 'unite' => $o->unite], $chiffre->operandes),
            'sousLigne' => null === $chiffre->sousLigne ? null : ['texte' => $chiffre->sousLigne->texte, 'mesures' => $chiffre->sousLigne->mesures],
            'tendance' => array_map(static fn(PointChiffre $p): array => ['mois' => $p->mois, 'valeur' => $p->valeur?->enTexte()], $chiffre->tendance),
        ];
    }
}
