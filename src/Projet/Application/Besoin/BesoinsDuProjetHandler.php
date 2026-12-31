<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Application\Besoin;

use App\Projet\Domain\Besoin;
use App\Projet\Domain\BesoinRepository;
use App\Statistiques\Domain\BesoinsLecture;
use App\Statistiques\Domain\LigneCouverture;
use App\Statistiques\Domain\Quantite;

/**
 * Le besoin non couvert d'un projet reprend la règle de l'écran du directeur (ADR-012) : on lit la même couverture, jamais une seconde formule.
 * Le droit PROJET_VOIR est exigé par l'appelant.
 *
 * shortcut: un besoin sans aucun lundi dans sa période (du mercredi au vendredi) n'a pas de ligne de couverture et se lit « Couvert », à traiter si le cas apparaît.
 */
final readonly class BesoinsDuProjetHandler
{
    public function __construct(private BesoinRepository $besoins, private BesoinsLecture $couvertures) {}

    public function __invoke(string $projetId): BesoinsDuProjet
    {
        $declares = $this->besoins->duProjet($projetId);
        if ([] === $declares) {
            return new BesoinsDuProjet([], Quantite::zero());
        }
        $debut = min(array_map(static fn(Besoin $b): \DateTimeImmutable => $b->du, $declares))->modify('monday this week');
        $fin = max(array_map(static fn(Besoin $b): \DateTimeImmutable => $b->au, $declares));
        $parBesoin = [];
        foreach ($this->couvertures->couvertures($debut, $fin, null, $projetId) as $ligne) {
            $parBesoin[$ligne->besoinId][] = $ligne;
        }
        $vues = array_map(fn(Besoin $b): BesoinVue => $this->vue($b, $parBesoin[$b->id] ?? []), $declares);

        return new BesoinsDuProjet($vues, array_reduce($vues, static fn(Quantite $total, BesoinVue $v): Quantite => $total->plus($v->nonCouvert), Quantite::zero()));
    }

    /** @param list<LigneCouverture> $lignes */
    private function vue(Besoin $besoin, array $lignes): BesoinVue
    {
        $nonCouvert = array_reduce($lignes, static fn(Quantite $total, LigneCouverture $l): Quantite => $total->plus($l->nonCouvert()), Quantite::zero());
        $etat = match (true) {
            !$nonCouvert->estNul() => EtatCouverture::NonCouvert,
            array_any($lignes, static fn(LigneCouverture $l): bool => $l->couvertEnProvisoire()) => EtatCouverture::CouvertEnProvisoire,
            default => EtatCouverture::Couvert,
        };

        return new BesoinVue($besoin, $nonCouvert, $etat);
    }
}
