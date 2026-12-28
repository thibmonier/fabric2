<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Application;

use App\Acces\Domain\Utilisateur;
use App\Acces\Domain\UtilisateurRepository;

final readonly class ListerProfilsProposesHandler
{
    public function __construct(private UtilisateurRepository $utilisateurs) {}

    /** @return list<Utilisateur> */
    public function __invoke(): array
    {
        return $this->utilisateurs->tous();
    }
}
