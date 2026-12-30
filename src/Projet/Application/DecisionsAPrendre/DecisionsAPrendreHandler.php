<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Application\DecisionsAPrendre;

use App\Projet\Application\Accueil\SyntheseProjets;
use App\Projet\Application\Arbitrage\ArbitrageOuvertVue;
use App\Projet\Application\Arbitrage\ArbitragesOuverts;
use App\Projet\Application\ListerProjets\ProjetListe;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\StatutCalcule;
use App\Shared\Domain\Horloge;

/**
 * Compose l'accueil du directeur à partir de ce que l'écran a déjà lu (projets et demandes ouvertes) : seule la lecture des points de la semaine s'ajoute.
 * Un projet rouge est toujours une décision, analysé ou non ; un orange analysé reste « à surveiller » ; chaque demande ouverte est une décision.
 * Le droit de voir l'accueil du directeur est exigé par l'appelant.
 */
final readonly class DecisionsAPrendreHandler
{
    public function __construct(private PointHebdoRepository $points, private Horloge $horloge) {}

    public function __invoke(SyntheseProjets $synthese, ArbitragesOuverts $arbitrages): DecisionsAPrendre
    {
        $rouges = $this->avecSante($synthese->projets, StatutCalcule::Rouge);
        $oranges = $this->avecSante($synthese->projets, StatutCalcule::Orange);
        $points = $this->points->deLaSemaineDesProjets(array_map(static fn(ProjetListe $l): string => $l->projet->id, [...$rouges, ...$oranges]), PointHebdo::lundiDe($this->horloge->maintenant()));
        $parProjet = $this->premierParProjet($arbitrages->arbitrages);

        $critiques = array_map(fn(ProjetListe $l): DecisionAPrendre => $this->critique($l, $parProjet[$l->projet->id] ?? null, $points[$l->projet->id] ?? null), $rouges);
        $utilises = array_filter(array_map(static fn(DecisionAPrendre $d): ?string => $d->arbitrageId, $critiques));
        $autres = array_filter($arbitrages->arbitrages, static fn(ArbitrageOuvertVue $v): bool => !\in_array($v->arbitrage->id, $utilises, true));
        $sansPoint = \count(array_filter($oranges, static fn(ProjetListe $l): bool => !isset($points[$l->projet->id])));
        // Un orange dont une demande attend une réponse est déjà dans les décisions : il n'est plus seulement à surveiller.
        $analyses = array_values(array_filter($oranges, static fn(ProjetListe $l): bool => isset($points[$l->projet->id]) && !isset($parProjet[$l->projet->id])));

        return new DecisionsAPrendre(
            [...$critiques, ...array_map(fn(ArbitrageOuvertVue $v): DecisionAPrendre => $this->arbitrage($v, $synthese), array_values($autres))],
            \count($rouges),
            \count($synthese->projets),
            \count($arbitrages->arbitrages),
            array_map(static fn(ProjetListe $l): ProjetASurveiller => new ProjetASurveiller($l->projet->id, $l->projet->nom), $analyses),
            $sansPoint,
        );
    }

    /**
     * @param list<ProjetListe> $projets
     *
     * @return list<ProjetListe>
     */
    private function avecSante(array $projets, StatutCalcule $sante): array
    {
        return array_values(array_filter($projets, static fn(ProjetListe $l): bool => $sante === $l->sante));
    }

    /**
     * @param list<ArbitrageOuvertVue> $vues l'échéance la plus proche d'abord
     *
     * @return array<string, ArbitrageOuvertVue>
     */
    private function premierParProjet(array $vues): array
    {
        $parProjet = [];
        foreach ($vues as $vue) {
            $parProjet[$vue->arbitrage->projetId] ??= $vue;
        }

        return $parProjet;
    }

    private function critique(ProjetListe $ligne, ?ArbitrageOuvertVue $arbitrage, ?PointHebdo $point): DecisionAPrendre
    {
        $projet = $ligne->projet;
        if (null !== $arbitrage) {
            return $this->depuisArbitrage($arbitrage, $projet->id, $projet->nom, $projet->client, $ligne->sante, $ligne->indicateurs->derivePourcentage, true);
        }
        $nature = null === $point ? NatureDecision::SansAnalyse : NatureDecision::Analyse;

        return new DecisionAPrendre($projet->id, $projet->nom, $projet->client, $ligne->sante, $ligne->indicateurs->derivePourcentage, $nature, true, $point?->synthese, [], null, false, null, $point?->saisiLe);
    }

    private function arbitrage(ArbitrageOuvertVue $vue, SyntheseProjets $synthese): DecisionAPrendre
    {
        $ligne = array_find($synthese->projets, static fn(ProjetListe $l): bool => $l->projet->id === $vue->arbitrage->projetId);

        return $this->depuisArbitrage($vue, $vue->arbitrage->projetId, $vue->projetNom, $vue->client, $ligne?->sante, $ligne?->indicateurs->derivePourcentage, StatutCalcule::Rouge === $ligne?->sante);
    }

    private function depuisArbitrage(ArbitrageOuvertVue $vue, string $projetId, string $nom, string $client, ?StatutCalcule $sante, ?string $derive, bool $critique): DecisionAPrendre
    {
        $a = $vue->arbitrage;

        return new DecisionAPrendre($projetId, $nom, $client, $sante, $derive, NatureDecision::Arbitrage, $critique, $a->cause, $a->options, $a->echeance, $vue->enRetard, $a->id);
    }
}
