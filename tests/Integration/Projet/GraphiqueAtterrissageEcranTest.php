<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-022 : carte « Atterrissage dans le temps » de la fiche projet. Le tableau de données est rendu par le serveur
// (lisible sans JavaScript, CA-3 et CA-5) ; le graphique ECharts est une amélioration pilotée par le contrôleur Stimulus.
final class GraphiqueAtterrissageEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testSansAucunTempsLaCarteResteEnEtatVideExplicite(): void
    {
        $this->ouvrir($this->base->creerProjet());

        $carte = $this->carte();
        self::assertCount(1, $carte->filter('.etat-vide'));
        self::assertStringContainsString('aucun temps', $carte->filter('.etat-vide')->text());
        self::assertCount(0, $carte->filter('table'));
        self::assertCount(0, $carte->filter('[data-controller=graphique]'));
    }

    public function testLeTableauDeDonneesPorteLeConsommeEtLAtterrissageDeChaqueSemaine(): void
    {
        $this->ouvrir($this->projetAvecHistorique());

        $tableau = $this->carte()->filter('table');
        self::assertCount(1, $tableau);
        self::assertStringContainsString('Atterrissage dans le temps', $tableau->filter('caption')->text());
        self::assertSame(['Semaine se terminant le', 'Consommé (j)', 'Atterrissage (j)', 'Budget (j)'], $tableau->filter('thead th')->each(static fn($n): string => trim($n->text())));
        $lignes = $tableau->filter('tbody tr');
        self::assertGreaterThanOrEqual(3, $lignes->count());
        $derniere = $lignes->last()->filter('th, td')->each(static fn($n): string => trim($n->text()));
        self::assertSame(['3,00', '13,00', '135,00'], \array_slice($derniere, 1));
        self::assertSame((new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris')))->format('d/m/Y'), $derniere[0]);
    }

    public function testUnAtterrissageNonCalculeEstDitEnToutesLettresDansLeTableau(): void
    {
        $projet = $this->base->creerProjet(budgetJoursRevise: '135');
        $this->base->ajouterTemps($projet, $this->base->creerLot($projet, '135'), (new \DateTimeImmutable('today -9 days'))->format('Y-m-d'), '2');
        $this->ouvrir($projet);

        $lignes = $this->carte()->filter('tbody tr');
        self::assertGreaterThanOrEqual(2, $lignes->count());
        self::assertSame('non calculé', trim($lignes->first()->filter('td')->eq(1)->text()));
        self::assertStringContainsString('aucun reste à faire saisi', $this->carte()->filter('.graphique__note')->text());
    }

    public function testLeGraphiqueEstUnCadreStimulusAvecSesOptionsEtUneZoneAccessible(): void
    {
        $this->ouvrir($this->projetAvecHistorique());

        $figure = $this->carte()->filter('figure[data-controller=graphique]');
        self::assertCount(1, $figure);
        $options = $this->options($figure);
        self::assertSame('j', $options['unite']);
        self::assertSame(['Consommé', 'Atterrissage', 'Budget'], array_column($options['series'], 'nom'));
        self::assertSame(13.0, (float) end($options['series'][1]['valeurs']));
        self::assertCount(\count($options['categories']), $options['series'][0]['valeurs']);
        self::assertCount(1, $figure->filter('[data-graphique-target=zone]'));
        self::assertNotSame('', trim((string) $figure->filter('figcaption')->text()));
    }

    public function testLeTableauResteOuvertParDefautPourQuiNAPasDeJavaScript(): void
    {
        $this->ouvrir($this->projetAvecHistorique());

        $donnees = $this->carte()->filter('details[data-graphique-tableau]');
        self::assertCount(1, $donnees);
        self::assertNotNull($donnees->attr('open'));
        self::assertStringContainsString('tableau de données', mb_strtolower($donnees->filter('summary')->text()));
    }

    public function testLesCouleursViennentDesJetonsEtLaPageNePorteAucunStyleEnLigne(): void
    {
        $this->ouvrir($this->projetAvecHistorique());

        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString(' style=', $html);
        $options = $this->options($this->carte()->filter('figure[data-controller=graphique]'));
        self::assertSame(['--chart-1', '--chart-2', '--chart-text-muted'], array_column($options['series'], 'jeton'));
        self::assertDoesNotMatchRegularExpression('/"#[0-9a-fA-F]{3,6}"/', (string) $this->carte()->filter('figure')->attr('data-graphique-options-value'));
    }

    // CA-1 : clair par défaut, même en thème sombre. CA-2 : l'option « graphiques sombres » est conservée.
    public function testEnThemeClairIlNYAPasDOptionGraphiquesSombres(): void
    {
        $this->ouvrir($this->projetAvecHistorique());

        self::assertCount(0, $this->carte()->filter('form[action="/preferences/graphiques"]'));
        self::assertCount(0, $this->client->getCrawler()->filter('[data-charts=dark]'));
    }

    public function testEnThemeSombreLesGraphiquesSontClairsParDefautEtOffrentLOption(): void
    {
        $projet = $this->projetAvecHistorique();
        $this->ouvrirEnThemeSombre($projet);

        self::assertCount(0, $this->client->getCrawler()->filter('[data-charts=dark]'));
        $commande = $this->carte()->filter('form[action="/preferences/graphiques"] button[role=switch]');
        self::assertCount(1, $commande);
        self::assertSame('false', $commande->attr('aria-checked'));
        self::assertSame('sombre', $commande->attr('value'));
        self::assertStringContainsString('Graphiques sombres', $commande->text());
    }

    public function testChoisirLesGraphiquesSombresLeConserveEtLesPoseSurLaCarte(): void
    {
        $projet = $this->projetAvecHistorique();
        $this->ouvrirEnThemeSombre($projet);
        $jeton = (string) $this->carte()->filter('form[action="/preferences/graphiques"] input[name=_csrf_token]')->attr('value');

        $this->client->request('POST', '/preferences/graphiques', ['theme_graphiques' => 'sombre', 'retour' => '/projets/' . $projet, '_csrf_token' => $jeton]);
        self::assertResponseRedirects('/projets/' . $projet);
        $this->client->request('GET', '/projets/' . $projet);

        self::assertCount(1, $this->client->getCrawler()->filter('section[data-charts=dark]'));
        self::assertSame('true', $this->carte()->filter('form[action="/preferences/graphiques"] button[role=switch]')->attr('aria-checked'));
        self::assertSame('clair', $this->carte()->filter('form[action="/preferences/graphiques"] button[role=switch]')->attr('value'));
    }

    public function testLeChoixNeSAppliqueQuAvecLeThemeSombre(): void
    {
        $projet = $this->projetAvecHistorique();
        $this->ouvrirEnThemeSombre($projet);
        $jeton = (string) $this->carte()->filter('form[action="/preferences/graphiques"] input[name=_csrf_token]')->attr('value');
        $this->client->request('POST', '/preferences/graphiques', ['theme_graphiques' => 'sombre', 'retour' => '/projets/' . $projet, '_csrf_token' => $jeton]);
        $jetonTheme = (string) $this->client->request('GET', '/projets/' . $projet)->filter('form[action="/preferences/theme"] input[name=_csrf_token]')->attr('value');
        $this->client->request('POST', '/preferences/theme', ['theme' => 'clair', 'retour' => '/projets/' . $projet, '_csrf_token' => $jetonTheme]);

        $this->client->request('GET', '/projets/' . $projet);

        self::assertCount(0, $this->client->getCrawler()->filter('[data-charts=dark]'));
    }

    public function testUnJetonCsrfInvalideOuUnChoixInconnuEstRefuse(): void
    {
        $projet = $this->projetAvecHistorique();
        $this->ouvrirEnThemeSombre($projet);
        $jeton = (string) $this->carte()->filter('form[action="/preferences/graphiques"] input[name=_csrf_token]')->attr('value');

        $this->client->request('POST', '/preferences/graphiques', ['theme_graphiques' => 'sombre', '_csrf_token' => 'faux']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/preferences/graphiques', ['theme_graphiques' => 'violet', '_csrf_token' => $jeton]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testSansSessionLeChoixRenvoieVersLaConnexion(): void
    {
        $this->client->request('POST', '/preferences/graphiques', ['theme_graphiques' => 'sombre']);

        self::assertResponseRedirects('/connexion');
    }

    private function projetAvecHistorique(): string
    {
        $projet = $this->base->creerProjet(budgetJoursRevise: '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, (new \DateTimeImmutable('today -16 days'))->format('Y-m-d'), '1');
        $this->base->ajouterTemps($projet, $lot, (new \DateTimeImmutable('today -9 days'))->format('Y-m-d'), '1');
        $this->base->ajouterTemps($projet, $lot, (new \DateTimeImmutable('today'))->format('Y-m-d'), '1');
        $this->base->ajouterResteAFaire($lot, '10', (new \DateTimeImmutable('today -12 days'))->format('Y-m-d') . 'T09:00:00+01:00');

        return $projet;
    }

    private function ouvrir(string $projet): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $this->client->request('GET', '/projets/' . $projet);
    }

    private function ouvrirEnThemeSombre(string $projet): void
    {
        $this->ouvrir($projet);
        $jeton = (string) $this->client->getCrawler()->filter('form[action="/preferences/theme"] input[name=_csrf_token]')->attr('value');
        $this->client->request('POST', '/preferences/theme', ['theme' => 'sombre', 'retour' => '/projets/' . $projet, '_csrf_token' => $jeton]);
        $this->client->request('GET', '/projets/' . $projet);
    }

    /** @return array{unite: string, categories: list<string>, series: list<array{nom: string, jeton: string, valeurs: list<?float>}>} */
    private function options(\Symfony\Component\DomCrawler\Crawler $figure): array
    {
        /** @var array{unite: string, categories: list<string>, series: list<array{nom: string, jeton: string, valeurs: list<?float>}>} $options */
        $options = json_decode((string) $figure->attr('data-graphique-options-value'), true, flags: JSON_THROW_ON_ERROR);

        return $options;
    }

    private function carte(): \Symfony\Component\DomCrawler\Crawler
    {
        return $this->client->getCrawler()->filter('section[aria-labelledby=titre-graphique-atterrissage]');
    }
}
