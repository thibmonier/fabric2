<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Application\ActiviteQuatreSemaines;

use App\Statistiques\Domain\NiveauIntercontrat;
use App\Statistiques\Domain\SeuilsIntercontrat;
use App\Statistiques\Domain\TauxIntercontrat;

/** L'activité des prochaines semaines. Les alertes de staffing se déduisent des semaines : elles ne sont jamais enregistrées. */
final readonly class ActiviteQuatreSemaines
{
    /** @param list<SemaineActivite> $semaines */
    public function __construct(public array $semaines, public int $personnes, public SeuilsIntercontrat $seuils, private bool $staffingConnu = true) {}

    /** Faux quand aucune affectation n'existe sur la fenêtre : les effectifs sont dits, mais aucun taux ni alerte n'est calculé. */
    public function staffingConnu(): bool
    {
        return $this->staffingConnu;
    }

    /** Moyenne pondérée : total des sans mission ÷ total des disponibles de la fenêtre (null sans personne disponible). */
    public function moyenne(): ?TauxIntercontrat
    {
        if (!$this->staffingConnu) {
            return null;
        }

        return TauxIntercontrat::calculer(
            array_sum(array_map(static fn(SemaineActivite $s): int => $s->sansMission, $this->semaines)),
            array_sum(array_map(static fn(SemaineActivite $s): int => $s->disponibles(), $this->semaines)),
        );
    }

    /** La première semaine au taux le plus élevé ; null quand aucune semaine n'a de taux. */
    public function laPlusExposee(): ?SemaineActivite
    {
        $exposee = null;
        foreach ($this->semaines as $semaine) {
            if (null !== $semaine->taux && (null === $exposee?->taux || $semaine->taux->pourcentage->plusGrandQue($exposee->taux->pourcentage))) {
                $exposee = $semaine;
            }
        }

        return $exposee;
    }

    /** @return list<SemaineActivite> semaines orange ou rouge */
    public function alertes(): array
    {
        return array_values(array_filter($this->semaines, static fn(SemaineActivite $s): bool => NiveauIntercontrat::Normal !== $s->niveau));
    }

    public function congesMinimum(): int
    {
        return [] === $this->semaines ? 0 : min(array_map(static fn(SemaineActivite $s): int => $s->conges, $this->semaines));
    }

    public function congesMaximum(): int
    {
        return [] === $this->semaines ? 0 : max(array_map(static fn(SemaineActivite $s): int => $s->conges, $this->semaines));
    }
}
