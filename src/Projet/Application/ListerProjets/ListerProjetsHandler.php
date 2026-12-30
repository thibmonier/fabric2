<?php

declare(strict_types=1);

// Story: US-003, US-031, US-016

namespace App\Projet\Application\ListerProjets;

use App\Projet\Application\ProchainJalon\ProchainJalonHandler;
use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetLecture;
use App\Projet\Domain\SanteProjets;
use App\Projet\Domain\StatutCalcule;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\Horloge;
use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Application\TendancesAtterrissageHandler;

/**
 * Projets du périmètre de la personne connectée, avec leur consommé et les indicateurs de la fiche. Même handler pour l'écran et l'API.
 *
 * shortcut : les indicateurs sont demandés projet par projet au handler de la fiche (quelques requêtes chacun, linéaire en nombre de projets),
 * ce qui suffit pour la douzaine de projets d'un portefeuille ; à remplacer par la lecture des faits quotidiens en une requête
 * quand les alertes (US-009+) ou le volume l'exigeront.
 */
final readonly class ListerProjetsHandler
{
    public function __construct(
        private ProjetLecture $projets,
        private PerimetreCourant $perimetre,
        private IndicateursProjetHandler $indicateurs,
        private SanteProjets $sante,
        private PointHebdoRepository $points,
        private Horloge $horloge,
        private TendancesAtterrissageHandler $tendances,
        private ProchainJalonHandler $jalons,
    ) {}

    /** @return list<ProjetListe> */
    public function __invoke(ListerProjets $requete = new ListerProjets()): array
    {
        $projets = $this->projets->lister($this->perimetre->obtenir(), $requete->tri, $requete->descendant, $requete->recherche);
        $ids = array_map(static fn(ProjetConsomme $projet): string => $projet->id, $projets);
        // Deux requêtes pour tous les projets : santé du dernier fait, puis points de la semaine (jamais une requête par projet).
        $sante = $this->sante->dernieres($ids);
        $analyses = array_flip($this->points->projetsAvecPoint($ids, PointHebdo::lundiDe($this->horloge->maintenant())));
        // Une requête pour les tendances de tous les projets ; le prochain jalon reste lu projet par projet (comme les indicateurs, cf. shortcut).
        $tendances = ($this->tendances)($ids);
        $lignes = array_map(fn(ProjetConsomme $projet): ProjetListe => new ProjetListe(
            $projet,
            ($this->indicateurs)($projet->id),
            $sante[$projet->id] ?? null,
            StatutCalcule::Rouge === ($sante[$projet->id] ?? null) && !isset($analyses[$projet->id]),
            $tendances[$projet->id] ?? [],
            ($this->jalons)($projet->id),
        ), $projets);

        return ColonneTri::Derive === $requete->tri ? $this->trierParDerive($lignes, $requete->descendant) : $lignes;
    }

    /**
     * Tri stable : à dérive égale, l'ordre de la lecture (nom) est conservé. « Non calculable » reste en dernier dans les deux sens.
     *
     * @param list<ProjetListe> $lignes
     *
     * @return list<ProjetListe>
     */
    private function trierParDerive(array $lignes, bool $descendant): array
    {
        $calculables = array_values(array_filter($lignes, static fn(ProjetListe $ligne): bool => null !== $ligne->derive()));
        $sens = $descendant ? -1 : 1;
        usort($calculables, static fn(ProjetListe $a, ProjetListe $b): int => $sens * ($a->derive() <=> $b->derive()));

        return [...$calculables, ...array_filter($lignes, static fn(ProjetListe $ligne): bool => null === $ligne->derive())];
    }
}
