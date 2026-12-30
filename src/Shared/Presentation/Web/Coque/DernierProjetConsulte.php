<?php

declare(strict_types=1);

// Story: US-028

namespace App\Shared\Presentation\Web\Coque;

use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Dernier projet dont la fiche ou le point hebdomadaire a été affiché dans cette session : les entrées « Fiche projet » et
 * « Point hebdomadaire » de la barre latérale l'ouvrent, ou la liste des projets à défaut. Seul l'identifiant est gardé :
 * le droit est revérifié à l'ouverture de l'écran.
 */
final readonly class DernierProjetConsulte
{
    private const string CLE = 'dernier_projet_consulte';

    public function __construct(private RequestStack $requetes) {}

    public function memoriser(string $projetId): void
    {
        $this->requetes->getSession()->set(self::CLE, $projetId);
    }

    public function identifiant(): ?string
    {
        $requete = $this->requetes->getCurrentRequest();
        if (null === $requete || !$requete->hasSession()) {
            return null;
        }
        $id = $requete->getSession()->get(self::CLE);

        return \is_string($id) ? $id : null;
    }
}
