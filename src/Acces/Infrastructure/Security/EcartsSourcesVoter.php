<?php

declare(strict_types=1);

// Story: US-069

namespace App\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droit INTEGRATION_ECARTS : les écarts entre sources, pour l'écran comme pour l'API. Le directeur et l'administrateur les lisent ; le chef de projet n'y a pas accès
 * (l'appelant répond 404, comme pour le hors périmètre). Refus par défaut pour une session sans profil reconnu.
 *
 * @extends Voter<string, null>
 */
final class EcartsSourcesVoter extends Voter
{
    public const string VOIR = 'INTEGRATION_ECARTS';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::VOIR === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();

        return $utilisateur instanceof UtilisateurSecurise && \in_array($utilisateur->utilisateur->role, [Role::Directeur, Role::Administrateur], true);
    }
}
