<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Domain;

interface UtilisateurRepository
{
    public function parCode(string $code): ?Utilisateur;

    /** @return list<Utilisateur> triés par code */
    public function tous(): array;
}
