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

    /** Heure du dernier import appliqué (mention de fraîcheur) ; `null` tant qu'aucun n'a abouti. */
    public ?\DateTimeImmutable $dernierImport = null;

    /** La recherche de projets sert aux profils qui consultent des projets ; l'administrateur ne l'a pas. */
    public bool $avecRecherche = true;
}
