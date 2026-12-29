<?php

declare(strict_types=1);

// Story: US-003, US-007, US-011

namespace App\Projet\Presentation;

use App\Shared\Domain\ProjetAvecResponsable;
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

    /** @throws AccessDeniedException */
    public function exigerVoir(ProjetAvecResponsable $projet): void
    {
        if (!$this->autorisations->isGranted('PROJET_VOIR', $projet)) {
            throw new AccessDeniedException();
        }
    }

    /** @throws AccessDeniedException */
    public function exigerSaisirResteAFaire(ProjetAvecResponsable $projet): void
    {
        if (!$this->autorisations->isGranted('PROJET_SAISIR_RESTE_A_FAIRE', $projet)) {
            throw new AccessDeniedException();
        }
    }

    /** @throws AccessDeniedException */
    public function exigerSaisirPointHebdo(ProjetAvecResponsable $projet): void
    {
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
}
