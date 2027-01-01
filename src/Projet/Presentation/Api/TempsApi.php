<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\ConsulterTemps\TempsDuProjet;
use App\Projet\Domain\CelluleTemps;
use App\Projet\Domain\Centiemes;
use App\Projet\Domain\LigneDetailTemps;

/**
 * Détail des temps d'un projet par semaine et par personne, profil ou lot (`decoupage`), sur une période de 52 semaines au plus (`du`, `au`) :
 * les huit dernières semaines complètes par défaut. Mêmes handler et mêmes droits (ProjetVoter) que l'écran « Temps ». Aucun coût n'est exposé.
 * Les jours sont des décimaux en texte (« 5.50 ») ; une valeur absente est omise, jamais un zéro. `nonSaisis` : jours d'affectation ferme sans temps sur une semaine passée.
 * Les temps « non validés » ne sont pas exposés : la source n'a aucun statut de validation.
 */
#[ApiResource(
    uriTemplate: '/projets/{id}/temps',
    shortName: 'TempsProjet',
    operations: [new Get(
        provider: TempsProvider::class,
        openapi: new Operation(
            summary: 'Détail des temps d\'un projet par semaine, par personne, profil ou lot',
            parameters: [
                new Parameter('decoupage', 'query', 'Regroupement des lignes : personne (par défaut), profil ou lot.', false, schema: ['type' => 'string', 'enum' => ['personne', 'profil', 'lot'], 'default' => 'personne']),
                new Parameter('du', 'query', 'Premier jour de la période (aaaa-mm-jj), ramené au lundi ; par défaut le lundi d\'il y a huit semaines.', false, schema: ['type' => 'string', 'format' => 'date']),
                new Parameter('au', 'query', 'Dernier jour de la période (aaaa-mm-jj), ramené au dimanche ; par défaut le dernier dimanche.', false, schema: ['type' => 'string', 'format' => 'date']),
            ],
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                '404' => new Response('Projet inconnu : problème RFC 9457.'),
                '422' => new Response('Découpage hors liste, date illisible, fin avant début ou période de plus de 52 semaines : problème RFC 9457 dont le détail nomme chaque champ.'),
            ],
        ),
    )],
)]
final readonly class TempsApi
{
    /**
     * @param list<array{debut: string, numero: int, total?: string, signalements: int}>                                      $semaines
     * @param list<array{libelle: string, semaines: list<array{jours?: string, nonSaisis?: string}>, total?: string}>        $lignes
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $decoupage,
        public string $du,
        public string $au,
        public array $semaines,
        public array $lignes,
        public bool $vide,
        public ?string $totalGeneral = null,
        public ?\DateTimeImmutable $fraicheur = null,
    ) {}

    public static function depuis(TempsDuProjet $temps): self
    {
        $detail = $temps->detail;

        return new self(
            $temps->projetId,
            $detail->decoupage->value,
            $temps->du->format('Y-m-d'),
            $temps->au->format('Y-m-d'),
            array_map(static fn(\DateTimeImmutable $s, ?int $total, int $signalements): array => array_filter(['debut' => $s->format('Y-m-d'), 'numero' => (int) $s->format('W'), 'total' => self::jours($total), 'signalements' => $signalements], static fn(mixed $v): bool => null !== $v), $detail->semaines, $detail->totauxSemaines, $detail->signalements),
            array_map(static fn(LigneDetailTemps $l): array => array_filter([
                'libelle' => $l->libelle,
                'semaines' => array_map(static fn(CelluleTemps $c): array => array_filter(['jours' => self::jours($c->jours), 'nonSaisis' => self::jours($c->nonSaisis)], static fn(?string $v): bool => null !== $v), $l->cellules),
                'total' => self::jours($l->total),
            ], static fn(mixed $v): bool => null !== $v), $detail->lignes),
            $detail->estVide(),
            self::jours($detail->totalGeneral),
            $temps->fraicheur,
        );
    }

    private static function jours(?int $centiemes): ?string
    {
        return null === $centiemes ? null : Centiemes::texte($centiemes);
    }
}
