<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Application\Besoin;

use App\Projet\Domain\Besoin;
use App\Projet\Domain\BesoinRepository;
use App\Projet\Domain\ChampsInvalides;
use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\RessourcesLecture;

/** Cas d'usage unique de l'écran et de l'API. Le droit PROJET_DECLARER_BESOIN est exigé par l'appelant. */
final readonly class DeclarerBesoinHandler
{
    public function __construct(private BesoinRepository $besoins, private RessourcesLecture $ressources, private Horloge $horloge) {}

    /** @throws ChampsInvalides un message par champ fautif */
    public function __invoke(DeclarerBesoin $commande): Besoin
    {
        if (\count($this->besoins->duProjet($commande->projetId)) >= Besoin::PLAFOND_PAR_PROJET) {
            throw new ChampsInvalides(['besoins' => \sprintf('Un projet ne peut pas porter plus de %d besoins : supprimez-en avant d\'en déclarer un autre.', Besoin::PLAFOND_PAR_PROJET)]);
        }
        $besoin = Besoin::declarer(
            $this->besoins->identifiantSuivant(),
            $commande->projetId,
            $commande->profil,
            $commande->jours,
            $commande->du,
            $commande->au,
            $commande->certitude,
            $commande->auteur,
            $this->horloge->maintenant(),
            $this->ressources->profils(),
        );
        $this->besoins->ajouter($besoin);

        return $besoin;
    }
}
