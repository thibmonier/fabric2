<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\ControlerAlertes\EtatControleAlertes;
use App\Projet\Domain\ControleAlertes;

/** État du contrôle périodique des alertes : le dernier contrôle (tout résultat) et la surveillance de 24 h. Même handler que le bandeau de l'administrateur. */
#[ApiResource(
    uriTemplate: '/alertes/controle',
    shortName: 'ControleAlertes',
    operations: [new Get(
        provider: ControleAlertesProvider::class,
        openapi: new Operation(
            summary: 'Dernier contrôle des alertes et retard : `enRetard` quand aucun contrôle réussi n\'a eu lieu depuis 24 h (ou jamais) ; `heuresDeRetard` est nul sans contrôle réussi',
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Chef de projet : seuls le directeur et l\'administrateur lisent cet état (problème RFC 9457).'),
            ],
        ),
    )],
)]
final readonly class ControleAlertesApi
{
    /** @param ?array{id: string, demarreLe: string, termineLe: string, projetsEvalues: int, echecs: int, resultat: string} $dernier nul si aucun contrôle n'a jamais été enregistré */
    public function __construct(public ?array $dernier, public bool $enRetard, public ?int $heuresDeRetard) {}

    public static function depuis(EtatControleAlertes $etat): self
    {
        return new self(null === $etat->dernier ? null : self::controle($etat->dernier), $etat->enRetard, $etat->heuresDeRetard);
    }

    /** @return array{termineLe: string} Pour qui n'a pas le droit de lire l'état du contrôle : ni projets évalués ni échecs. */
    public static function horodatage(ControleAlertes $c): array
    {
        return ['termineLe' => $c->termineLe->setTimezone(new \DateTimeZone('Europe/Paris'))->format(\DATE_ATOM)];
    }

    /** @return array{id: string, demarreLe: string, termineLe: string, projetsEvalues: int, echecs: int, resultat: string} Même forme dans l'accueil (`dernierControle`). */
    public static function controle(ControleAlertes $c): array
    {
        $paris = new \DateTimeZone('Europe/Paris');

        return [
            'id' => $c->id,
            'demarreLe' => $c->demarreLe->setTimezone($paris)->format(\DATE_ATOM),
            'termineLe' => $c->termineLe->setTimezone($paris)->format(\DATE_ATOM),
            'projetsEvalues' => $c->projetsEvalues,
            'echecs' => $c->echecs,
            'resultat' => $c->resultat->value,
        ];
    }
}
