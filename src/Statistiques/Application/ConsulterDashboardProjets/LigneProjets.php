<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Application\ConsulterDashboardProjets;

use App\Statistiques\Domain\ProjetDashboard;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SanteProjet;

/**
 * Une ligne du tableau des projets actifs, en jours et en pourcentage. Les marges sont nulles quand les coûts sont masqués (`MasquageCouts`) : la ligne ne porte aucun coût.
 * Atterrissage et dérive sont nuls tant que le reste à faire n'est pas saisi.
 */
final readonly class LigneProjets
{
    /** @param list<?string> $tendance atterrissages des huit dernières semaines, jours à deux décimales */
    public function __construct(
        public string $id,
        public string $nom,
        public string $client,
        public string $chefProjet,
        public string $type,
        public ?SanteProjet $sante,
        public Quantite $vendu,
        public Quantite $consomme,
        public ?Quantite $resteAFaire,
        public ?Quantite $atterrissage,
        public ?string $derive,
        public ?Quantite $margeFinale,
        public ?Quantite $margeVendue,
        public ?\DateTimeImmutable $prochainJalon,
        public array $tendance,
    ) {}

    /** @param list<?string> $tendance */
    public static function depuis(ProjetDashboard $p, bool $coutsVisibles, array $tendance): self
    {
        return new self(
            $p->id,
            $p->nom,
            $p->client,
            $p->chefProjet,
            $p->type,
            $p->sante,
            $p->vendu(),
            $p->chiffres->consomme,
            $p->chiffres->resteAFaire,
            $p->atterrissage(),
            $p->derive(),
            $coutsVisibles ? $p->margeATerminaison() : null,
            $coutsVisibles ? $p->margeVendue() : null,
            $p->prochainJalon,
            $tendance,
        );
    }
}
