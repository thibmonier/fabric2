<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-010 : bloc Staffing de la fiche projet (CA-1 à CA-3, CA-5), état vide, droits, parité avec l'API.
final class StaffingEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testLeTableauMontreParSemaineLesJoursParPersonneAvecLeurProfil(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(0), '5');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(1), '5.5');

        $page = $this->ouvrir($projet);

        self::assertCount(8, $page->filter('[data-staffing] thead th[data-semaine]'));
        $ligne = $page->filter('[data-staffing] tr[data-personne]');
        self::assertCount(1, $ligne);
        self::assertStringContainsString('Dév. back', $ligne->filter('th')->text());
        self::assertStringNotContainsString('dev_back', $ligne->filter('th')->text(), 'Le libellé du profil, jamais son code.');
        self::assertSame('5 j ferme', $this->texte($ligne->filter('td[data-cellule]')->eq(0)));
        self::assertSame('5,5 j ferme', $this->texte($ligne->filter('td[data-cellule]')->eq(1)));
        self::assertSame('10,5 j', $this->texte($ligne->filter('[data-total-personne]')));
        self::assertCount(1, $page->filter('[data-staffing] caption'));
    }

    public function testLeProvisoireEstDistingueParUnLibelleEtPasSeulementParUneCouleur(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(0), '4', 'provisoire');

        $cellule = $this->ouvrir($projet)->filter('[data-staffing] tr[data-personne] td[data-cellule]')->eq(0);

        self::assertSame('4 j provisoire', $this->texte($cellule));
        self::assertCount(1, $cellule->filter('[data-provisoire]'));
        self::assertCount(0, $cellule->filter('[data-ferme]'));
    }

    public function testUneSemaineSansAffectationEstSignalee(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(0), '5');

        $page = $this->ouvrir($projet);

        $total = $page->filter('[data-staffing] tr[data-total-semaines] td');
        self::assertSame('5 j', $this->texte($total->eq(0)));
        self::assertSame('Aucune affectation', $this->texte($total->eq(1)));
        self::assertSame('Aucune affectation', $this->texte($page->filter('[data-staffing] tr[data-personne] td[data-cellule]')->eq(1)));
    }

    public function testUneAbsenceSeDitEnJoursSansAucunMotif(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(0), '5');
        $this->base->ajouterAbsence($julie, self::lundi(1), '5');

        $page = $this->ouvrir($projet);

        $cellule = $page->filter('[data-staffing] tr[data-personne] td[data-cellule]')->eq(1);
        self::assertSame('5 j absence', $this->texte($cellule));
        self::assertCount(1, $cellule->filter('[data-absence]'));
        self::assertStringNotContainsStringIgnoringCase('motif', $page->filter('[data-staffing]')->outerHtml());
    }

    public function testLeTableauParProfilCumuleFermeEtProvisoire(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev_back'), self::lundi(0), '5');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev_back'), self::lundi(0), '2', 'provisoire');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(0), '3');

        $profils = $this->ouvrir($projet)->filter('[data-staffing-profils] tr[data-profil]');

        self::assertCount(2, $profils);
        self::assertSame('Dév. back', trim($profils->eq(0)->filter('th')->text()));
        self::assertSame('5 j ferme · 2 j provisoire', $this->texte($profils->eq(0)->filter('td')->eq(0)));
        self::assertSame('7 j', $this->texte($profils->eq(0)->filter('[data-total-profil]')));
    }

    public function testSansAffectationLEtatVideEstExplicite(): void
    {
        $projet = $this->base->creerProjet();

        $page = $this->ouvrir($projet);

        self::assertStringContainsString('Aucune affectation sur les 8 prochaines semaines.', $page->filter('[data-staffing-vide]')->text());
        self::assertCount(0, $page->filter('[data-staffing] table'));
    }

    public function testLEcranRefuseLeChefDeProjetDUnAutreProjet(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);

        $this->client->request('GET', '/projets/' . $projet . '/staffing');

        self::assertResponseStatusCodeSame(404);
    }

    public function testLEcranEtLApiDisentLaMemeChose(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(0), '5');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(3), '2.5', 'provisoire');
        $page = $this->ouvrir($projet);
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing', server: ['HTTP_ACCEPT' => 'application/json']);
        /** @var array{personnes: list<array{nom: string, totalAffecte: string}>, semaines: list<array{numero: int}>} $api */
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(array_column($api['semaines'], 'numero'), array_map(static fn(string $n): int => (int) $n, $page->filter('[data-staffing] thead th[data-semaine]')->each(static fn(Crawler $n): string => (string) $n->attr('data-semaine'))));
        self::assertCount(\count($api['personnes']), $page->filter('[data-staffing] tr[data-personne]'));
        self::assertSame('7,5 j', $this->texte($page->filter('[data-total-personne]')));
        self::assertSame('7.50', $api['personnes'][0]['totalAffecte']);
    }

    public function testLeMenuMarqueStaffingCommeEntreeActiveSousLaFicheProjet(): void
    {
        $page = $this->ouvrir($this->base->creerProjet());

        $actif = $page->filter('nav[aria-label="Navigation principale"] a[aria-current=page]');
        self::assertCount(1, $actif);
        self::assertSame('Staffing', $this->texte($actif));
        self::assertSame('Fiche projet', $this->texte($page->filter('nav[aria-label="Navigation principale"] [data-menu-section=principale] li a')->eq(2)));
    }

    public function testLEnteteReprendLeFilDArianeLeTitreLeSousTitreEtLeBoutonDeDeclaration(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev_back'), self::lundi(0), '5');

        $page = $this->ouvrir($projet);

        $fil = $page->filter('nav[aria-label="Fil d’Ariane"]');
        self::assertSame('Accueil › Projets › Projet 1 › Staffing', $this->texte($fil));
        self::assertCount(1, $fil->filter('a[data-retour-fiche]'));
        self::assertSame('Staffing — Projet 1', $this->texte($page->filter('h1')));
        self::assertStringContainsString('Forfait', $this->texte($page->filter('.titre-page__sous-titre')));
        self::assertStringContainsString('huit semaines, du lundi', $this->texte($page->filter('.titre-page__sous-titre')));
        $bouton = $page->filter('.titre-page__actions a[href="#titre-declaration-besoin"]');
        self::assertSame('Déclarer un besoin', trim(str_replace('+', '', $this->texte($bouton))));
    }

    // Audit UX S7 n° 5 : une zone qui défile sans élément focusable doit s'atteindre au clavier (WCAG 2.1.1).
    public function testLesZonesDeTableauDefilantesSontAtteignablesAuClavier(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev_back'), self::lundi(0), '5');

        $zones = $this->ouvrir($projet)->filter('.table-donnees__zone');

        self::assertGreaterThan(0, \count($zones));
        foreach ($zones->each(static fn(Crawler $z): array => [$z->attr('tabindex'), $z->attr('role'), $z->attr('aria-label')]) as [$tabindex, $role, $nom]) {
            self::assertSame(['0', 'region'], [$tabindex, $role]);
            self::assertNotSame('', $nom);
        }
    }

    public function testLesProfilsDesTableauxPortentLeurLibelleJamaisLeCode(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('chef-de-projet'), self::lundi(0), '2.5');

        $page = $this->ouvrir($projet);

        self::assertSame('Chef de projet', $this->texte($page->filter('[data-staffing-profils] tr[data-profil] th')));
        self::assertStringContainsString('Chef de projet', $this->texte($page->filter('[data-staffing] tr[data-personne] th')));
        self::assertStringNotContainsString('chef-de-projet', $this->texte($page->filter('[data-staffing], [data-staffing-profils]')));
    }

    private function ouvrir(string $projet): Crawler
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $page = $this->client->request('GET', '/projets/' . $projet . '/staffing');
        self::assertResponseIsSuccessful();

        return $page;
    }

    private function texte(Crawler $noeud): string
    {
        return trim(preg_replace('/\s+/u', ' ', $noeud->text()) ?? '');
    }

    private static function lundi(int $decalage): string
    {
        return (HorlogeFigee::relatif('monday this week'))->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }
}
