<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Web\Coque;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// Barre latérale (maquettes accueil-chef-de-projet, accueil-directeur) : les entrées suivent les droits, pas le rôle.
// Aucune entrée vers un écran non livré (Point hebdomadaire, Staffing, Finance) : pas de lien mort.
#[AsTwigComponent('Coque:Menu', template: 'components/Coque/Menu.html.twig')]
final class Menu
{
    /** [libellé, route, icône, droit requis (null : tous), préfixe des routes qui activent l'entrée]. */
    private const array PRINCIPALES = [
        ['Accueil', 'accueil', 'accueil', null, 'accueil'],
        ['Projets', 'projets', 'projets', 'PROJETS_LISTER', 'projet'],
    ];

    private const array ADMINISTRATION = [
        ['Imports', 'imports', 'imports', 'IMPORTER', 'imports'],
        ['Correspondances', 'correspondances', 'correspondances', 'IMPORTER', 'correspondances'],
    ];

    public string $routeCourante = '';

    public function __construct(private readonly AuthorizationCheckerInterface $droits) {}

    /** @return list<EntreeMenu> */
    public function entrees(): array
    {
        return $this->construire(self::PRINCIPALES);
    }

    /** @return list<EntreeMenu> */
    public function entreesAdministration(): array
    {
        return $this->construire(self::ADMINISTRATION);
    }

    /**
     * @param list<array{string, string, string, string|null, string}> $definitions
     *
     * @return list<EntreeMenu>
     */
    private function construire(array $definitions): array
    {
        $entrees = [];
        foreach ($definitions as [$libelle, $route, $icone, $droit, $prefixe]) {
            if (null === $droit || $this->droits->isGranted($droit)) {
                $entrees[] = new EntreeMenu($libelle, $route, $icone, str_starts_with($this->routeCourante, $prefixe));
            }
        }

        return $entrees;
    }
}
