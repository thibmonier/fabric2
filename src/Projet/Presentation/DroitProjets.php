<?php

declare(strict_types=1);

// Story: US-003, US-007, US-011, US-014, US-015, US-018, US-054, US-056, US-060, US-070

namespace App\Projet\Presentation;

use App\Shared\Domain\ProjetAvecResponsable;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** Mêmes droits (ProjetVoter) pour le contrôleur de l'écran et les providers de l'API. */
final readonly class DroitProjets
{
    public function __construct(private AuthorizationCheckerInterface $autorisations) {}

    /** @throws AccessDeniedException */
    public function exigerListe(): void
    {
        if (!$this->autorisations->isGranted('PROJETS_LISTER')) {
            throw new AccessDeniedException();
        }
    }

    /**
     * Accueil des projets et liste des alertes : outils de pilotage du chef de projet et du directeur. L'administrateur lit les projets
     * (`exigerListe`, US-065) sans piloter : son accueil est à part et la liste des alertes lui reste fermée (décision au plus sûr).
     *
     * @throws AccessDeniedException
     */
    public function exigerPiloter(): void
    {
        if (!$this->autorisations->isGranted('PROJETS_PILOTER')) {
            throw new AccessDeniedException();
        }
    }

    /** Le bloc « Décisions à prendre » : le directeur seul, à l'écran comme dans l'API. */
    public function peutVoirDecisions(): bool
    {
        return $this->autorisations->isGranted('DECISIONS_VOIR');
    }

    /** État du contrôle périodique des alertes (US-056) : directeur et administrateur. @throws AccessDeniedException */
    public function exigerVoirControleAlertes(): void
    {
        if (!$this->peutVoirControleAlertes()) {
            throw new AccessDeniedException();
        }
    }

    /** Sans lever d'exception : le bandeau de l'accueil n'est pour qui peut lire l'état du contrôle. */
    public function peutVoirControleAlertes(): bool
    {
        return $this->autorisations->isGranted('CONTROLE_ALERTES_VOIR');
    }

    /** Privée : un écran ou une API de projet passe par `exigerVoirOuIgnorer` (404 hors périmètre, US-065). @throws AccessDeniedException */
    private function exigerVoir(ProjetAvecResponsable $projet): void
    {
        if (!$this->autorisations->isGranted('PROJET_VOIR', $projet)) {
            throw new AccessDeniedException();
        }
    }

    /**
     * Pour une ressource qu'on atteint par son propre identifiant (alerte, arbitrage) : hors périmètre, elle « n'existe pas » (404),
     * pour ne pas révéler son existence. Le refus par défaut reste celui du voter.
     *
     * @throws NotFoundHttpException
     */
    public function exigerVoirOuIgnorer(ProjetAvecResponsable $projet): void
    {
        try {
            $this->exigerVoir($projet);
        } catch (AccessDeniedException) {
            // Sans `previous` : le pare-feu remonte la chaîne et rétablirait un 403.
            throw new NotFoundHttpException('Ressource introuvable.');
        }
    }

    /** Hors périmètre : 404 ; 403 pour qui voit le projet sans pouvoir agir. @throws AccessDeniedException @throws NotFoundHttpException */
    public function exigerSaisirResteAFaire(ProjetAvecResponsable $projet): void
    {
        $this->exigerVoirOuIgnorer($projet);
        if (!$this->autorisations->isGranted('PROJET_SAISIR_RESTE_A_FAIRE', $projet)) {
            throw new AccessDeniedException();
        }
    }

    /** Hors périmètre : 404 ; 403 pour qui voit le projet sans pouvoir agir. @throws AccessDeniedException @throws NotFoundHttpException */
    public function exigerSaisirPointHebdo(ProjetAvecResponsable $projet): void
    {
        $this->exigerVoirOuIgnorer($projet);
        if (!$this->autorisations->isGranted('PROJET_SAISIR_POINT_HEBDO', $projet)) {
            throw new AccessDeniedException();
        }
    }

    /** Sans lever d'exception : la fiche n'active « Remplir le point hebdomadaire » que pour qui peut le saisir. */
    public function peutSaisirPointHebdo(ProjetAvecResponsable $projet): bool
    {
        return $this->autorisations->isGranted('PROJET_SAISIR_POINT_HEBDO', $projet);
    }

    /** Sans lever d'exception : l'écran n'affiche le formulaire de saisie qu'à qui peut saisir. */
    public function peutSaisirResteAFaire(ProjetAvecResponsable $projet): bool
    {
        return $this->autorisations->isGranted('PROJET_SAISIR_RESTE_A_FAIRE', $projet);
    }

    /** Hors périmètre : 404 ; 403 pour qui voit le projet sans pouvoir agir. @throws AccessDeniedException @throws NotFoundHttpException */
    public function exigerNoter(ProjetAvecResponsable $projet): void
    {
        $this->exigerVoirOuIgnorer($projet);
        if (!$this->peutNoter($projet)) {
            throw new AccessDeniedException();
        }
    }

    /** Sans lever d'exception : l'écran n'affiche le formulaire de saisie qu'à qui peut noter. */
    public function peutNoter(ProjetAvecResponsable $projet): bool
    {
        return $this->autorisations->isGranted('PROJET_NOTER', $projet);
    }

    /** Hors périmètre : 404 ; 403 pour qui voit le projet sans pouvoir agir. @throws AccessDeniedException @throws NotFoundHttpException */
    public function exigerDemanderArbitrage(ProjetAvecResponsable $projet): void
    {
        $this->exigerVoirOuIgnorer($projet);
        if (!$this->peutDemanderArbitrage($projet)) {
            throw new AccessDeniedException();
        }
    }

    /** Aussi le droit de retirer une demande non tranchée. */
    public function peutDemanderArbitrage(ProjetAvecResponsable $projet): bool
    {
        return $this->autorisations->isGranted('PROJET_DEMANDER_ARBITRAGE', $projet);
    }

    /** Hors périmètre : 404 ; 403 pour qui voit le projet sans pouvoir agir. @throws AccessDeniedException @throws NotFoundHttpException */
    public function exigerRepondreArbitrage(ProjetAvecResponsable $projet): void
    {
        $this->exigerVoirOuIgnorer($projet);
        if (!$this->peutRepondreArbitrage($projet)) {
            throw new AccessDeniedException();
        }
    }

    public function peutRepondreArbitrage(ProjetAvecResponsable $projet): bool
    {
        return $this->autorisations->isGranted('PROJET_REPONDRE_ARBITRAGE', $projet);
    }

    /** Hors périmètre : 404 ; 403 pour qui voit le projet sans pouvoir agir. @throws AccessDeniedException @throws NotFoundHttpException */
    public function exigerDeclarerBesoin(ProjetAvecResponsable $projet): void
    {
        $this->exigerVoirOuIgnorer($projet);
        if (!$this->peutDeclarerBesoin($projet)) {
            throw new AccessDeniedException();
        }
    }

    /** Aussi le droit de supprimer un besoin déclaré. */
    public function peutDeclarerBesoin(ProjetAvecResponsable $projet): bool
    {
        return $this->autorisations->isGranted('PROJET_DECLARER_BESOIN', $projet);
    }

    /**
     * Hors périmètre : 404 (le projet « n'existe pas ») ; 403 seulement pour qui le voit sans pouvoir le gérer (le directeur).
     *
     * @throws AccessDeniedException
     * @throws NotFoundHttpException
     */
    public function exigerGererRisques(ProjetAvecResponsable $projet): void
    {
        $this->exigerVoirOuIgnorer($projet);
        if (!$this->peutGererRisques($projet)) {
            throw new AccessDeniedException();
        }
    }

    /** Aussi le droit de modifier et de clore un risque ; le directeur les lit seulement. */
    public function peutGererRisques(ProjetAvecResponsable $projet): bool
    {
        return $this->autorisations->isGranted('PROJET_GERER_RISQUES', $projet);
    }

    /**
     * Hors périmètre : 404 ; 403 seulement pour qui voit l'alerte sans pouvoir la traiter (le directeur).
     *
     * @throws AccessDeniedException
     * @throws NotFoundHttpException
     */
    public function exigerTraiterAlerte(ProjetAvecResponsable $projet): void
    {
        $this->exigerVoirOuIgnorer($projet);
        if (!$this->peutTraiterAlerte($projet)) {
            throw new AccessDeniedException();
        }
    }

    /** Accuser, reporter ou lever un report : le chef de projet responsable seulement (le directeur lit). */
    public function peutTraiterAlerte(ProjetAvecResponsable $projet): bool
    {
        return $this->autorisations->isGranted('ALERTE_TRAITER', $projet);
    }

    /**
     * Préparer le point CP / DP : le directeur seul (appels IA facturés). L'administrateur, qui voit le projet, reçoit 403 ; pour tout autre
     * cas, dont le chef de projet responsable, le projet « n'existe pas » (404) : la préparation est un outil du directeur, sa route ne se devine pas.
     *
     * @throws AccessDeniedException
     * @throws NotFoundHttpException
     */
    public function exigerPreparerPoint(ProjetAvecResponsable $projet): void
    {
        if ($this->peutPreparerPoint($projet)) {
            return;
        }
        // Voit le projet sans pouvoir y saisir le point : seul l'administrateur (le directeur prépare, le chef responsable saisit).
        if ($this->autorisations->isGranted('PROJET_VOIR', $projet) && !$this->autorisations->isGranted('PROJET_SAISIR_POINT_HEBDO', $projet)) {
            throw new AccessDeniedException();
        }

        throw new NotFoundHttpException('Ressource introuvable.');
    }

    /** Sans lever d'exception : l'écran n'affiche le bouton « Préparer le point » qu'à qui peut le demander. */
    public function peutPreparerPoint(ProjetAvecResponsable $projet): bool
    {
        return $this->autorisations->isGranted('PROJET_PREPARER_POINT', $projet);
    }
}
