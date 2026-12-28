<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Application;

use App\Acces\Domain\PreferenceRepository;
use App\Acces\Domain\Theme;

/** Le thème à appliquer à la requête en cours : celui de la personne connectée, clair sinon. */
final readonly class ThemeCourantHandler
{
    public function __construct(private UtilisateurCourant $utilisateurCourant, private PreferenceRepository $preferences) {}

    public function __invoke(): Theme
    {
        $utilisateur = $this->utilisateurCourant->obtenir();

        return null === $utilisateur ? Theme::parDefaut() : $this->preferences->themeDe($utilisateur->code);
    }
}
