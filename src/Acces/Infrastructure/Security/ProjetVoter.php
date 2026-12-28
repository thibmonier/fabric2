<?php

declare(strict_types=1);

// Story: US-003

namespace App\Acces\Infrastructure\Security;

use App\Shared\Domain\ProjetAvecResponsable;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * PROJET_VOIR (un projet) et PROJETS_LISTER (la liste), pour l'écran comme pour l'API.
 * Périmètre : CP sur ses projets, DP sur tous, administrateur aucun. Refus par défaut : sans profil reconnu, tout est refusé.
 *
 * @extends Voter<string, ProjetAvecResponsable|null>
 */
final class ProjetVoter extends Voter
{
    public const string VOIR = 'PROJET_VOIR';
    public const string LISTER = 'PROJETS_LISTER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::LISTER === $attribute || (self::VOIR === $attribute && $subject instanceof ProjetAvecResponsable);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof UtilisateurSecurise) {
            return false;
        }
        $perimetre = $utilisateur->utilisateur->perimetreProjets();

        return $subject instanceof ProjetAvecResponsable ? $perimetre->autorise($subject->chefProjetCode()) : !$perimetre->estVide();
    }
}
