<?php

declare(strict_types=1);

// Story: US-003, US-007, US-011

namespace App\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use App\Shared\Domain\ProjetAvecResponsable;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * PROJET_VOIR (un projet) et PROJETS_LISTER (la liste), pour l'écran comme pour l'API ; PROJET_SAISIR_RESTE_A_FAIRE
 * et PROJET_SAISIR_POINT_HEBDO (matrice des droits, security.md § 3) : le chef de projet sur ses projets seulement, ni le directeur ni l'administrateur.
 * Périmètre : CP sur ses projets, DP sur tous, administrateur aucun. Refus par défaut : sans profil reconnu, tout est refusé.
 *
 * @extends Voter<string, ProjetAvecResponsable|null>
 */
final class ProjetVoter extends Voter
{
    public const string VOIR = 'PROJET_VOIR';
    public const string LISTER = 'PROJETS_LISTER';
    public const string SAISIR_RESTE_A_FAIRE = 'PROJET_SAISIR_RESTE_A_FAIRE';

    public const string SAISIR_POINT_HEBDO = 'PROJET_SAISIR_POINT_HEBDO';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::LISTER === $attribute || (\in_array($attribute, [self::VOIR, self::SAISIR_RESTE_A_FAIRE, self::SAISIR_POINT_HEBDO], true) && $subject instanceof ProjetAvecResponsable);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof UtilisateurSecurise) {
            return false;
        }
        if (\in_array($attribute, [self::SAISIR_RESTE_A_FAIRE, self::SAISIR_POINT_HEBDO], true) && Role::ChefDeProjet !== $utilisateur->utilisateur->role) {
            return false;
        }
        $perimetre = $utilisateur->utilisateur->perimetreProjets();

        return $subject instanceof ProjetAvecResponsable ? $perimetre->autorise($subject->chefProjetCode()) : !$perimetre->estVide();
    }
}
