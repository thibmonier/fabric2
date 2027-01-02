<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Application\Risques;

use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueRepository;
use App\Projet\Domain\TransactionProjet;
use App\Shared\Domain\Horloge;

/** Cas d'usage unique de l'écran et de l'API. Le droit PROJET_GERER_RISQUES est exigé par l'appelant. */
final readonly class DeclarerRisqueHandler
{
    public function __construct(private RisqueRepository $risques, private TransactionProjet $transaction, private Horloge $horloge) {}

    /** @throws ChampsInvalides un message par champ fautif, ou « risques » au quatrième risque ouvert */
    public function __invoke(DeclarerRisque $commande): Risque
    {
        $risque = Risque::declarer(
            $this->risques->identifiantSuivant(),
            $commande->projetId,
            $commande->libelle,
            $commande->gravite,
            $commande->action,
            $commande->responsable,
            $commande->echeance,
            $commande->auteur,
            $this->horloge->maintenant(),
        );

        // Le verrou du projet sérialise deux déclarations simultanées : le plafond est compté après l'insertion de la première.
        return $this->transaction->dans(function () use ($risque): Risque {
            $this->risques->verrouillerProjet($risque->projetId);
            if ($this->risques->nombreOuverts($risque->projetId) >= Risque::PLAFOND_OUVERTS) {
                throw new ChampsInvalides(['risques' => Risque::MESSAGE_PLAFOND]);
            }
            $this->risques->ajouter($risque);

            return $risque;
        });
    }
}
