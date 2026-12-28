<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Web\Coque;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// En-tête de la coque (maquettes menu-utilisateur, accueil-chef-de-projet) : recherche, fraîcheur, thème, identité.
#[AsTwigComponent('Coque:Entete', template: 'components/Coque/Entete.html.twig')]
final class Entete
{
    public string $nom = '';

    public string $role = '';

    /** Valeur de data-theme (« light » ou « dark »), pour marquer l'option active. */
    public string $theme = 'light';

    /** Chemin à retrouver après un changement de thème. */
    public string $retour = '/accueil';

    /** Terme de recherche à réafficher (liste des projets filtrée). */
    public string $recherche = '';

    /** Initiales du nom affiché : première lettre des deux premiers mots. */
    public function initiales(): string
    {
        $mots = preg_split('/\s+/u', trim($this->nom), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode('', array_map(
            static fn(string $mot): string => mb_strtoupper(mb_substr($mot, 0, 1)),
            \array_slice($mots, 0, 2),
        ));
    }
}
