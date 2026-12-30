<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-017 : accueil du chef de projet (alertes classées, expliquées), liste complète et détail d'une alerte.
final class AlertesEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $projets;
    private BaseAlertes $alertes;
    private string $a;
    private string $b;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $connexion = self::getContainer()->get(Connection::class);
        $this->projets = new BaseProjets($connexion);
        $this->alertes = new BaseAlertes($connexion);
        $this->a = $this->projets->creerProjet('camille-cp', '100000', '100');
        $this->b = $this->projets->creerProjet('camille-cp', '100000', '100');
    }

    public function testHuitAlertesDonnentCinqAlertesTrieesEtUnLienVersLaListeComplete(): void
    {
        $ids = $this->alertes->huit($this->a, $this->b);
        $this->ouvrir('camille-cp', '/accueil');

        self::assertSelectorTextContains('[data-accueil=CP] h1', '8 alertes sur vos 2 projets');
        $affichees = $this->client->getCrawler()->filter('[data-alertes] [data-alerte]')->each(static fn($n): ?string => $n->attr('data-alerte'));
        self::assertSame(\array_slice($ids, 0, 5), $affichees);
        self::assertSelectorTextContains('[data-alertes]', 'Critique');
        $lien = $this->client->getCrawler()->filter('[data-alertes] a[data-toutes-les-alertes]');
        self::assertCount(1, $lien);
        self::assertSame('/alertes', $lien->attr('href'));
        self::assertStringContainsString('8', $lien->text());
    }

    public function testChaqueAlerteDitSonExplicationEtPorteUnLienDAction(): void
    {
        $this->alertes->ouvrir($this->a, 'derive_budget', 'rouge', '2027-01-03');
        $this->ouvrir('camille-cp', '/accueil');

        $carte = $this->client->getCrawler()->filter('[data-alertes] [data-alerte]')->first();
        self::assertStringContainsString('Atterrissage à 360 j pour 320 j de budget révisé.', $carte->text());
        self::assertStringContainsString('Critique à 10 %', $carte->text());
        $action = $carte->filter('a[data-action-alerte]');
        self::assertSame('/projets/' . $this->a . '#titre-raf', $action->attr('href'));
        self::assertStringContainsString('Revoir le reste à faire', $action->text());
    }

    public function testSansAlerteLAccueilDitAucuneAlerte(): void
    {
        $this->ouvrir('camille-cp', '/accueil');

        self::assertSelectorTextContains('[data-accueil=CP] h1', 'Aucune alerte sur vos 2 projets');
        self::assertSelectorTextContains('[data-alertes]', 'Aucune alerte');
        self::assertCount(0, $this->client->getCrawler()->filter('[data-alertes] [data-alerte]'));
    }

    public function testLaListeCompleteFiltreParGraviteAncienneteEtProjet(): void
    {
        $this->alertes->huit($this->a, $this->b);
        $this->alertes->ouvrir($this->a, 'echeance_non_facturee', 'orange', '2027-01-01', '5.00', '5.00', 'jours', '2027-01-11');
        $this->ouvrir('camille-cp', '/alertes');

        self::assertCount(8, $this->client->getCrawler()->filter('[data-alertes-ouvertes] [data-alerte]'));
        self::assertCount(1, $this->client->getCrawler()->filter('[data-alertes-closes] [data-alerte-close]'));
        self::assertStringContainsString('8 alertes affichées sur 8', $this->client->getCrawler()->filter('[data-alertes-compte]')->text());

        $this->client->request('GET', '/alertes?gravite=critique');
        self::assertCount(3, $this->client->getCrawler()->filter('[data-alertes-ouvertes] [data-alerte]'));
        $this->client->request('GET', '/alertes?projet=' . $this->b);
        self::assertCount(4, $this->client->getCrawler()->filter('[data-alertes-ouvertes] [data-alerte]'));
        $this->client->request('GET', '/alertes?gravite=inconnue&anciennete=zzz');
        self::assertResponseIsSuccessful();
        self::assertCount(8, $this->client->getCrawler()->filter('[data-alertes-ouvertes] [data-alerte]'));
    }

    // Maquette alertes : deux tableaux (ouvertes, closes) avec leurs colonnes ; la cause d'une clôture est celle de la règle.
    public function testLaListeEstUnTableauCommeLaMaquetteAvecLaCauseDesClotures(): void
    {
        $this->alertes->ouvrir($this->a, 'derive_budget', 'rouge', '2027-01-03');
        $this->alertes->ouvrir($this->b, 'point_hebdo_manquant', 'orange', '2026-12-28', '3.00', '3.00', 'jours', '2027-01-04');
        $this->ouvrir('camille-cp', '/alertes');

        $entetes = fn(string $zone): array => array_map('trim', $this->client->getCrawler()->filter($zone . ' thead th')->each(static fn($n): string => $n->text()));
        self::assertSame(['Gravité', 'Projet', 'Règle', 'Valeur constatée', 'Seuil', 'Ouverte depuis', ''], array_slice($entetes('[data-alertes-ouvertes]'), 0, 7));
        self::assertSame(['Gravité', 'Projet', 'Règle', 'Ouverte le', 'Close le', 'Cause de la clôture'], $entetes('[data-alertes-closes]'));
        $ligne = $this->client->getCrawler()->filter('[data-alertes-ouvertes] tbody tr[data-alerte]')->first();
        self::assertStringContainsString('Dérive du budget', $ligne->text());
        self::assertStringContainsString('+12,50 %', $ligne->text());
        self::assertStringContainsString('Critique à 10 %', $ligne->text());
        self::assertStringContainsString('Voir le détail', $ligne->filter('a[data-voir-alerte]')->text());
        self::assertSelectorTextContains('[data-alertes-closes] [data-alerte-close]', 'Point hebdomadaire saisi');
    }

    public function testLeDetailDitLaRegleLaValeurLeSeuilEtLAction(): void
    {
        $id = $this->alertes->ouvrir($this->a, 'derive_budget', 'rouge', '2027-01-03');
        $this->ouvrir('camille-cp', '/alertes/' . $id);

        $texte = $this->client->getCrawler()->filter('[data-alerte-detail]')->text();
        self::assertStringContainsString('Dérive du budget', $texte);
        self::assertStringContainsString('+12,50 %', $texte);
        self::assertStringContainsString('Critique à 10 %', $texte);
        self::assertStringContainsString('Le projet est rouge tant que l\'alerte est ouverte', $texte);
        self::assertSame('/projets/' . $this->a . '#titre-raf', $this->client->getCrawler()->filter('a[data-action-alerte]')->attr('href'));
        self::assertSame('/alertes', $this->client->getCrawler()->selectLink('Retour aux alertes')->attr('href'));
    }

    public function testLAlerteDUnProjetQuiNEstPasLeSienEstRefusee(): void
    {
        $autre = $this->projets->creerProjet('alex-cp', '100000', '100');
        $id = $this->alertes->ouvrir($autre, 'derive_budget', 'rouge', '2027-01-03');
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);

        $this->client->request('GET', '/alertes/' . $id);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/alertes/0194f1c2-ffff-7000-8000-000000000001');
        self::assertResponseStatusCodeSame(404);
        // Elle n'apparaît pas non plus dans la liste de Camille.
        $this->client->request('GET', '/alertes');
        self::assertCount(0, $this->client->getCrawler()->filter('[data-alerte]'));
    }

    public function testLeDirecteurVoitLesAlertesDeTousLesProjets(): void
    {
        $autre = $this->projets->creerProjet('alex-cp', '100000', '100');
        $this->alertes->ouvrir($autre, 'derive_budget', 'rouge', '2027-01-03');
        $this->alertes->ouvrir($this->a, 'derive_budget', 'rouge', '2027-01-03');
        $this->ouvrir('dominique-dp', '/alertes');

        self::assertCount(2, $this->client->getCrawler()->filter('[data-alertes-ouvertes] [data-alerte]'));
    }

    private function ouvrir(string $profil, string $chemin): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', $chemin);
        self::assertResponseIsSuccessful();
    }
}
