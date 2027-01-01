<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-011 à US-013 : écran « Point hebdomadaire » (Live Component PointHebdo), droits et parité avec l'API.
final class PointHebdoEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const array AXES = ['delais', 'perimetre_qualite', 'budget', 'relation_client'];

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testLEcranAfficheLesQuatreSectionsEtLesChiffresImportes(): void
    {
        $projet = $this->projet();
        $this->ouvrir('camille-cp', $projet);

        $page = $this->client->getCrawler();
        $titres = $page->filter('h2')->each(static fn(Crawler $h): string => trim($h->text()));
        foreach (['1. Reste à faire', '2. Santé du projet', '3. Statut global', '4. Synthèse', 'Importé cette semaine'] as $titre) {
            self::assertContains($titre, $titres);
        }
        self::assertSame('98,00 j', trim($page->filter('[data-importe=consomme]')->text()));
        self::assertCount(4, $page->filter('fieldset[data-axe]'));
        self::assertSame(1, \count($page->filter('[data-publier]')));
        self::assertStringNotContainsString('style=', (string) $this->client->getResponse()->getContent());
    }

    public function testLesActionsEchuesSontComptees(): void
    {
        $projet = $this->projet();
        $this->base->ajouterRisque($projet, 'Échu', HorlogeFigee::relatif('today -3 days')->format('Y-m-d'));
        $this->base->ajouterRisque($projet, 'À venir', HorlogeFigee::relatif('today +9 days')->format('Y-m-d'));
        $this->ouvrir('camille-cp', $projet);

        self::assertSame('1 action échue', trim($this->client->getCrawler()->filter('[data-importe=actions-echues]')->text()));
    }

    public function testSansRisqueLesActionsEchuesDisentZeroJamaisNonAlimente(): void
    {
        $this->ouvrir('camille-cp', $this->projet());

        self::assertSame('Aucune action échue', trim($this->client->getCrawler()->filter('[data-importe=actions-echues]')->text()));
    }

    public function testLePremierPointProposeTousLesAxesSousControle(): void
    {
        $this->ouvrir('camille-cp', $this->projet());

        $coches = $this->client->getCrawler()->filter('fieldset[data-axe] input[type=radio]:checked')->each(static fn(Crawler $r): string => (string) $r->attr('value'));

        self::assertSame(['vert', 'vert', 'vert', 'vert'], $coches);
        self::assertSame('', trim($this->client->getCrawler()->filter('textarea#synthese')->text()));
    }

    public function testLeNouveauPointReprendLesValeursDeLaSemainePrecedente(): void
    {
        $projet = $this->projet();
        $this->insererPointPrecedent($projet);
        $this->ouvrir('camille-cp', $projet);

        $page = $this->client->getCrawler();

        self::assertSame('orange', $page->filter('fieldset[data-axe=perimetre_qualite] input[type=radio]:checked')->attr('value'));
        self::assertSame('baisse', $page->filter('select#tendance-perimetre_qualite option[selected]')->attr('value'));
        self::assertSame('Recette en cours', trim($page->filter('textarea#synthese')->text()));
        self::assertStringContainsString('semaine précédente : à surveiller, en baisse', (string) preg_replace('/\s+/u', ' ', $page->filter('fieldset[data-axe=perimetre_qualite] legend')->text()));
    }

    public function testLePublierEnregistreLePointCommeLApi(): void
    {
        $projet = $this->projet();
        $this->ouvrir('camille-cp', $projet);

        $this->appeler('publier', ['niveaux.budget' => 'orange', 'tendances.budget' => 'hausse', 'statutGlobal' => 'orange', 'synthese' => 'Tout va bien']);

        self::assertResponseIsSuccessful();
        self::assertSame('orange', $this->connexion->fetchOne('SELECT statut_affiche FROM point_hebdo'));
        self::assertSame(['hausse', 'orange'], $this->connexion->fetchNumeric("SELECT tendance, niveau FROM cotation WHERE axe = 'budget'"));
        self::assertSame('98.00', $this->connexion->fetchOne('SELECT consomme_jours FROM point_hebdo'));
        self::assertStringContainsString('Point publié', $this->client->getResponse()->getContent() ?: '');
    }

    public function testLEcranEtLApiEnregistrentLeMemePoint(): void
    {
        $projetEcran = $this->projet();
        $projetApi = $this->projet();
        $this->ouvrir('camille-cp', $projetEcran);
        $this->appeler('publier', ['niveaux.delais' => 'rouge', 'statutGlobal' => 'orange', 'justification' => 'Plan validé', 'synthese' => 'Note']);
        $cotations = array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => 'delais' === $axe ? 'rouge' : 'vert', 'tendance' => 'stable'], self::AXES);
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projetApi . '/points-hebdo', ['statutGlobal' => 'orange', 'justification' => 'Plan validé', 'synthese' => 'Note', 'cotations' => $cotations], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(201);

        $lire = fn(string $projet): array => [
            $this->connexion->fetchAssociative('SELECT statut_global, statut_affiche, justification, synthese, consomme_jours, reste_a_faire_jours, atterrissage_jours, saisi_par FROM point_hebdo WHERE projet_id = :p', ['p' => $projet]),
            $this->connexion->fetchAllAssociative('SELECT axe, niveau, tendance FROM cotation WHERE point_hebdo_id = (SELECT id FROM point_hebdo WHERE projet_id = :p) ORDER BY axe', ['p' => $projet]),
        ];
        self::assertSame($lire($projetApi), $lire($projetEcran));
    }

    public function testUnStatutPlusFavorableSansJustificationAfficheLeMessageSurLeChampSansRienEnregistrer(): void
    {
        $projet = $this->projet();
        $this->ouvrir('camille-cp', $projet);

        $this->appeler('publier', ['niveaux.delais' => 'rouge', 'statutGlobal' => 'orange']);

        $page = new Crawler((string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('justification', mb_strtolower(trim($page->filter('[data-erreur=justification]')->text())));
        self::assertSame('true', $page->filter('textarea#justification')->attr('aria-invalid'));
        self::assertSame(0, $this->compterPoints());
    }

    public function testLeSeuilCritiqueAnnonceLeRougeImpose(): void
    {
        $projet = $this->projet(consomme: '140');
        $this->ouvrir('camille-cp', $projet);

        self::assertStringContainsString('Critique', $this->client->getCrawler()->filter('[data-seuil-critique]')->text());

        $this->appeler('publier', ['statutGlobal' => 'vert', 'justification' => 'Budget en révision']);

        self::assertSame(['vert', 'rouge'], $this->connexion->fetchNumeric('SELECT statut_global, statut_affiche FROM point_hebdo'));
        self::assertSame('rouge', (new Crawler((string) $this->client->getResponse()->getContent()))->filter('[data-statut-affiche]')->attr('data-statut-affiche'));
    }

    public function testUnPointDejaEnregistrePourLaSemaineEstProposeAUneNouvelleOuverture(): void
    {
        $projet = $this->projet();
        $this->ouvrir('camille-cp', $projet);
        $this->appeler('publier', []);
        $this->ouvrir('camille-cp', $projet);

        $page = $this->client->getCrawler();

        self::assertCount(1, $page->filter('[data-point-existant]'));
        self::assertCount(0, $page->filter('[data-publier]'));
        self::assertCount(0, $page->filter('fieldset[data-axe] input'));
        self::assertSame(1, $this->compterPoints());
    }

    public function testLeJalonAfficheSaDateSaDeriveEtLaConfianceReprise(): void
    {
        $projet = $this->projet();
        $jalon = $this->base->creerJalon($projet, (HorlogeFigee::relatif('monday this week'))->modify('+21 days')->format('Y-m-d'));
        $this->insererPointPrecedent($projet, $jalon);
        $this->ouvrir('camille-cp', $projet);

        $page = $this->client->getCrawler();

        self::assertSame('3', $page->filter('fieldset[data-confiance] input:checked')->attr('value'));
        self::assertStringContainsString('0 jour', (string) preg_replace('/\s+/u', ' ', $page->filter('[data-derive-jalon]')->text()));
        self::assertNull($page->filter('fieldset[data-confiance]')->attr('disabled'));

        $this->appeler('publier', ['confiance' => '6']);
        self::assertStringContainsString('1', (new Crawler((string) $this->client->getResponse()->getContent()))->filter('[data-erreur=confianceJalon]')->text());
        self::assertSame(1, $this->compterPoints(), 'Seul le point précédent existe : rien n\'est écrit.');
    }

    public function testSansJalonLaConfianceEstDesactiveeAvecSonExplication(): void
    {
        $this->ouvrir('camille-cp', $this->projet());

        $page = $this->client->getCrawler();

        self::assertNotNull($page->filter('fieldset[data-confiance]')->attr('disabled'));
        self::assertStringContainsString('aucun jalon à venir', $page->filter('[data-aucun-jalon]')->text() . $page->filter('#aide-confiance')->text());
    }

    public function testLeChefDeProjetEstRefuseSurLePointDUnAutreEtLeDirecteurNeSaisitPas(): void
    {
        $projet = $this->projet('alex-cp');
        $this->ouvrir('camille-cp', $projet, 403);
        $this->ouvrir('dominique-dp', $projet, 403);
    }

    public function testLaFicheProjetActiveLActionPourSonChefDeProjetSeul(): void
    {
        $projet = $this->projet();
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $this->client->request('GET', '/projets/' . $projet);
        self::assertSame('/projets/' . $projet . '/point-hebdomadaire', $this->client->getCrawler()->filter('a[data-action-point-hebdomadaire]')->attr('href'));

        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'dominique-dp']);
        $this->client->request('GET', '/projets/' . $projet);
        self::assertCount(0, $this->client->getCrawler()->filter('a[data-action-point-hebdomadaire]'));
        self::assertSame('true', $this->client->getCrawler()->filter('button[data-action-point-hebdomadaire]')->attr('aria-disabled'));
    }

    private function projet(string $chef = 'camille-cp', string $consomme = '98'): string
    {
        $projet = $this->base->creerProjet($chef, '94500', '135');
        $this->base->ajouterTemps($projet, $this->base->creerLot($projet, '135'), '2026-01-05', $consomme);

        return $projet;
    }

    private function insererPointPrecedent(string $projet, ?string $jalon = null): void
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', [
            'id' => $id,
            'projet_id' => $projet,
            'semaine' => (HorlogeFigee::relatif('monday last week'))->format('Y-m-d'),
            'synthese' => 'Recette en cours',
            'statut_global' => 'orange',
            'statut_affiche' => 'orange',
            'justification' => 'Reprise',
            'jalon_id' => $jalon,
            'jalon_date' => null === $jalon ? null : $this->connexion->fetchOne('SELECT date_prevue FROM jalon WHERE id = :j', ['j' => $jalon]),
            'confiance_jalon' => null === $jalon ? null : 3,
            'derive_jalon_jours' => null === $jalon ? null : 0,
            'saisi_par' => 'camille-cp',
            'saisi_le' => '2026-12-21T09:00:00+01:00',
        ]);
        foreach (self::AXES as $axe) {
            $orange = 'perimetre_qualite' === $axe;
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => $orange ? 'orange' : 'vert', 'tendance' => $orange ? 'baisse' : 'stable']);
        }
    }

    /** @param array<string, string> $modifies */
    private function appeler(string $action, array $modifies): void
    {
        ComposantLive::appeler($this->client, $this->client->getCrawler(), $action, $modifies, 'PointHebdo');
    }

    private function compterPoints(): int
    {
        $total = $this->connexion->fetchOne('SELECT COUNT(*) FROM point_hebdo');
        self::assertTrue(\is_int($total) || \is_string($total));

        return (int) $total;
    }

    private function ouvrir(string $profil, string $projet, int $statut = 200): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $projet . '/point-hebdomadaire');
        self::assertResponseStatusCodeSame($statut);
    }
}
