<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Presentation\Web;

use App\Projet\Domain\AlerteVue;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** `peut_traiter_alerte(alerte)` : le même droit que l'API (ALERTE_TRAITER) décide d'afficher les boutons ; `jeton_traitement_alerte()` : le jeton des formulaires d'accusé et de levée de report. */
final class TraitementAlerteExtension extends AbstractExtension
{
    public const string JETON = 'alerte_traiter';

    public function __construct(private readonly DroitProjets $droit, private readonly CsrfTokenManagerInterface $jetons) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('peut_traiter_alerte', fn(AlerteVue $alerte): bool => $this->droit->peutTraiterAlerte($alerte)),
            new TwigFunction('jeton_traitement_alerte', fn(): string => $this->jetons->getToken(self::JETON)->getValue()),
        ];
    }

    public function jetonValide(string $valeur): bool
    {
        return $this->jetons->isTokenValid(new CsrfToken(self::JETON, $valeur));
    }
}
