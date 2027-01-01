<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\CompteurRequetes;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-046 : écran « Staffing et ressources » du directeur (maquette dashboard-staffing, version du sprint 7), états vides sans chiffre inventé.
final class RessourcesEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testCA1LEcranAfficheLesQuatreTuilesLeGraphiqueEtLesTableaux(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Staffing et ressources');
        foreach (['intercontrat', 'tace', 'conges', 'besoins'] as $tuile) {
            self::assertSelectorExists('[data-tuile=' . $tuile . ']', $tuile);
        }
        self::assertCount(12, $this->client->getCrawler()->filter('[data-ressources-graphique] tbody tr'), 'Une ligne par semaine de l\'horizon.');
        self::assertSelectorExists('[data-ressources-personnes] tbody tr');
        self::assertSelectorExists('[data-ressources-profils] tbody tr');
        self::assertStringContainsString('7 j', $this->texte('[data-tuile=besoins]'));
        // Audit UX S7 n° 6 : la tuile dit la fenêtre qu'elle moyenne.
        self::assertStringContainsString('Intercontrat, moyenne 4 semaines', $this->texte('[data-tuile=intercontrat]'));
        self::assertMatchesRegularExpression('/S\d+ à S\d+/', $this->texte('[data-tuile=intercontrat]'));
        self::assertStringContainsString('ADR-009', $this->texte('[data-tuile=intercontrat]'));
    }

    public function testCA2LesPersonnesATraiterMontrentLibreLePourcentageEtLesConges(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing');

        $lignes = $this->client->getCrawler()->filter('[data-ressources-personnes] tbody tr')->each(static fn(Crawler $l): array => array_map('trim', $l->filter('th, td')->each(static fn(Crawler $c): string => $c->text())));
        self::assertSame('Léa Libre', $lignes[0][0]);
        self::assertSame(['Libre', 'Libre', 'Libre', 'Libre', 'Libre', 'Libre'], \array_slice($lignes[0], 2, 6));
        $sur = array_values(array_filter($lignes, static fn(array $l): bool => 'Marc Sur' === $l[0]))[0];
        self::assertStringContainsString('125 %', $sur[2]);
        self::assertStringContainsString('au-dessus de 100 %', mb_strtolower($sur[2]), 'Le statut se lit aussi au texte, jamais à la seule couleur.');
        $conges = array_values(array_filter($lignes, static fn(array $l): bool => 'Nina Conges' === $l[0]));
        self::assertSame('Congés', $conges[0][2]);
    }

    public function testCA3LeFiltreDeProfilEtDHorizonSeLitDansLAdresse(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing?profil=qa&horizon=4s');

        self::assertCount(4, $this->client->getCrawler()->filter('[data-ressources-graphique] tbody tr'));
        self::assertSame('qa', $this->client->getCrawler()->filter('select[name=profil] option[selected]')->attr('value'));
        self::assertSame('4s', $this->client->getCrawler()->filter('select[name=horizon] option[selected]')->attr('value'));
        self::assertCount(0, $this->client->getCrawler()->filter('[data-ressources-personnes] tbody tr:contains("Léa Libre")'), 'Léa n\'est pas QA.');
    }

    public function testCA3UnProfilOuUnHorizonInconnusAfficheLaPageAvecUnMessage(): void
    {
        $this->jeu();

        foreach (['/staffing?profil=inconnu', '/staffing?horizon=7s'] as $adresse) {
            $this->ouvrir('dominique-dp', $adresse);
            self::assertResponseIsSuccessful($adresse);
            self::assertSelectorExists('[data-filtre-inconnu][role=alert] a[data-reinitialiser][href="/staffing"]');
        }
    }

    public function testCA4LeChefDeProjetEstRefuseEtNAPasLEntreeDansSonMenu(): void
    {
        $this->ouvrir('camille-cp', '/accueil');
        self::assertSelectorNotExists('a[href="/staffing"]');

        $this->client->request('GET', '/staffing');

        self::assertResponseStatusCodeSame(403);
    }

    public function testLeDirecteurEtLAdministrateurOntLEntreeDeMenuEtLEcran(): void
    {
        foreach (['dominique-dp', 'admin'] as $profil) {
            $this->ouvrir($profil, '/accueil');
            self::assertSelectorTextContains('nav a[href="/staffing"]', 'Staffing et ressources');

            $this->client->request('GET', '/staffing');
            self::assertResponseIsSuccessful();
        }
    }

    public function testCA5SansAffectationChaqueBlocDitNonDisponible(): void
    {
        $this->base->creerCollaborateur('dev_back');

        $this->ouvrir('dominique-dp', '/staffing');

        self::assertResponseIsSuccessful();
        foreach (['intercontrat', 'conges', 'besoins'] as $tuile) {
            self::assertStringContainsString('Non disponible', $this->texte('[data-tuile=' . $tuile . ']'), $tuile);
        }
        self::assertSelectorExists('[data-ressources-graphique-vide]');
        self::assertSelectorNotExists('[data-ressources-graphique] tbody tr');
        self::assertSelectorExists('[data-ressources-personnes-vide]');
        self::assertStringNotContainsString('0 j', $this->texte('[data-tuile=besoins]'));
    }

    public function testSansBesoinDeclareLaTuileDitAucunBesoinDeclare(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev_back'), self::lundi(1), '5');

        $this->ouvrir('dominique-dp', '/staffing');

        self::assertStringContainsString('Aucun besoin déclaré', $this->texte('[data-tuile=besoins]'));
        self::assertStringNotContainsString('0 j', $this->texte('[data-tuile=besoins]'));
    }

    public function testLesActionsAttenduesNommentLeProjetLeProfilEtLesPersonnesLibres(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing');

        $actions = $this->texte('[data-ressources-actions]');
        self::assertStringContainsString('Portail adhérents', $actions);
        self::assertStringContainsString('Léa Libre', $actions);
        self::assertStringContainsString('affectation provisoire', $actions);
    }

    public function testLeGraphiqueEstEnColonnesSurLaSurfaceDeLaCarteSansFondBlanc(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing');

        $page = $this->client->getCrawler();
        $options = (string) $page->filter('[data-ressources-graphique] [data-controller=graphique]')->attr('data-graphique-options-value');
        self::assertStringContainsString('"type":"colonnes"', $options, 'Colonnes verticales empilées par semaine, comme la maquette.');
        self::assertStringContainsString('"capacite":', $options);
        self::assertCount(1, $page->filter('[data-ressources-graphique] figure[data-charts=dark]'), 'En thème sombre, les jetons sombres des graphiques s\'appliquent à la carte.');
        self::assertCount(0, $page->filter('[data-ressources-graphique].panneau--graphique'), 'Aucune surface blanche posée sur la carte.');
    }

    public function testLeTableauDeDonneesDuGraphiqueResteUneAlternativeReplieeSousLeGraphique(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing');

        $details = $this->client->getCrawler()->filter('[data-ressources-graphique] details[data-graphique-tableau]');
        self::assertCount(1, $details);
        self::assertCount(12, $details->filter('tbody tr'), 'L\'alternative accessible garde toutes les semaines.');
    }

    public function testLesPersonnesATraiterEtLesProfilsSontSurDeuxColonnes(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing');

        $page = $this->client->getCrawler();
        self::assertCount(1, $page->filter('[data-ressources-colonnes] > [data-ressources-colonne=gauche] [data-ressources-personnes]'));
        self::assertCount(1, $page->filter('[data-ressources-colonnes] > [data-ressources-colonne=droite] [data-ressources-profils]'));
        self::assertCount(1, $page->filter('[data-ressources-colonnes] > [data-ressources-colonne=droite] [data-ressources-actions]'));
    }

    public function testLesCellulesSontDesPastillesAvecUneFormePourLaSurcharge(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing');

        $page = $this->client->getCrawler();
        self::assertSame('Libre', trim($page->filter('td[data-statut=libre] .pastille')->first()->text()));
        self::assertSame('Congés', trim($page->filter('td[data-statut=conges] .pastille--conges')->first()->text()));
        self::assertStringContainsString('▲', $page->filter('td[data-statut=surcharge] .pastille')->first()->text());
        self::assertSame('true', $page->filter('td[data-statut=surcharge] .pastille [aria-hidden]')->first()->attr('aria-hidden'));
    }

    public function testLeBlocDesProfilsDitSiLesProfilsLibresCouvrentLesBesoins(): void
    {
        $this->jeu();
        $this->ouvrir('dominique-dp', '/staffing');
        self::assertSelectorTextContains('#titre-profils', 'Les profils libres couvrent les besoins');
        self::assertStringContainsString('j libres', $this->texte('[data-profil=dev_back] [data-ecart]'));

        $this->base->ajouterBesoin($this->base->creerProjet(), 'devops', '2', self::lundi(1), self::lundi(2));
        $this->ouvrir('dominique-dp', '/staffing');

        self::assertSelectorTextContains('#titre-profils', 'Les profils libres ne couvrent pas tous les besoins');
        self::assertStringContainsString('◆ −', $this->texte('[data-profil=devops] [data-ecart]'));
        self::assertStringContainsString('j manque', $this->texte('[data-profil=devops] [data-ecart]'));
    }

    public function testLesFiltresSontDiscretsLeBoutonEstCompactEtLaReinitialisationSeProposeSeulementFiltree(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing');
        $formulaire = $this->client->getCrawler()->filter('form[data-filtres]');
        self::assertCount(1, $formulaire->filter('button[type=submit].bouton--compact'));
        self::assertCount(0, $formulaire->filter('button.bouton--principal'), 'Le bouton n\'est plus l\'action principale de l\'écran.');
        self::assertCount(0, $formulaire->filter('a[data-reinitialiser]'), 'Rien à réinitialiser sans filtre.');

        $this->ouvrir('dominique-dp', '/staffing?profil=qa');
        self::assertCount(1, $this->client->getCrawler()->filter('form[data-filtres] a[data-reinitialiser]'));
    }

    public function testLEcranNeRevelePasDeMotifDAbsence(): void
    {
        $this->jeu();

        $this->ouvrir('dominique-dp', '/staffing');

        $corps = mb_strtolower((string) $this->client->getResponse()->getContent());
        foreach (['maladie', 'rtt', 'motif'] as $interdit) {
            self::assertStringNotContainsString($interdit, $corps);
        }
    }

    public function testLEcranReposeSurPeuDeRequetes(): void
    {
        $this->jeu();
        $compteur = self::getContainer()->get(CompteurRequetes::class);
        self::assertInstanceOf(CompteurRequetes::class, $compteur);
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'dominique-dp']);
        $compteur->remettreAZero();

        $this->client->request('GET', '/staffing');

        self::assertResponseIsSuccessful();
        self::assertLessThanOrEqual(12, $compteur->nombre(), 'Objectif de la fiche : douze requêtes au plus pour 12 semaines.');
    }

    /** Léa libre sur six semaines, Marc à 125 %, Nina en congés, un besoin de 7 j (Portail adhérents) et une affectation provisoire. */
    private function jeu(): void
    {
        $portail = $this->base->creerProjet();
        $base = $this->base;
        $lea = $base->creerCollaborateur('dev_back');
        $marc = $base->creerCollaborateur('devops');
        $nina = $base->creerCollaborateur('qa');
        $this->renommer($lea, 'Léa Libre');
        $this->renommer($marc, 'Marc Sur');
        $this->renommer($nina, 'Nina Conges');
        foreach (range(1, 12) as $semaine) {
            $base->ajouterAffectation($portail, $marc, self::lundi($semaine), '6.25');
        }
        $base->ajouterAbsence($nina, self::lundi(1), '5');
        $base->ajouterAffectation($portail, $nina, self::lundi(2), '2', 'provisoire');
        $this->renommerProjet($portail, 'Portail adhérents');
        $base->ajouterBesoin($portail, 'dev_back', '3.5', self::lundi(1), self::lundi(2));
    }

    private function renommer(string $collaborateur, string $nom): void
    {
        self::getContainer()->get(Connection::class)->update('collaborateur', ['nom_affiche' => $nom], ['id' => $collaborateur]);
    }

    private function renommerProjet(string $projet, string $nom): void
    {
        self::getContainer()->get(Connection::class)->update('projet', ['nom' => $nom], ['id' => $projet]);
    }

    private function ouvrir(string $profil, string $adresse): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
        $this->client->request('GET', $adresse);
    }

    private function texte(string $selecteur): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $this->client->getCrawler()->filter($selecteur)->text()));
    }

    /** Le lundi de la semaine courante, plus `$decalage` semaines. */
    private static function lundi(int $decalage): string
    {
        return (HorlogeFigee::relatif('monday this week'))->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }
}
