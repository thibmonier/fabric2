<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Infrastructure\Security;

use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\Utilisateur;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(UtilisateurCourant::class)]
final readonly class SecurityUtilisateurCourant implements UtilisateurCourant
{
    public function __construct(private Security $security) {}

    public function obtenir(): ?Utilisateur
    {
        $utilisateur = $this->security->getUser();

        return $utilisateur instanceof UtilisateurSecurise ? $utilisateur->utilisateur : null;
    }
}
