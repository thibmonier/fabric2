<?php

declare(strict_types=1);

// Story: US-006, US-008

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\Echeancier\Echeancier;
use App\Statistiques\Application\EcartMargeIndicateur;
use App\Statistiques\Application\IndicateurCalcule;
use App\Statistiques\Application\IndicateursProjet;

/**
 * Vendu, consommé, reste à faire, atterrissage, dérive, avancement et marges d'un projet, avec la formule et les termes de chaque
 * calcul (mêmes valeurs que la fiche projet). Une valeur nulle est « non calculée » : jamais un zéro trompeur.
 * Marges (US-008) : `statut` vaut calcule, non_calculable ou masque ; masquée, une marge n'a ni valeur ni terme et dit `raison` (le masquage a lieu
 * dans la requête des indicateurs, avant cette sérialisation).
 */
#[ApiResource(
    uriTemplate: '/projets/{id}/indicateurs',
    shortName: 'IndicateursProjet',
    operations: [new Get(
        provider: IndicateursProvider::class,
        openapi: new Operation(
            summary: 'Indicateurs d\'un projet : valeurs, formule et termes (jours ; euros ; marges, masquées si elles révèlent un coût individuel)',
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
     * @param array{vendue: array<string, mixed>, aTerminaison: array<string, mixed>, ecart: array<string, mixed>} $marges
     * @param array{euros?: ?string, partContrat?: ?string, raison?: ?string} $facture facturé et encaissé de l'échéancier, sa part du contrat ; masqués comme la marge (US-008)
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
        public array $marges,
        public array $facture = [],
    ) {}

    public static function depuis(IndicateursProjet $i, ?Echeancier $echeancier = null): self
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
            ['vendue' => self::marge($i->margeVendue), 'aTerminaison' => self::marge($i->margeATerminaison) + ['montant' => $i->margeATerminaison->montant], 'ecart' => self::ecart($i->ecartMarge)],
            self::facture($i, $echeancier),
        );
    }

    /**
     * Montant facturé (facturé et encaissé) et sa part du contrat ; nuls sans échéance, `raison` dit le masquage (US-008) : jamais un zéro.
     *
     * @return array{euros: ?string, partContrat: ?string, raison: ?string}
     */
    private static function facture(IndicateursProjet $i, ?Echeancier $echeancier): array
    {
        return [
            'euros' => $echeancier?->montantFacture,
            'partContrat' => $echeancier?->partDuContrat($i->venduEuros),
            'raison' => $echeancier?->raisonMasquage,
        ];
    }

    /** @return array{jours: ?string, formule: string, termes: array<string, ?string>} */
    private static function calcul(IndicateurCalcule $calcul): array
    {
        return ['jours' => $calcul->valeur, 'formule' => $calcul->formule, 'termes' => $calcul->termes];
    }

    /** @return array{pourcentage: ?string, statut: string, raison: ?string, formule: string, termes: array<string, ?string>} */
    private static function marge(IndicateurCalcule $marge): array
    {
        return ['pourcentage' => $marge->valeur, 'statut' => $marge->statut()->value, 'raison' => $marge->raisonMasquage, 'formule' => $marge->formule, 'termes' => $marge->termes];
    }

    /** @return array{points: ?string, statut: string, libelle: string} */
    private static function ecart(EcartMargeIndicateur $ecart): array
    {
        return ['points' => $ecart->points, 'statut' => $ecart->statut, 'libelle' => $ecart->libelle];
    }
}
