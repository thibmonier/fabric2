<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Presentation\Api;

use App\Projet\Application\ActionsSemaine\ActionEchue;
use App\Projet\Application\ActionsSemaine\ActionsDeLaSemaine;
use App\Projet\Domain\ProjetConsomme;

/** « À faire cette semaine » du chef de projet : projets dont le point hebdomadaire manque, actions échues des notes (14 derniers jours). */
final readonly class ActionsSemaineApi
{
    /**
     * @param list<array{id: string, nom: string}>                                                       $pointsARemplir
     * @param list<array{id: string, projetId: string, projetNom: string, contenu: string, creeLe: string, echeance: string}> $actionsEchues
     */
    public function __construct(public array $pointsARemplir, public array $actionsEchues) {}

    public static function depuis(ActionsDeLaSemaine $a): self
    {
        return new self(
            array_map(static fn(ProjetConsomme $p): array => ['id' => $p->id, 'nom' => $p->nom], $a->pointsARemplir),
            array_map(static fn(ActionEchue $e): array => [
                'id' => $e->note->id,
                'projetId' => $e->projetId,
                'projetNom' => $e->projetNom,
                'contenu' => $e->note->contenu,
                'creeLe' => $e->note->creeLe->format('Y-m-d'),
                'echeance' => ($e->note->echeance ?? throw new \LogicException('Une action échue a une échéance.'))->format('Y-m-d'),
            ], $a->actionsEchues),
        );
    }
}
