<?php

declare(strict_types=1);

// Story: US-056

namespace App\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droit CONTROLE_ALERTES_VOIR (état du contrôle périodique des alertes) : le directeur et l'administrateur, pour le bandeau comme pour l'API ; jamais le chef de projet.
 * Refus par défaut : sans profil reconnu, tout est refusé.
 *
 * @extends Voter<string, null>
 */
final class ControleAlertesVoter extends Voter
{
    public const string VOIR = 'CONTROLE_ALERTES_VOIR';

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
