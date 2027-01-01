<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Application\Besoin;

use App\Projet\Domain\BesoinInconnu;
use App\Projet\Domain\BesoinRepository;

/** Le chef de projet retire un besoin déclaré sur son projet ; un besoin d'un autre projet est traité comme inconnu. Droit PROJET_DECLARER_BESOIN exigé par l'appelant. */
final readonly class SupprimerBesoinHandler
{
    public function __construct(private BesoinRepository $besoins) {}

    /** @throws BesoinInconnu */
    public function __invoke(SupprimerBesoin $commande): void
    {
        $besoin = $this->besoins->parId($commande->besoinId);
        if (null === $besoin || $besoin->projetId !== $commande->projetId) {
            throw BesoinInconnu::pourId($commande->besoinId);
        }
        $this->besoins->supprimer($besoin->id);
    }
}
