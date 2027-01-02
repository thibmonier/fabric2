<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Application\ConsulterDashboardProjets;

use App\Shared\Application\MasquageCouts;
use App\Shared\Domain\Horloge;
use App\Statistiques\Application\TendancesAtterrissageHandler;
use App\Statistiques\Domain\AtterrissageTotal;
use App\Statistiques\Domain\ClientFinance;
use App\Statistiques\Domain\DeriveTotale;
use App\Statistiques\Domain\HorsNuage;
use App\Statistiques\Domain\MargesAgregees;
use App\Statistiques\Domain\PointMargeDerive;
use App\Statistiques\Domain\ProjetDashboard;
use App\Statistiques\Domain\ProjetsDashboardLecture;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RepartitionSante;
use App\Statistiques\Domain\SeuilDeriveRepository;

/**
 * Écran et API du dashboard Projets : même requête, même handler. Le droit (BU_VOIR_PROJETS) est exigé par l'appelant.
 * Le masquage des coûts (US-008) est appliqué ici, avant tout DTO : masqué, rien d'une marge ne sort, ni valeur, ni total, ni point du nuage, ni tri sur la marge.
 * La dérive n'est pas un coût (jours, pas euros) : elle reste visible, comme sur la fiche projet.
 */
final readonly class ConsulterDashboardProjetsHandler
{
    public function __construct(
        private ProjetsDashboardLecture $lecture,
        private SeuilDeriveRepository $seuils,
        private TendancesAtterrissageHandler $tendances,
        private MasquageCouts $masquage,
        private Horloge $horloge,
    ) {}

    public function __invoke(ConsulterDashboardProjets $requete): DashboardProjets
    {
        $jour = $this->horloge->aujourdhui();
        $donnees = $this->lecture->lire($requete->filtres, $jour);
        $masque = $this->masquage->raison($donnees->personnes);
        $visibles = null === $masque;
        // Trier par marge finale dirait l'ordre des marges : sans les coûts, on trie par dérive, du pire au meilleur.
        $repli = !$visibles && $requete->tri->revelerCout();
        $tri = $repli ? ColonneProjets::Derive : $requete->tri;
        $descendant = $repli || $requete->descendant;
        $projets = $donnees->projets;
        $atterrissage = AtterrissageTotal::depuis($projets);
        $marges = $visibles ? MargesAgregees::depuis($projets) : null;

        return new DashboardProjets(
            $requete->filtres,
            $masque,
            RepartitionSante::depuis($projets),
            $atterrissage,
            DeriveTotale::pourcentage($atterrissage),
            $marges?->aTerminaison,
            $marges?->vendue,
            $this->seuils->seuils(),
            $this->lignes($projets, $visibles, $tri, $descendant),
            $visibles ? array_values(array_filter(array_map(PointMargeDerive::depuis(...), $projets))) : [],
            $visibles ? array_values(array_filter(array_map(HorsNuage::depuis(...), $projets))) : [],
            $tri,
            $descendant,
        );
    }

    /** @return list<ClientFinance> */
    public function clients(): array
    {
        return $this->lecture->clients();
    }

    /** @return list<string> */
    public function chefsDeProjet(): array
    {
        return $this->lecture->chefsDeProjet();
    }

    /**
     * @param list<ProjetDashboard> $projets
     *
     * @return list<LigneProjets>
     */
    private function lignes(array $projets, bool $visibles, ColonneProjets $tri, bool $descendant): array
    {
        $series = ($this->tendances)(array_map(static fn(ProjetDashboard $p): string => $p->id, $projets));
        $lignes = array_map(static fn(ProjetDashboard $p): LigneProjets => LigneProjets::depuis($p, $visibles, $series[$p->id] ?? []), $projets);

        return self::trier($lignes, $tri, $descendant);
    }

    /**
     * Tri stable par nom puis identifiant à valeur égale ; une valeur absente (dérive ou marge non calculable) reste en dernier dans les deux sens.
     *
     * @param list<LigneProjets> $lignes
     *
     * @return list<LigneProjets>
     */
    private static function trier(array $lignes, ColonneProjets $tri, bool $descendant): array
    {
        $cle = static fn(LigneProjets $l): string|int|null => match ($tri) {
            ColonneProjets::Derive => null === $l->derive ? null : Quantite::depuis($l->derive)->centiemes(),
            ColonneProjets::Nom => mb_strtolower($l->nom),
            ColonneProjets::Vendu => $l->vendu->centiemes(),
            ColonneProjets::Consomme => $l->consomme->centiemes(),
            ColonneProjets::MargeFinale => $l->margeFinale?->centiemes(),
        };
        $sens = $descendant ? -1 : 1;
        usort($lignes, static function (LigneProjets $a, LigneProjets $b) use ($cle, $sens): int {
            [$x, $y] = [$cle($a), $cle($b)];
            if (null === $x || null === $y) {
                return (null === $x) <=> (null === $y) ?: [$a->nom, $a->id] <=> [$b->nom, $b->id];
            }

            return $sens * ($x <=> $y) ?: [$a->nom, $a->id] <=> [$b->nom, $b->id];
        });

        return $lignes;
    }
}
