<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation\Coque;

use App\Shared\Presentation\Web\Coque\DernierProjetConsulte;
use App\Shared\Presentation\Web\Coque\EntreeMenu;
use App\Shared\Presentation\Web\Coque\Menu;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

// US-028 : les entrées de la barre latérale dépendent des droits (is_granted), jamais du rôle en dur.
final class MenuTest extends TestCase
{
    public function testUnChefDeProjetVoitAccueilProjetsFicheEtPointHebdomadaireSansAdministration(): void
    {
        $menu = $this->menu(['PROJETS_LISTER'], 'accueil');

        self::assertSame(['Accueil', 'Projets', 'Fiche projet', 'Point hebdomadaire'], $this->libelles($menu->entrees()));
        self::assertSame([], $menu->entreesAdministration());
    }

    public function testLeDirecteurNaNiFicheNiPointHebdomadaireCarSesEcransNeSontPasLivres(): void
    {
        $menu = $this->menu(['PROJETS_LISTER', 'DECISIONS_VOIR'], 'accueil');

        self::assertSame(['Accueil', 'Projets'], $this->libelles($menu->entrees()));
    }

    public function testFicheEtPointHebdomadaireOuvrentLeDernierProjetConsulteSinonLaListe(): void
    {
        $sans = $this->menu(['PROJETS_LISTER'], 'accueil')->entrees();
        self::assertSame(['projets', 'projets'], [$sans[2]->route, $sans[3]->route]);

        $avec = $this->menu(['PROJETS_LISTER'], 'accueil', 'abc-123')->entrees();
        self::assertSame(['projet_voir', 'projet_point_hebdo'], [$avec[2]->route, $avec[3]->route]);
        self::assertSame(['id' => 'abc-123'], $avec[2]->parametres);
        self::assertSame(['id' => 'abc-123'], $avec[3]->parametres);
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

        self::assertSame(['Fiche projet'], $this->libelles(array_filter($menu->entrees(), static fn(EntreeMenu $e): bool => $e->active)));
        self::assertSame(['Point hebdomadaire'], $this->libelles(array_filter($this->menu(['PROJETS_LISTER'], 'projet_point_hebdo')->entrees(), static fn(EntreeMenu $e): bool => $e->active)));
        self::assertSame(['Projets'], $this->libelles(array_filter($this->menu(['PROJETS_LISTER'], 'projets')->entrees(), static fn(EntreeMenu $e): bool => $e->active)));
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
    private function menu(array $droits, string $route, ?string $dernierProjet = null): Menu
    {
        $autorisations = new class ($droits) implements AuthorizationCheckerInterface {
            /** @param list<string> $droits */
            public function __construct(private readonly array $droits) {}

            public function isGranted(mixed $attribute, mixed $subject = null, ?AccessDecision $accessDecision = null): bool
            {
                return \in_array($attribute, $this->droits, true);
            }
        };
        $requetes = new RequestStack();
        $requete = new Request();
        $requete->setSession(new Session(new MockArraySessionStorage()));
        $requetes->push($requete);
        $dernier = new DernierProjetConsulte($requetes);
        if (null !== $dernierProjet) {
            $dernier->memoriser($dernierProjet);
        }
        $menu = new Menu($autorisations, $dernier);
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
