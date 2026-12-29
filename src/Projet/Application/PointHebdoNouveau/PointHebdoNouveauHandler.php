<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013

namespace App\Projet\Application\PointHebdoNouveau;

use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\JalonRepository;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\StatutCalcule;
use App\Projet\Domain\StatutCalculeProjets;
use App\Shared\Domain\Horloge;

/** Requête unique de l'écran et de l'API. Le droit de saisir sur le projet est exigé par l'appelant. */
final readonly class PointHebdoNouveauHandler
{
    public function __construct(private PointHebdoRepository $points, private ChiffresProjet $chiffres, private Horloge $horloge, private JalonRepository $jalons, private StatutCalculeProjets $statuts) {}

    public function __invoke(PointHebdoNouveau $requete): PointHebdoPreRempli
    {
        $semaine = PointHebdo::lundiDe($this->horloge->maintenant());
        $precedent = $this->points->precedent($requete->projetId, $semaine);
        $chiffres = $this->chiffres->duProjet($requete->projetId);
        $jalon = $this->jalons->prochain($requete->projetId, $semaine);

        return new PointHebdoPreRempli(
            $requete->projetId,
            $semaine,
            $chiffres,
            $precedent,
            $this->points->deLaSemaine($requete->projetId, $semaine),
            $precedent?->synthese,
            $precedent?->cotations,
            $precedent?->statutGlobal->saisi,
            StatutCalcule::Rouge === $this->statuts->duProjet($requete->projetId),
            $jalon,
            null === $jalon ? null : $precedent?->jalon?->confiance,
        );
    }
}
