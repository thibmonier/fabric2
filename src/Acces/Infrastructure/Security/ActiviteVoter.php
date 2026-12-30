<?php

declare(strict_types=1);

// Story: US-019

namespace App\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droit ACTIVITE_VOIR : l'activité de toutes les personnes de l'entité (staffing de l'accueil du directeur), pour l'écran comme pour l'API.
 * Le directeur seul ; refus par défaut pour tout autre rôle ou une session sans profil reconnu.
 *
 * @extends Voter<string, null>
 */
final class ActiviteVoter extends Voter
{
    public const string VOIR = 'ACTIVITE_VOIR';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::VOIR === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();

        return $utilisateur instanceof UtilisateurSecurise && Role::Directeur === $utilisateur->utilisateur->role;
    }
}
