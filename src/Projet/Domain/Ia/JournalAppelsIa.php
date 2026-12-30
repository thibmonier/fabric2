<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Domain\Ia;

/** Port : journal des appels, sans aucun contenu (ni consigne ni réponse). */
interface JournalAppelsIa
{
    public function appelsDepuis(string $profil, \DateTimeImmutable $debut): int;

    /**
     * Compte les appels du jour et réserve la ligne du journal (résultat « en_cours ») en une seule opération atomique : des demandes
     * simultanées d'un même profil ne dépassent jamais le plafond. Une réservation non terminée compte comme un appel.
     *
     * @return string|null l'identifiant de la réservation, ou null si le plafond est atteint
     */
    public function reserver(string $profil, \DateTimeImmutable $appeleLe, \DateTimeImmutable $debutDeJournee, int $plafond, int $tailleEntree): ?string;

    public function terminer(string $reservation, int $dureeMs, string $resultat): void;
}
