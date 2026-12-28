<?php

declare(strict_types=1);

// Story: US-002

namespace App\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droit IMPORTER (FR-020 à FR-022) : l'administrateur seul, pour l'écran comme pour l'API.
 * Refus par défaut : tout autre rôle, ou une session sans profil reconnu, est refusé.
 *
 * @extends Voter<string, null>
 */
final class ImportVoter extends Voter
{
    public const string IMPORTER = 'IMPORTER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::IMPORTER === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();

        return $utilisateur instanceof UtilisateurSecurise && Role::Administrateur === $utilisateur->utilisateur->role;
    }
}
