<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\Echeance;
use App\Projet\Domain\EcheanceEnRetard;
use App\Projet\Domain\EcheanceRepository;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\SeuilsEcheance;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\SeuilsRepository;

/** Les trois ports de l'échéancier (échéances, alertes, seuils) en mémoire. */
final class EcheancesEnMemoire implements EcheanceRepository, AlerteRepository, SeuilsRepository
{
    /** @var list<Echeance> */
    public array $echeances = [];
    /** @var array<string, Alerte> */
    public array $alertes = [];
    /** @var list<string> */
    public array $closes = [];

    /** @var array<string, string> nom de projet par identifiant (l'identifiant sinon) */
    public array $noms = [];

    public function avec(Echeance ...$echeances): self
    {
        array_push($this->echeances, ...$echeances);

        return $this;
    }

    public function parProjet(string $projetId): array
    {
        $lignes = array_values(array_filter($this->echeances, static fn(Echeance $e): bool => $e->projetId === $projetId));
        usort($lignes, static fn(Echeance $a, Echeance $b): int => $a->datePrevue <=> $b->datePrevue);

        return $lignes;
    }

    public function enRetardAvecAlerte(): array
    {
        $retards = [];
        foreach ($this->echeances as $echeance) {
            foreach ($this->alertes as $alerte) {
                if ($alerte->echeanceId === $echeance->id && RegleEcheanceNonFacturee::CODE === $alerte->regle && !$echeance->statut->estFacture()) {
                    $retards[] = new EcheanceEnRetard($echeance, $this->noms[$echeance->projetId] ?? $echeance->projetId, $alerte->niveau);
                }
            }
        }
        usort($retards, static fn(EcheanceEnRetard $a, EcheanceEnRetard $b): int => $a->echeance->datePrevue <=> $b->echeance->datePrevue);

        return $retards;
    }

    public function ouvertesDuProjet(string $projetId): array
    {
        return array_values(array_filter($this->alertes, static fn(Alerte $a): bool => $a->projetId === $projetId));
    }

    public function identifiantSuivant(): string
    {
        return \sprintf('0194f1c2-0009-7000-8000-%012d', \count($this->alertes) + \count($this->closes) + 1);
    }

    public function ouvrir(Alerte $alerte): void
    {
        $this->alertes[$alerte->id] = $alerte;
    }

    public function changerNiveau(string $id, NiveauAlerte $niveau): void
    {
        $a = $this->alertes[$id];
        $this->alertes[$id] = new Alerte($a->id, $a->projetId, $a->echeanceId, $a->regle, $niveau, $a->ouverteLe);
    }

    public function clore(string $id, \DateTimeImmutable $le): void
    {
        $this->closes[] = $id;
        unset($this->alertes[$id]);
    }

    public function echeanceNonFacturee(): SeuilsEcheance
    {
        return new SeuilsEcheance(5, 15);
    }
}
