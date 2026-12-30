<?php

declare(strict_types=1);

// Story: US-020

namespace App\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droit BU_VOIR_CHIFFRES : les chiffres de pilotage de l'entité, pour l'écran comme pour l'API. Le directeur et l'administrateur ;
 * le chef de projet et toute session sans profil reconnu sont refusés (refus par défaut). Le masquage des coûts s'applique ensuite (US-008).
 *
 * @extends Voter<string, null>
 */
final class BuVoter extends Voter
{
    public const string VOIR_CHIFFRES = 'BU_VOIR_CHIFFRES';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::VOIR_CHIFFRES === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();

        return $utilisateur instanceof UtilisateurSecurise && \in_array($utilisateur->utilisateur->role, [Role::Directeur, Role::Administrateur], true);
    }
}
