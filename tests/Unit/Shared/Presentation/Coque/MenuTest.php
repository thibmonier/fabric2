<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation\Coque;

use App\Shared\Presentation\Web\Coque\EntreeMenu;
use App\Shared\Presentation\Web\Coque\Menu;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

// US-028 : les entrées de la barre latérale dépendent des droits (is_granted), jamais du rôle en dur.
final class MenuTest extends TestCase
{
    public function testUnChefDeProjetVoitAccueilEtProjetsSansAdministration(): void
    {
        $menu = $this->menu(['PROJETS_LISTER'], 'accueil');

        self::assertSame(['Accueil', 'Projets'], $this->libelles($menu->entrees()));
        self::assertSame([], $menu->entreesAdministration());
    }

    public function testUnAdministrateurVoitImportsEtCorrespondancesDansLaSectionAdministration(): void
    {
        $menu = $this->menu(['IMPORTER'], 'imports');

        self::assertSame(['Accueil'], $this->libelles($menu->entrees()));
        self::assertSame(['Imports', 'Correspondances'], $this->libelles($menu->entreesAdministration()));
    }

    public function testSeuleLEntreeDeLaPageCouranteEstActive(): void
    {
        $menu = $this->menu(['PROJETS_LISTER'], 'projet_voir');

        self::assertSame(['Projets'], $this->libelles(array_filter($menu->entrees(), static fn(EntreeMenu $e): bool => $e->active)));
    }

    public function testLesSousPagesDImportsActiventImports(): void
    {
        $menu = $this->menu(['IMPORTER'], 'imports_suivi');

        self::assertSame(['Imports'], $this->libelles(array_filter($menu->entreesAdministration(), static fn(EntreeMenu $e): bool => $e->active)));
    }

    public function testChaqueEntreeADeLIconeEtUneRoute(): void
    {
        $menu = $this->menu(['PROJETS_LISTER', 'IMPORTER'], 'accueil');

        foreach ([...$menu->entrees(), ...$menu->entreesAdministration()] as $entree) {
            self::assertNotSame('', $entree->icone, $entree->libelle);
            self::assertNotSame('', $entree->route, $entree->libelle);
        }
    }

    /** @param list<string> $droits */
    private function menu(array $droits, string $route): Menu
    {
        $autorisations = new class ($droits) implements AuthorizationCheckerInterface {
            /** @param list<string> $droits */
            public function __construct(private readonly array $droits) {}

            public function isGranted(mixed $attribute, mixed $subject = null, ?AccessDecision $accessDecision = null): bool
            {
                return \in_array($attribute, $this->droits, true);
            }
        };
        $menu = new Menu($autorisations);
        $menu->routeCourante = $route;

        return $menu;
    }

    /**
     * @param iterable<EntreeMenu> $entrees
     *
     * @return list<string>
     */
    private function libelles(iterable $entrees): array
    {
        return array_values(array_map(static fn(EntreeMenu $e): string => $e->libelle, [...$entrees]));
    }
}
