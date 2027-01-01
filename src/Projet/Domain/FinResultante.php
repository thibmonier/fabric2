<?php

declare(strict_types=1);

// Story: US-061

namespace App\Projet\Domain;

/**
 * Date de fin résultante du staffing (ADR-012, règle de l'US-061) : la semaine, désignée par son lundi, où le cumul des jours affectés
 * (ferme + provisoire) atteint le reste à faire. Sinon « non couverte » et le manquant : aucune extrapolation au-delà de l'horizon lu.
 * Un reste à faire nul est atteint dès la première semaine de l'horizon (ou sans date quand aucune semaine n'est lue).
 */
final readonly class FinResultante
{
    private function __construct(public ?\DateTimeImmutable $semaine, public ?int $manque) {}

    /** @param iterable<SemaineAffectee> $semaines l'horizon lu, dans n'importe quel ordre */
    public static function calculer(int $resteAFaire, iterable $semaines): self
    {
        $triees = [...$semaines];
        usort($triees, static fn(SemaineAffectee $a, SemaineAffectee $b): int => $a->lundi <=> $b->lundi);
        if (0 === $resteAFaire) {
            return new self($triees[0]->lundi ?? null, null);
        }
        $cumul = 0;
        foreach ($triees as $semaine) {
            $cumul += $semaine->total();
            if ($cumul >= $resteAFaire) {
                return new self($semaine->lundi, null);
            }
        }

        return new self(null, $resteAFaire - $cumul);
    }

    public function estCouverte(): bool
    {
        return null === $this->manque;
    }

    public function manqueTexte(): ?string
    {
        return null === $this->manque ? null : Centiemes::texte($this->manque);
    }

    /** Positif : la fin résultante tombe après la fin contractuelle. Null quand le reste à faire n'est pas couvert (aucune date à comparer). */
    public function ecartEnSemainesAvec(\DateTimeImmutable $finContractuelle): ?int
    {
        if (null === $this->semaine) {
            return null;
        }
        $lundiContrat = new \DateTimeImmutable($finContractuelle->format('Y-m-d'))->modify('monday this week');
        $lundiFin = new \DateTimeImmutable($this->semaine->format('Y-m-d'));
        $jours = (int) $lundiContrat->diff($lundiFin)->format('%r%a');

        return intdiv($jours, 7);
    }
}
