<?php

declare(strict_types=1);

namespace App\Tests\Integration\Acces;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-021 CA-1 à CA-3 à l'écran : le thème est posé côté serveur sur <html> (aucun flash), indépendamment du mode système.
final class ThemeEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
    }

    public function testLaPageDeConnexionEstEnThemeClair(): void
    {
        $this->client->request('GET', '/connexion');

        self::assertSelectorExists('html[data-theme=light]');
    }

    public function testUnePremiereOuvertureEstEnThemeClairMemeSiLeSystemeEstSombre(): void
    {
        $this->connecter('Camille');

        $this->client->request('GET', '/accueil', server: ['HTTP_SEC_CH_PREFERS_COLOR_SCHEME' => 'dark']);

        self::assertSelectorExists('html[data-theme=light]');
        self::assertStringNotContainsString('prefers-color-scheme', (string) file_get_contents(__DIR__ . '/../../../assets/styles/app.css'));
    }

    public function testLeThemeSombreChoisiEstPoseDesLePremierRendu(): void
    {
        $this->connecter('Camille');
        $this->choisir('sombre', '/accueil');
        $this->client->request('DELETE', '/api/v1/session');

        $this->connecter('Camille');
        $this->client->request('GET', '/projets');

        self::assertSelectorExists('html[data-theme=dark]');
    }

    public function testLeChoixNeSuitQueLaPersonne(): void
    {
        $this->connecter('Camille');
        $this->choisir('sombre', '/accueil');
        $this->client->request('DELETE', '/api/v1/session');

        $this->connecter('Dominique');
        $this->client->request('GET', '/accueil');

        self::assertSelectorExists('html[data-theme=light]');
    }

    public function testLeSelecteurDeThemeEstUnFormulaireAccessibleAuClavier(): void
    {
        $this->connecter('Camille');
        $this->choisir('sombre', '/accueil');
        $this->client->followRedirect();

        self::assertSelectorExists('header form[action="/preferences/theme"]');
        self::assertSelectorCount(2, 'form[action="/preferences/theme"] button[name=theme]');
        self::assertSelectorExists('form[action="/preferences/theme"] button[value=sombre][aria-pressed=true]');
        self::assertSelectorExists('form[action="/preferences/theme"] button[value=clair][aria-pressed=false]');
        self::assertSelectorTextContains('form[action="/preferences/theme"] button[value=clair]', 'Clair');
        self::assertSelectorExists('form[action="/preferences/theme"] button[value=clair][title="Thème clair"]');
    }

    public function testChoisirUnThemeRevientSurLaPageCourante(): void
    {
        $this->connecter('Camille');

        $this->choisir('sombre', '/projets');

        self::assertResponseRedirects('/projets');
    }

    public function testLeRetourVersUnAutreSiteEstIgnore(): void
    {
        $this->connecter('Camille');

        $this->choisir('sombre', '//pirate.example/accueil');

        self::assertResponseRedirects('/accueil');
    }

    public function testUnJetonCsrfInvalideEstRefuse(): void
    {
        $this->connecter('Camille');

        $this->client->request('POST', '/preferences/theme', ['theme' => 'sombre', 'retour' => '/accueil', '_csrf_token' => 'faux']);

        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/accueil');
        self::assertSelectorExists('html[data-theme=light]');
    }

    public function testUnThemeInconnuDonne422(): void
    {
        $this->connecter('Camille');
        $this->client->request('GET', '/accueil');
        $jeton = (string) $this->client->getCrawler()->filter('form[action="/preferences/theme"] input[name=_csrf_token]')->attr('value');

        $this->client->request('POST', '/preferences/theme', ['theme' => 'violet', 'retour' => '/accueil', '_csrf_token' => $jeton]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testSansSessionLeChoixRenvoieVersLaConnexion(): void
    {
        $this->client->request('POST', '/preferences/theme', ['theme' => 'sombre']);

        self::assertResponseRedirects('/connexion');
    }

    private function connecter(string $nom): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submit($this->client->getCrawler()->selectButton($nom)->form());
    }

    private function choisir(string $theme, string $retour): void
    {
        $this->client->request('GET', '/accueil');
        $jeton = (string) $this->client->getCrawler()->filter('form[action="/preferences/theme"] input[name=_csrf_token]')->attr('value');
        $this->client->request('POST', '/preferences/theme', ['theme' => $theme, 'retour' => $retour, '_csrf_token' => $jeton]);
    }
}
