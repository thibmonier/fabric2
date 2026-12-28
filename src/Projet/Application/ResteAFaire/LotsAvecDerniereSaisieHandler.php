<?php

declare(strict_types=1);

// Story: US-033

namespace App\Projet\Application\ResteAFaire;

use App\Projet\Domain\LotsDuProjet;
use App\Projet\Domain\ResteAFaireRepository;

/**
 * Les lots d'un projet avec leur dernière saisie, pour le tableau de saisie. Le droit PROJET_VOIR est exigé par l'appelant.
 *
 * shortcut: une lecture d'historique par lot (N+1), un projet ayant quelques lots ; à remplacer par une requête unique si les projets en comptent des dizaines.
 */
final readonly class LotsAvecDerniereSaisieHandler
{
    public function __construct(private LotsDuProjet $lots, private ResteAFaireRepository $saisies) {}

    /** @return list<LotAvecSaisie> par libellé de lot */
    public function __invoke(string $projetId): array
    {
        return array_map(
            fn($lot): LotAvecSaisie => new LotAvecSaisie($lot, $this->saisies->historique($lot->id)[0] ?? null),
            $this->lots->lots($projetId),
        );
    }
}
