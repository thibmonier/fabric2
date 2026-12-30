<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Presentation\Web;

use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\ExplicationAlerte;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** `lien_action_alerte(alerte, explication)` : le Domain nomme l'action par un code, la présentation en fait un lien vers l'écran qui la résout. */
final class LienActionAlerteExtension extends AbstractExtension
{
    public function __construct(private readonly UrlGeneratorInterface $routes) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('lien_action_alerte', $this->lien(...))];
    }

    public function lien(AlerteVue $alerte, ExplicationAlerte $explication): string
    {
        $fiche = $this->routes->generate('projet_voir', ['id' => $alerte->projetId]);

        return match ($explication->action) {
            'reste_a_faire' => $fiche . '#titre-raf',
            'echeancier' => $fiche . '#titre-echeancier',
            'point_hebdo' => $this->routes->generate('projet_point_hebdo', ['id' => $alerte->projetId]),
            default => $fiche,
        };
    }
}
