<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Infrastructure\Security;

use App\Acces\Domain\UtilisateurRepository;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/** @implements UserProviderInterface<UtilisateurSecurise> */
final readonly class UtilisateurSecuriseProvider implements UserProviderInterface
{
    public function __construct(private UtilisateurRepository $utilisateurs) {}

    public function loadUserByIdentifier(string $identifier): UtilisateurSecurise
    {
        $utilisateur = $this->utilisateurs->parCode($identifier) ?? throw new UserNotFoundException();

        return new UtilisateurSecurise($utilisateur);
    }

    // Relu à chaque requête : un profil supprimé perd sa session.
    public function refreshUser(UserInterface $user): UtilisateurSecurise
    {
        if (!$user instanceof UtilisateurSecurise) {
            throw new UnsupportedUserException(\sprintf('Utilisateur non pris en charge : %s.', $user::class));
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return UtilisateurSecurise::class === $class;
    }
}
