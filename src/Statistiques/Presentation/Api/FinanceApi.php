<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\Response;
use App\Statistiques\Application\ConsulterFinance\Finance;
use App\Statistiques\Application\ConsulterFinance\LigneFinance;
use App\Statistiques\Domain\EcheanceAEmettre;
use App\Statistiques\Domain\MoisFinance;
use App\Statistiques\Domain\PartClient;
use App\Statistiques\Domain\Quantite;

/**
 * Écran Finance du directeur : CA produit du mois face à sa cible, marge à terminaison et vendue, carnet, reste à facturer et facturation d'avance, retard de facturation,
 * CA produit et échéancier (facturé, à facturer) de chaque mois de la période, le tableau par projet trié par marge perdue, les factures à émettre (cinq premières échéances non facturées par date,
 * nombre et total de toutes) et le poids des clients (cinq premiers par part du montant des contrats actifs). Ces deux blocs sont des montants de vente : ils ne sont pas masqués avec les coûts.
 * Coûts masqués : le CA produit l'est aussi (`caProduit`, `niveauCa`, `cible`, `resteAFacturer`, `avance`, `mois[].caProduit`, `projets[].produit|resteAFacturer|avance`), nuls avec le motif `masque`.
 * Mêmes handler et droit (BuVoter : directeur et administrateur) que l'écran. Coûts masqués : `masque` donne le motif et les marges, écarts et marges perdues sont nuls partout.
 * `projetsSousMarge` : les projets du tableau sous leur marge vendue, du plus grand montant perdu au plus petit (même ligne que `projets`) ; nul avec les coûts masqués.
 * Une valeur sans donnée est nulle, jamais un zéro inventé. Montants en euros, marges en pourcentage, deux décimales.
 */
#[ApiResource(
    uriTemplate: '/bu/finance',
    shortName: 'Finance',
    operations: [new Get(
        provider: FinanceProvider::class,
        openapi: new Operation(
            summary: 'Écran Finance : CA produit, marges, carnet, facturation et détail par projet',
            parameters: [
                new Parameter('periode', 'query', 'Période : 12_mois (défaut), annee ou trimestre.', false, schema: ['type' => 'string', 'enum' => ['12_mois', 'annee', 'trimestre']]),
                new Parameter('client', 'query', 'Identifiant d\'un client.', false, schema: ['type' => 'string', 'format' => 'uuid']),
                new Parameter('type', 'query', 'Type de projet : forfait ou regie.', false, schema: ['type' => 'string', 'enum' => ['forfait', 'regie']]),
                new Parameter('chefProjet', 'query', 'Code d\'un chef de projet.', false, schema: ['type' => 'string']),
            ],
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Réservé au directeur de projets et à l\'administrateur : problème RFC 9457.'),
                '422' => new Response('Période, client, type ou chef de projet hors des valeurs admises : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class FinanceApi
{
    /**
     * @param array{min: ?string, max: ?string}|null                                                                                    $cible
     * @param array{echeances: int, montant: ?string, projet: ?string, libelle: ?string, jours: int}                                  $retard
     * @param list<array{mois: string, caProduit: ?string, facture: ?string, aFacturer: ?string}>                                     $mois
     * @param list<array<string, ?string>>                                                                                              $projets
     * @param list<array<string, ?string>>|null                                                                                         $projetsSousMarge
     * @param array{nombre: int, total: ?string, echeances: list<array{projet: string, date: string, montant: string, joursRetard: int}>} $aEmettre
     * @param array{nombre: int, partCumulee: int, clients: list<array{nom: string, montant: string, pourcent: int}>}                  $poidsClients
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $periode,
        public ?string $client,
        public ?string $type,
        public ?string $chefProjet,
        public ?string $masque,
        public ?array $cible,
        public ?string $caProduit,
        public ?string $niveauCa,
        public ?string $margeATerminaison,
        public ?string $margeVendue,
        public ?string $carnet,
        public ?string $joursSignes,
        public ?string $resteAFacturer,
        public ?string $avance,
        public array $retard,
        public array $mois,
        public array $projets,
        public ?string $margePerdueTotale,
        public array $aEmettre,
        public array $poidsClients,
        public ?array $projetsSousMarge = null,
    ) {}

    public static function depuis(Finance $f): self
    {
        $cible = null === $f->cibleMin && null === $f->cibleMax ? null : ['min' => $f->cibleMin?->enTexte(), 'max' => $f->cibleMax?->enTexte()];

        return new self(
            'finance',
            $f->filtres->periode->value,
            $f->filtres->client,
            $f->filtres->type,
            $f->filtres->chefProjet,
            $f->masque,
            $cible,
            $f->caProduit?->enTexte(),
            $f->niveauCa?->value,
            $f->margeATerminaison?->enTexte(),
            $f->margeVendue?->enTexte(),
            $f->carnet?->enTexte(),
            $f->joursSignes?->enTexte(),
            $f->resteAFacturer?->enTexte(),
            $f->avance?->enTexte(),
            ['echeances' => $f->retard->echeances, 'montant' => $f->retard->montant?->enTexte(), 'projet' => $f->retard->projet, 'libelle' => $f->retard->libelle, 'jours' => $f->retard->jours],
            array_map(self::mois(...), $f->mois),
            array_map(self::projet(...), $f->lignes),
            $f->margePerdueTotale?->enTexte(),
            [
                'nombre' => $f->aEmettre->nombre,
                'total' => $f->aEmettre->total?->enTexte(),
                'echeances' => array_map(static fn(EcheanceAEmettre $e): array => ['projet' => $e->projet, 'date' => $e->date->format('Y-m-d'), 'montant' => $e->montant->enTexte(), 'joursRetard' => $e->joursRetard], $f->aEmettre->echeances),
            ],
            [
                'nombre' => $f->poids->nombre,
                'partCumulee' => $f->poids->partCumulee,
                'clients' => array_map(static fn(PartClient $c): array => ['nom' => $c->nom, 'montant' => $c->montant->enTexte(), 'pourcent' => $c->pourcent], $f->poids->lignes),
            ],
            null === $f->projetsSousMarge ? null : array_map(self::projet(...), $f->projetsSousMarge),
        );
    }

    /** @return array{mois: string, caProduit: ?string, facture: ?string, aFacturer: ?string} */
    private static function mois(MoisFinance $m): array
    {
        return ['mois' => $m->periode->cle(), 'caProduit' => $m->caProduit()?->enTexte(), 'facture' => $m->facture?->enTexte(), 'aFacturer' => $m->aFacturer?->enTexte()];
    }

    /** @return array<string, ?string> */
    private static function projet(LigneFinance $l): array
    {
        $texte = static fn(?Quantite $q): ?string => $q?->enTexte();

        return [
            'id' => $l->id, 'nom' => $l->nom, 'client' => $l->client, 'contrat' => $l->montant->enTexte(),
            'produit' => $texte($l->produit), 'facture' => $texte($l->facture), 'resteAFacturer' => $texte($l->resteAFacturer), 'avance' => $texte($l->avance),
            'margeVendue' => $texte($l->margeVendue), 'margeATerminaison' => $texte($l->margeATerminaison), 'ecartPoints' => $texte($l->ecartPoints),
            'margePerdue' => $texte($l->margePerdue), 'statut' => $l->statut?->value,
        ];
    }
}
