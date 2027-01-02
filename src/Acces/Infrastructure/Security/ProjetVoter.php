<?php

declare(strict_types=1);

// Story: US-003, US-007, US-011, US-014, US-015, US-018, US-054, US-060, US-070

namespace App\Acces\Infrastructure\Security;

use App\Acces\Domain\Role;
use App\Shared\Domain\ProjetAvecResponsable;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * PROJET_VOIR (un projet) et PROJETS_LISTER (la liste), pour l'écran comme pour l'API ; PROJET_SAISIR_RESTE_A_FAIRE
 * et PROJET_SAISIR_POINT_HEBDO (matrice des droits, security.md § 3) : le chef de projet sur ses projets seulement, ni le directeur ni l'administrateur ;
 * PROJET_DEMANDER_ARBITRAGE (et retirer une demande) : le chef de projet sur ses projets ; PROJET_REPONDRE_ARBITRAGE : le directeur seul ;
 * PROJET_DECLARER_BESOIN (déclarer ou supprimer un besoin de staffing, US-047) : le chef de projet sur ses projets seulement ;
 * PROJET_GERER_RISQUES (déclarer, modifier ou clore un risque majeur, US-060) : le chef de projet sur ses projets seulement, le directeur les lit (PROJET_VOIR) ;
 * ALERTE_TRAITER (accuser ou reporter une alerte, US-054) : le chef de projet sur ses projets seulement, le directeur lit sans traiter ;
 * PROJET_NOTER (fil de notes partagé) : même périmètre que PROJET_VOIR, le directeur écrit donc sur tous les projets ;
 * PROJET_PREPARER_POINT (préparation du point CP / DP par l'IA, US-070) : le directeur ou l'administrateur, sur les projets de leur périmètre (l'administrateur n'en a aucun) ;
 * DECISIONS_VOIR (bloc « Décisions à prendre » de l'accueil, écran et API) : le directeur seul.
 * Périmètre : CP sur ses projets, DP sur tous, administrateur aucun. Refus par défaut : sans profil reconnu, tout est refusé.
 *
 * @extends Voter<string, ProjetAvecResponsable|null>
 */
final class ProjetVoter extends Voter
{
    public const string VOIR = 'PROJET_VOIR';
    public const string LISTER = 'PROJETS_LISTER';
    public const string SAISIR_RESTE_A_FAIRE = 'PROJET_SAISIR_RESTE_A_FAIRE';
    public const string NOTER = 'PROJET_NOTER';
    public const string DEMANDER_ARBITRAGE = 'PROJET_DEMANDER_ARBITRAGE';
    public const string REPONDRE_ARBITRAGE = 'PROJET_REPONDRE_ARBITRAGE';
    public const string DECLARER_BESOIN = 'PROJET_DECLARER_BESOIN';
    public const string GERER_RISQUES = 'PROJET_GERER_RISQUES';
    public const string TRAITER_ALERTE = 'ALERTE_TRAITER';

    public const string DECISIONS = 'DECISIONS_VOIR';
    public const string SAISIR_POINT_HEBDO = 'PROJET_SAISIR_POINT_HEBDO';
    public const string PREPARER_POINT = 'PROJET_PREPARER_POINT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::LISTER === $attribute || self::DECISIONS === $attribute || (\in_array($attribute, [self::VOIR, self::NOTER, self::SAISIR_RESTE_A_FAIRE, self::DEMANDER_ARBITRAGE, self::REPONDRE_ARBITRAGE, self::SAISIR_POINT_HEBDO, self::DECLARER_BESOIN, self::GERER_RISQUES, self::TRAITER_ALERTE, self::PREPARER_POINT], true) && $subject instanceof ProjetAvecResponsable);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof UtilisateurSecurise) {
            return false;
        }
        $roleRequis = match ($attribute) {
            self::SAISIR_RESTE_A_FAIRE, self::SAISIR_POINT_HEBDO, self::DEMANDER_ARBITRAGE, self::DECLARER_BESOIN, self::GERER_RISQUES, self::TRAITER_ALERTE => Role::ChefDeProjet,
            self::REPONDRE_ARBITRAGE, self::DECISIONS => Role::Directeur,
            default => null,
        };
        if (null !== $roleRequis && $roleRequis !== $utilisateur->utilisateur->role) {
            return false;
        }
        if (self::PREPARER_POINT === $attribute && !\in_array($utilisateur->utilisateur->role, [Role::Directeur, Role::Administrateur], true)) {
            return false;
        }
        $perimetre = $utilisateur->utilisateur->perimetreProjets();

        return $subject instanceof ProjetAvecResponsable ? $perimetre->autorise($subject->chefProjetCode()) : !$perimetre->estVide();
    }
}
