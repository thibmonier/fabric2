<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/** Port : journal des appels, sans aucun contenu (ni consigne ni réponse). */
interface JournalAppelsIa
{
    public function appelsDepuis(string $profil, \DateTimeImmutable $debut): int;

    public function enregistrer(string $profil, \DateTimeImmutable $appeleLe, int $tailleEntree, int $dureeMs, string $resultat): void;
}
