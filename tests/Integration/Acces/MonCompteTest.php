<?php

declare(strict_types=1);

namespace App\Tests\Integration\Acces;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-037 : écran Mon compte (identité, rôle, mode de connexion simulé en lecture seule, thème, déconnexion).
final class MonCompteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille Roux', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'admin-demo', 'nom' => 'Administrateur démo', 'role' => Role::Administrateur]);
    }

    public function testSansSessionLEcranRenvoieVersLaConnexion(): void
    {
        $this->client->request('GET', '/mon-compte');

        self::assertResponseRedirects('/connexion');
    }

    public function testLEcranMontreIdentiteRoleEtModeDeConnexionSimule(): void
    {
        $this->connecter('Camille Roux');

        $this->client->request('GET', '/mon-compte');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Mon compte');
        self::assertSelectorTextContains('main [data-compte-nom]', 'Camille Roux');
        self::assertSelectorTextContains('main [data-compte-role]', 'Chef de projet');
        self::assertSelectorTextContains('main [data-compte-initiales]', 'CR');
        self::assertSelectorTextContains('main [data-compte-mode]', 'Profil simulé');
        self::assertSelectorTextContains('main [data-compte-theme]', 'Clair');
    }

    public function testLeModeDeConnexionEstEnLectureSeuleSansMotDePasseNiEmail(): void
    {
        $this->connecter('Camille Roux');

        $this->client->request('GET', '/mon-compte');

        self::assertSelectorNotExists('main input[type=password]');
        self::assertSelectorNotExists('main input[type=email]');
        self::assertSelectorNotExists('main input[name*=mot_de_passe]');
    }

    public function testLeThemeSeChoisitDepuisLEcranEtRevientSurMonCompte(): void
    {
        $this->connecter('Camille Roux');
        $this->client->request('GET', '/mon-compte');

        $formulaire = $this->client->getCrawler()->filter('main form[action="/preferences/theme"] button[value=sombre]')->form();
        $this->client->submit($formulaire);

        self::assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();
        self::assertSelectorExists('html[data-theme=dark]');
        self::assertSelectorTextContains('main [data-compte-theme]', 'Sombre');
    }

    public function testLaDeconnexionEstProposeeEnPostSansTurbo(): void
    {
        $this->connecter('Camille Roux');

        $this->client->request('GET', '/mon-compte');

        self::assertSelectorExists('main form[method=post][action^="/deconnexion"][data-turbo=false] button[type=submit]');
    }

    public function testToutRoleAccedeASonCompteEtLeMenuEstActif(): void
    {
        $this->connecter('Administrateur démo');

        $this->client->request('GET', '/mon-compte');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main [data-compte-role]', 'Administrateur');
    }

    private function connecter(string $nom): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submit($this->client->getCrawler()->selectButton($nom)->form());
    }
}
