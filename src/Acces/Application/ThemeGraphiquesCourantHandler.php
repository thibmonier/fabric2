<?php

declare(strict_types=1);

// Story: US-022

namespace App\Acces\Application;

use App\Acces\Domain\PreferenceRepository;
use App\Acces\Domain\Theme;

/** Le thème des graphiques de la requête en cours : celui de la personne connectée, clair sinon. */
final readonly class ThemeGraphiquesCourantHandler
{
    public function __construct(private UtilisateurCourant $utilisateurCourant, private PreferenceRepository $preferences) {}

    public function __invoke(): Theme
    {
        $utilisateur = $this->utilisateurCourant->obtenir();

        return null === $utilisateur ? Theme::parDefaut() : $this->preferences->themeGraphiquesDe($utilisateur->code);
    }
}
