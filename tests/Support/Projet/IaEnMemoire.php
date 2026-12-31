<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\Ia\AssistantRedaction;
use App\Projet\Domain\Ia\ConfigurationIa;
use App\Projet\Domain\Ia\ConsigneSynthese;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\JournalAppelsIa;
use App\Shared\Application\NomsCollaborateurs;

/** Les quatre ports de l'IA en mémoire : journal, configuration, personnes connues et assistant qui garde ce qu'il a reçu. */
final class IaEnMemoire implements AssistantRedaction, ConfigurationIa, JournalAppelsIa, NomsCollaborateurs
{
    public bool $active = true;
    public bool $enPanne = false;
    /** @var list<ConsigneSynthese> */
    public array $recues = [];
    /** @var list<array{profil: string, appeleLe: \DateTimeImmutable, tailleEntree: int, dureeMs: int, resultat: string}> */
    public array $appels = [];
    /** @var array<string, string> */
    public array $personnes = [];
    /** Nombre d'entrées du journal au moment où l'assistant est appelé : la réservation doit précéder l'appel. */
    public ?int $entreesPendantAppel = null;

    public function active(): bool
    {
        return $this->active;
    }

    public function proposer(ConsigneSynthese $consigne): string
    {
        $this->recues[] = $consigne;
        $this->entreesPendantAppel = \count($this->appels);

        return $this->enPanne ? throw new FournisseurIndisponible('panne simulée') : 'Proposition de synthèse.';
    }

    public function appelsDepuis(string $profil, \DateTimeImmutable $debut): int
    {
        return \count(array_filter($this->appels, static fn(array $a): bool => $a['profil'] === $profil && $a['appeleLe'] >= $debut));
    }

    public function reserver(string $profil, \DateTimeImmutable $appeleLe, \DateTimeImmutable $debutDeJournee, int $plafond, int $tailleEntree): ?string
    {
        if ($this->appelsDepuis($profil, $debutDeJournee) >= $plafond) {
            return null;
        }
        $this->appels[] = ['profil' => $profil, 'appeleLe' => $appeleLe, 'tailleEntree' => $tailleEntree, 'dureeMs' => 0, 'resultat' => 'en_cours'];

        return (string) (\count($this->appels) - 1);
    }

    public function terminer(string $reservation, int $dureeMs, string $resultat): void
    {
        $this->appels[(int) $reservation] = [...$this->appels[(int) $reservation], 'dureeMs' => $dureeMs, 'resultat' => $resultat];
    }

    /** Remplit le journal comme le ferait un jour d'appels déjà terminés (aide de test, hors du port). */
    public function remplir(string $profil, \DateTimeImmutable $appeleLe, int $nombre): void
    {
        for ($i = 0; $i < $nombre; ++$i) {
            $this->appels[] = ['profil' => $profil, 'appeleLe' => $appeleLe, 'tailleEntree' => 10, 'dureeMs' => 5, 'resultat' => 'ok'];
        }
    }

    public function noms(): array
    {
        return $this->personnes;
    }
}
