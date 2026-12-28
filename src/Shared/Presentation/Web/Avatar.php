<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Web;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// Pastille d'initiales des maquettes (en-tête 36 px, liste des profils 40 px, Mon compte 56 px) : décorative, le nom est dit à côté.
#[AsTwigComponent('Avatar', template: 'components/Avatar.html.twig')]
final class Avatar
{
    public string $nom = '';

    /** Diamètre en pixels : 36, 40 ou 56 (cf. avatar.css). */
    public int $taille = 36;

    /** Première lettre des deux premiers mots du nom. */
    public function initiales(): string
    {
        $mots = preg_split('/\s+/u', trim($this->nom), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode('', array_map(
            static fn(string $mot): string => mb_strtoupper(mb_substr($mot, 0, 1)),
            \array_slice($mots, 0, 2),
        ));
    }

    public function classeDeTaille(): string
    {
        return 'avatar--' . $this->taille;
    }
}
