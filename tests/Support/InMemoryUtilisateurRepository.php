<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Acces\Domain\Utilisateur;
use App\Acces\Domain\UtilisateurRepository;

final class InMemoryUtilisateurRepository implements UtilisateurRepository
{
    /** @var array<string, Utilisateur> */
    private array $utilisateurs = [];

    public function __construct(Utilisateur ...$utilisateurs)
    {
        foreach ($utilisateurs as $utilisateur) {
            $this->utilisateurs[$utilisateur->code] = $utilisateur;
        }
    }

    public function parCode(string $code): ?Utilisateur
    {
        return $this->utilisateurs[$code] ?? null;
    }

    public function tous(): array
    {
        $tous = $this->utilisateurs;
        ksort($tous);

        return array_values($tous);
    }
}
