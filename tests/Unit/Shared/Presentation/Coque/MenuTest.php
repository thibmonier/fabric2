<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation\Coque;

use App\Shared\Application\PointHebdoAOuvrir;
use App\Shared\Presentation\Web\Coque\DernierProjetConsulte;
use App\Shared\Presentation\Web\Coque\EntreeMenu;
use App\Shared\Presentation\Web\Coque\Menu;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

// US-028 : les entrées de la barre latérale dépendent des droits (is_granted), jamais du rôle en dur.
final class MenuTest extends TestCase
{
    public function testUnChefDeProjetVoitAccueilProjetsFicheEtPointHebdomadaireSansAdministration(): void
    {
        $menu = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'accueil');

        self::assertSame(['Accueil', 'Projets', 'Fiche projet', 'Staffing', 'Point hebdomadaire'], $this->libelles($menu->entrees()));
        self::assertSame([], $menu->entreesAdministration());
    }

    public function testLeDirecteurNaNiFicheNiPointHebdomadaireCarSesEcransNeSontPasLivres(): void
    {
        $menu = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER', 'DECISIONS_VOIR'], 'accueil');

        self::assertSame(['Accueil', 'Projets'], $this->libelles($menu->entrees()));
    }

    // US-057 (décision du PO du 01/01/2027) : les dashboards sont isolés des listes, dans une section « Dashboards » à part.
    public function testLeDirecteurVoitLesTroisDashboardsDansUneSectionDistincteDeLaListeDesProjets(): void
    {
        $menu = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER', 'DECISIONS_VOIR', 'BU_VOIR_PROJETS', 'BU_VOIR_STAFFING', 'BU_VOIR_FINANCE'], 'accueil');

        self::assertSame(['Accueil', 'Projets'], $this->libelles($menu->entrees()));
        self::assertSame(['Dashboard projets', 'Staffing et ressources', 'Finance'], $this->libelles($menu->entreesDashboards()));
        self::assertSame(['dashboard_projets', 'staffing_ressources', 'finance'], array_map(static fn(EntreeMenu $e): string => $e->route, $menu->entreesDashboards()));
    }

    // US-065 (décision du PO du 02/01/2027) : l'administrateur lit les projets, sans les entrées « de projet » du pilotage.
    public function testLAdministrateurVoitLaListeDesProjetsMaisNiFicheNiStaffingNiPointHebdomadaire(): void
    {
        $menu = $this->menu(['IMPORTER', 'PROJETS_LISTER', 'BU_VOIR_PROJETS', 'BU_VOIR_STAFFING', 'BU_VOIR_FINANCE'], 'accueil');

        self::assertSame(['Accueil', 'Projets'], $this->libelles($menu->entrees()));
        self::assertSame(['Dashboard projets', 'Staffing et ressources', 'Finance'], $this->libelles($menu->entreesDashboards()));
    }

    public function testLeChefDeProjetNeVoitAucuneSectionDashboards(): void
    {
        self::assertSame([], $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'accueil')->entreesDashboards());
    }

    public function testChaqueDashboardNeVoitQueCeQueSonDroitPermetEtSeuleLEntreeDeLEcranEstActive(): void
    {
        $menu = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER', 'DECISIONS_VOIR', 'BU_VOIR_FINANCE'], 'finance');

        self::assertSame(['Finance'], $this->libelles($menu->entreesDashboards()));
        self::assertSame(['Finance'], $this->libelles(array_filter($menu->entreesDashboards(), static fn(EntreeMenu $e): bool => $e->active)));
        self::assertSame([], array_filter($menu->entrees(), static fn(EntreeMenu $e): bool => $e->active));
        self::assertSame(['Dashboard projets'], $this->libelles(array_filter($this->menu(['BU_VOIR_PROJETS'], 'dashboard_projets')->entreesDashboards(), static fn(EntreeMenu $e): bool => $e->active)));
    }

    public function testLaFicheOuvreLeDernierProjetConsulteSinonLaListe(): void
    {
        // US-051 CA-6 : sans projet consulté, « Fiche projet » ouvre le premier projet du périmètre, la liste seulement quand le périmètre est vide.
        $sans = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'accueil')->entrees();
        self::assertSame(['projet_voir', ['id' => 'abc-123']], [$sans[2]->route, $sans[2]->parametres]);
        $vide = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'accueil', null, null)->entrees();
        self::assertSame('projets', $vide[2]->route);

        $avec = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'accueil', 'abc-123')->entrees();
        self::assertSame('projet_voir', $avec[2]->route);
        self::assertSame(['id' => 'abc-123'], $avec[2]->parametres);
    }

    // Écart maquette staffing-besoin : « Staffing » sous « Fiche projet », sur le dernier projet consulté, actif sur son écran.
    public function testStaffingOuvreLeDernierProjetEtSeMarqueActifSurSonEcran(): void
    {
        $entrees = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'projet_staffing', 'abc-123')->entrees();

        self::assertSame(['Staffing', 'projet_staffing', ['id' => 'abc-123'], true], [$entrees[3]->libelle, $entrees[3]->route, $entrees[3]->parametres, $entrees[3]->active]);
        self::assertFalse($entrees[2]->active);
    }

    // US-051 CA-6 : « Staffing » sans projet consulté ouvre le premier projet du chef de projet, jamais la liste ; une seule recherche pour les trois entrées de projet.
    public function testStaffingSansProjetConsulteOuvreLePremierProjetDuPerimetre(): void
    {
        $designe = new CompteurPointHebdo('premier-projet');

        $entrees = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'accueil', null, null, $designe)->entrees();

        self::assertSame(['projet_staffing', ['id' => 'premier-projet']], [$entrees[3]->route, $entrees[3]->parametres]);
        self::assertSame(1, $designe->appels, 'Fiche, Staffing et Point hebdomadaire partagent une seule recherche.');
    }

    public function testStaffingSansProjetNiPerimetreOuvreLaListeDesProjets(): void
    {
        $entrees = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'accueil', null, null)->entrees();

        self::assertSame('projets', $entrees[3]->route);
    }

    public function testStaffingAvecUnProjetConsulteNeCherchePasDeProjet(): void
    {
        $designe = new CompteurPointHebdo('xyz-789');

        $entrees = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'projet_point_hebdo', 'abc-123', null, $designe)->entrees();

        self::assertSame(['id' => 'abc-123'], $entrees[3]->parametres);
        self::assertSame(0, $designe->appels);
    }

    // US-042 CA-2 et CA-3 : le point hebdomadaire ouvre le projet que le service désigne, jamais la liste des projets.
    public function testLePointHebdomadaireOuvreLeProjetADesigner(): void
    {
        $entrees = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'accueil', null, 'xyz-789')->entrees();

        self::assertSame(['projet_point_hebdo', ['id' => 'xyz-789']], [$entrees[4]->route, $entrees[4]->parametres]);
    }

    public function testLePointHebdomadaireDEcranGardeLeProjetOuvertSansRequeteDeplus(): void
    {
        $designe = new CompteurPointHebdo('xyz-789');
        $entrees = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'projet_point_hebdo', 'abc-123', null, $designe)->entrees();

        self::assertSame(['id' => 'abc-123'], $entrees[4]->parametres);
        self::assertSame(0, $designe->appels);
    }

    // Périmètre vide : aucun point à ouvrir, la liste des projets (état vide) reste la seule page utile.
    public function testSansProjetDansLePerimetreLEntreePointHebdomadaireOuvreLaListe(): void
    {
        $entrees = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'accueil', null, null)->entrees();

        self::assertSame('projets', $entrees[4]->route);
    }

    public function testUnAdministrateurVoitImportsEtCorrespondancesDansLaSectionAdministration(): void
    {
        $menu = $this->menu(['IMPORTER'], 'imports');

        self::assertSame(['Accueil'], $this->libelles($menu->entrees()));
        self::assertSame(['Imports', 'Correspondances'], $this->libelles($menu->entreesAdministration()));
    }

    public function testSeuleLEntreeDeLaPageCouranteEstActive(): void
    {
        $menu = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'projet_voir');

        self::assertSame(['Fiche projet'], $this->libelles(array_filter($menu->entrees(), static fn(EntreeMenu $e): bool => $e->active)));
        self::assertSame(['Point hebdomadaire'], $this->libelles(array_filter($this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'projet_point_hebdo')->entrees(), static fn(EntreeMenu $e): bool => $e->active)));
        self::assertSame(['Projets'], $this->libelles(array_filter($this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER'], 'projets')->entrees(), static fn(EntreeMenu $e): bool => $e->active)));
    }

    public function testLesSousPagesDImportsActiventImports(): void
    {
        $menu = $this->menu(['IMPORTER'], 'imports_suivi');

        self::assertSame(['Imports'], $this->libelles(array_filter($menu->entreesAdministration(), static fn(EntreeMenu $e): bool => $e->active)));
    }

    public function testChaqueEntreeADeLIconeEtUneRoute(): void
    {
        $menu = $this->menu(['PROJETS_LISTER', 'PROJETS_PILOTER', 'IMPORTER'], 'accueil');

        foreach ([...$menu->entrees(), ...$menu->entreesAdministration()] as $entree) {
            self::assertNotSame('', $entree->icone, $entree->libelle);
            self::assertNotSame('', $entree->route, $entree->libelle);
        }
    }

    /** @param list<string> $droits */
    private function menu(array $droits, string $route, ?string $dernierProjet = null, ?string $aOuvrir = 'abc-123', ?CompteurPointHebdo $designe = null): Menu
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
        $menu = new Menu($autorisations, $dernier, $designe ?? new CompteurPointHebdo($aOuvrir));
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

final class CompteurPointHebdo implements PointHebdoAOuvrir
{
    public int $appels = 0;

    public function __construct(private readonly ?string $id) {}

    public function projetId(): ?string
    {
        ++$this->appels;

        return $this->id;
    }
}
