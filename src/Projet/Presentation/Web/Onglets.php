<?php

declare(strict_types=1);

// Story: US-064

namespace App\Projet\Presentation\Web;

use App\Projet\Domain\ProjetConsomme;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** Barre d'onglets commune aux pages de la fiche projet ; l'onglet actif se déduit de la route demandée. */
#[AsTwigComponent('Onglets', template: 'components/Onglets.html.twig')]
final class Onglets
{
    public ProjetConsomme $projet;

    /** Valeur de l'onglet actif ; à fournir quand la route demandée n'est pas celle de la page (composant Live rendu sur /_components). */
    public ?string $actif = null;

    public function __construct(private readonly RequestStack $requetes, private readonly DroitProjets $droit) {}

    /** @return list<array{onglet: OngletProjet, actif: bool}> */
    public function entrees(): array
    {
        $actif = null === $this->actif
            ? OngletProjet::depuisRoute($this->requetes->getCurrentRequest()?->attributes->getString('_route'))
            : OngletProjet::tryFrom($this->actif);

        return array_map(
            static fn(OngletProjet $onglet): array => ['onglet' => $onglet, 'actif' => $onglet === $actif],
            OngletProjet::visibles($this->droit->peutSaisirPointHebdo($this->projet)),
        );
    }
}
