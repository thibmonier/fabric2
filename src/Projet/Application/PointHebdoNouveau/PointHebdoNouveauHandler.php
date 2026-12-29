<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Application\PointHebdoNouveau;

use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Shared\Domain\Horloge;

/** Requête unique de l'écran et de l'API. Le droit de saisir sur le projet est exigé par l'appelant. */
final readonly class PointHebdoNouveauHandler
{
    public function __construct(private PointHebdoRepository $points, private ChiffresProjet $chiffres, private Horloge $horloge) {}

    public function __invoke(PointHebdoNouveau $requete): PointHebdoPreRempli
    {
        $semaine = PointHebdo::lundiDe($this->horloge->maintenant());
        $precedent = $this->points->precedent($requete->projetId, $semaine);

        return new PointHebdoPreRempli(
            $requete->projetId,
            $semaine,
            $this->chiffres->duProjet($requete->projetId),
            $precedent,
            $this->points->deLaSemaine($requete->projetId, $semaine),
            $precedent?->synthese,
        );
    }
}
