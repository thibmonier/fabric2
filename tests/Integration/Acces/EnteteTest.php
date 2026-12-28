<?php

declare(strict_types=1);

namespace App\Tests\Integration\Acces;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-029 : en-tête de la coque (recherche, fraîcheur, thème segmenté, identité) et menu utilisateur.
final class EnteteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille Roux', 'role' => Role::ChefDeProjet]);
        $this->client->request('GET', '/connexion');
        $this->client->submit($this->client->getCrawler()->selectButton('Camille Roux')->form());
    }

    public function testLEnteteMontreLaRechercheLaMentionDeFraicheurEtLIdentite(): void
    {
        $this->client->request('GET', '/accueil');

        self::assertSelectorExists('header.coque__entete form[role=search][method=get][action="/projets"] input[type=search][name=q]');
        self::assertSelectorExists('header form[role=search] label');
        self::assertSelectorTextContains('header .coque__donnees-fictives', 'Données fictives');
        self::assertSelectorTextSame('header [data-avatar]', 'CR');
        self::assertSelectorTextSame('header [data-utilisateur]', 'Camille Roux');
        self::assertSelectorTextContains('header [data-role]', 'Chef de projet');
    }

    public function testLeSelecteurDeThemeEstSegmenteClairSombreEtGardeLePostSansTurbo(): void
    {
        $this->client->request('GET', '/accueil');

        self::assertSelectorExists('header form.coque__theme[method=post][action="/preferences/theme"][data-turbo=false]');
        self::assertSelectorTextContains('form.coque__theme button[value=clair]', 'Clair');
        self::assertSelectorTextContains('form.coque__theme button[value=sombre]', 'Sombre');
        self::assertSelectorExists('form.coque__theme button[value=clair][aria-pressed=true]');
        self::assertSelectorExists('form.coque__theme button[value=sombre][aria-pressed=false] svg[aria-hidden=true]');
    }

    public function testLeMenuUtilisateurEstUnDetailsPiloteParStimulus(): void
    {
        $this->client->request('GET', '/accueil');

        self::assertSelectorExists('header details.coque__menu-utilisateur[data-controller=menu-utilisateur]');
        self::assertSelectorExists('header details[data-controller=menu-utilisateur] > summary');
        self::assertSelectorTextContains('details[data-controller=menu-utilisateur] > summary .sr-only', 'Menu utilisateur');
        self::assertSelectorExists('details[data-controller=menu-utilisateur][data-action*="menu-utilisateur#toucheEnfoncee"]');
    }

    public function testLeMenuUtilisateurProposeMonCompteEtLaDeconnexionEnPost(): void
    {
        $this->client->request('GET', '/accueil');

        self::assertSelectorTextContains('details.coque__menu-utilisateur a[href="/mon-compte"]', 'Mon compte');
        self::assertSelectorExists('details.coque__menu-utilisateur form[method=post][action^="/deconnexion"][data-turbo=false] button[type=submit]');
        self::assertSelectorTextContains('details.coque__menu-utilisateur form[action^="/deconnexion"] button', 'Se déconnecter');
    }

    public function testLaRechercheDeLaListeDesProjetsReprendLeTermeCherche(): void
    {
        $this->client->request('GET', '/projets?q=portail');

        self::assertSelectorExists('header form[role=search] input[name=q][value=portail]');
    }

    public function testLaFeuilleDeStyleEtLeControleurExistent(): void
    {
        $racine = __DIR__ . '/../../..';

        self::assertStringContainsString('Escape', (string) file_get_contents($racine . '/assets/controllers/menu_utilisateur_controller.js'));
        self::assertStringContainsString('focus()', (string) file_get_contents($racine . '/assets/controllers/menu_utilisateur_controller.js'));
    }
}
