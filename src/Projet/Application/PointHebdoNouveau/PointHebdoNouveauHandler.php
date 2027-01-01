<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013, US-060

namespace App\Projet\Application\PointHebdoNouveau;

use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\JalonRepository;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueRepository;
use App\Projet\Domain\RisqueSuivi;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutCalculeProjets;
use App\Shared\Domain\Horloge;

/** Requête unique de l'écran et de l'API. Le droit de saisir sur le projet est exigé par l'appelant. */
final readonly class PointHebdoNouveauHandler
{
    public function __construct(private PointHebdoRepository $points, private ChiffresProjet $chiffres, private Horloge $horloge, private JalonRepository $jalons, private StatutCalculeProjets $statuts, private RisqueRepository $risques) {}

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
            Statut::Rouge === $this->statuts->duProjet($requete->projetId),
            $jalon,
            null === $jalon ? null : $precedent?->jalon?->confiance,
            $this->risquesEchus($requete->projetId),
        );
    }

    /**
     * Risques ouverts dont l'action est échue, les plus anciens d'abord : le bandeau vient avant toute autre section (US-060).
     *
     * @return list<RisqueSuivi>
     */
    private function risquesEchus(string $projetId): array
    {
        $jour = $this->horloge->maintenant();
        $suivis = array_map(static fn(Risque $r): RisqueSuivi => RisqueSuivi::de($r, $jour), $this->risques->ouvertsDuProjet($projetId));

        return array_values(array_filter($suivis, static fn(RisqueSuivi $s): bool => $s->estEchu()));
    }
}
