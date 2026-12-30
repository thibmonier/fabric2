<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\Ia\AssistantRedaction;
use App\Projet\Domain\Ia\ConfigurationIa;
use App\Projet\Domain\Ia\ConsigneSynthese;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\JournalAppelsIa;
use App\Projet\Domain\Ia\PersonnesConnues;

/** Les quatre ports de l'IA en mémoire : journal, configuration, personnes connues et assistant qui garde ce qu'il a reçu. */
final class IaEnMemoire implements AssistantRedaction, ConfigurationIa, JournalAppelsIa, PersonnesConnues
{
    public bool $active = true;
    public bool $enPanne = false;
    /** @var list<ConsigneSynthese> */
    public array $recues = [];
    /** @var list<array{profil: string, appeleLe: \DateTimeImmutable, tailleEntree: int, dureeMs: int, resultat: string}> */
    public array $appels = [];
    /** @var array<string, string> */
    public array $personnes = [];

    public function active(): bool
    {
        return $this->active;
    }

    public function proposer(ConsigneSynthese $consigne): string
    {
        $this->recues[] = $consigne;

        return $this->enPanne ? throw new FournisseurIndisponible('panne simulée') : 'Proposition de synthèse.';
    }

    public function appelsDepuis(string $profil, \DateTimeImmutable $debut): int
    {
        return \count(array_filter($this->appels, static fn(array $a): bool => $a['profil'] === $profil && $a['appeleLe'] >= $debut));
    }

    public function enregistrer(string $profil, \DateTimeImmutable $appeleLe, int $tailleEntree, int $dureeMs, string $resultat): void
    {
        $this->appels[] = ['profil' => $profil, 'appeleLe' => $appeleLe, 'tailleEntree' => $tailleEntree, 'dureeMs' => $dureeMs, 'resultat' => $resultat];
    }

    public function noms(): array
    {
        return $this->personnes;
    }
}
