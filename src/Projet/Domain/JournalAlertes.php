<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Domain;

/** Port : ce que le contrôle des alertes journalise, sans donnée personnelle (jamais le message d'une exception, qui peut en contenir). */
interface JournalAlertes
{
    /** Le fait quotidien du jour n'existe pas : la santé calculée n'a pu être écrite nulle part (aucune donnée personnelle). */
    public function santeNonEnregistree(string $projetId): void;

    public function evaluationEnEchec(string $projetId, string $exception): void;

    /** `$heures` est nul quand aucun contrôle réussi n'a jamais été enregistré. */
    public function controleEnRetard(?int $heures): void;
}
