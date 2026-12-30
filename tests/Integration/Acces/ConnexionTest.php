<?php

declare(strict_types=1);

namespace App\Tests\Integration\Acces;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ConnexionTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
    }

    public function testLaPageDeConnexionListeLesProfils(): void
    {
        $this->client->request('GET', '/connexion');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, 'form button[type=submit]');
        self::assertSelectorTextContains('main', 'Camille');
    }

    public function testLaPageProposeLaBasculeClairSombreParDeuxLiensSansSession(): void
    {
        $this->client->request('GET', '/connexion');

        self::assertSelectorCount(2, '[role=group][aria-label="Thème de l\'application"] a');
        self::assertSelectorExists('[role=group] a[aria-current=true][href="/connexion?theme=clair"]');
        self::assertSelectorExists('[role=group] a[href="/connexion?theme=sombre"]');
        self::assertSelectorExists('html[data-theme=light]');
    }

    public function testLeLienSombreAffichePageEnThemeSombre(): void
    {
        $this->client->request('GET', '/connexion?theme=sombre');

        self::assertSelectorExists('html[data-theme=dark]');
        self::assertSelectorExists('[role=group] a[aria-current=true][href="/connexion?theme=sombre"]');
    }

    public function testUnThemeInconnuRetombeSurLeThemeClair(): void
    {
        $this->client->request('GET', '/connexion?theme=<script>');

        self::assertSelectorExists('html[data-theme=light]');
    }

    public function testLePiedDePageDitQueLesDonneesSontFictives(): void
    {
        $this->client->request('GET', '/connexion');

        self::assertSelectorTextContains('.connexion__fraicheur', 'Données fictives');
    }

    public function testUnJetonCsrfInvalideRenvoieVersLaConnexionSansSession(): void
    {
        $this->client->request('POST', '/connexion', ['profil' => 'camille-cp', '_csrf_token' => 'faux']);

        self::assertResponseRedirects('/connexion?erreur=1');
        $this->client->request('GET', '/accueil');
        self::assertResponseRedirects('/connexion');
    }

    public function testLaPageAffichePuisUnMessageSiLeProfilEstRefuse(): void
    {
        $this->client->request('GET', '/connexion?erreur=1');

        self::assertSelectorExists('[role=alert]');
    }

    public function testUnAdministrateurArriveSurSonAccueil(): void
    {
        $this->connecter('Admin');
        $this->client->followRedirect();

        self::assertSelectorExists('[data-accueil=ADMIN]');
    }

    public function testLaPageDeConnexionNAfficheNiMenuNiEnTete(): void
    {
        $this->client->request('GET', '/connexion');

        self::assertSelectorNotExists('nav[aria-label="Navigation principale"]');
        self::assertSelectorNotExists('[data-utilisateur]');
    }

    public function testUnUtilisateurConnecteQuiOuvreLaConnexionRevientSurSonAccueil(): void
    {
        $this->connecter('Camille');

        $this->client->request('GET', '/connexion');

        self::assertResponseRedirects('/accueil');
    }

    public function testLaRacineRenvoieVersLAccueil(): void
    {
        $this->connecter('Camille');

        $this->client->request('GET', '/');

        self::assertResponseRedirects('/accueil');
    }

    public function testLaCoqueExposeNavigationUtilisateurEtZoneDAnnonces(): void
    {
        $this->connecter('Camille');
        $this->client->followRedirect();

        self::assertSelectorExists('html[lang=fr]');
        self::assertSelectorExists('nav[aria-label="Navigation principale"] a[aria-current=page]');
        self::assertSelectorTextSame('[data-utilisateur]', 'Camille');
        self::assertSelectorExists('#annonces[role=status][aria-live=polite]');
        self::assertSelectorExists('a.lien-evitement[href="#contenu"]');
    }

    public function testLApiOuvreUneSessionPuisRepondMoi(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        self::assertResponseStatusCodeSame(201);

        $this->client->request('GET', '/api/v1/moi', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        self::assertJsonStringEqualsJsonString(
            '{"code":"camille-cp","nom":"Camille","role":"CP","libelleRole":"Chef de projet","theme":"clair","theme_graphiques":"clair"}',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testLApiRefuseUnProfilInconnuEnProblemJson(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'inconnu']);

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testLApiRefuseUnCorpsSansProfil(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', []);

        self::assertResponseStatusCodeSame(401);
    }

    public function testLaFermetureDeSessionSansSessionEstRefusee(): void
    {
        $this->client->request('DELETE', '/api/v1/session', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    private function connecter(string $nom): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submit($this->client->getCrawler()->selectButton($nom)->form());
    }
}
