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
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-063 : carte de confrontation par profil de l'onglet Staffing (maquette staffing-projet-confrontation-etats), graphique, tableau et « Comment lire ».
final class ConfrontationParProfilEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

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

    public function testLaCarteAffichePlusTroisTuilesLeCommentLireEtUneLigneParProfilPuisLeProjet(): void
    {
        $projet = $this->projetVentile();

        $page = $this->ouvrir($projet);

        $tuiles = $page->filter('[data-confrontation-ligne]')->each(static fn($n): string => (string) preg_replace('/\s+/u', ' ', $n->text()));
        self::assertCount(3, $tuiles);
        self::assertStringContainsString('Reste à faire 90 j', $tuiles[0]);
        self::assertStringContainsString('62 j ventilés · 28 j non ventilés', $tuiles[0]);
        self::assertStringContainsString('dont 28 j non ventilés', $page->filter('tr[data-total]')->text());
        self::assertStringContainsString('Staffing prévu 50 j', $tuiles[1]);
        self::assertStringContainsString('40 j fermes · 10 j provisoires', $tuiles[1]);
        self::assertStringContainsString('−40 j', $tuiles[2]);
        self::assertStringContainsString('Non couvert', $tuiles[2]);
        self::assertStringContainsString('Comment lire la date de fin', $page->filter('[data-comment-lire]')->text());
        $profils = $page->filter('table[data-confrontation-profils] tr[data-profil]')->each(static fn($n): string => (string) $n->attr('data-profil'));
        self::assertSame(['dev_back', 'qa'], $profils);
        self::assertCount(1, $page->filter('table[data-confrontation-profils] tr[data-non-ventile]'));
        self::assertCount(1, $page->filter('table[data-confrontation-profils] tr[data-total]'));
    }

    public function testLeTableauDitLEcartLeStatutEnTexteEtLesLiensVersLaSaisie(): void
    {
        $projet = $this->projetVentile();

        $page = $this->ouvrir($projet);

        $backend = (string) preg_replace('/\s+/u', ' ', $page->filter('tr[data-profil=dev_back]')->text());
        self::assertStringContainsString('Dév. back 62 j 40 j 10 j 50 j −12 j', $backend);
        self::assertStringContainsString('Non couvert manque 12 j sur l\'horizon', $backend);
        $qa = $page->filter('tr[data-profil=qa]');
        self::assertStringContainsString('Reste à faire non saisi', $qa->text());
        self::assertSame('/projets/' . $projet . '/reste-a-faire', $qa->filter('a')->attr('href'));
        $nonVentile = $page->filter('tr[data-non-ventile]');
        self::assertStringContainsString('jamais réparti sur un profil', $nonVentile->text());
        self::assertSame('/projets/' . $projet . '/reste-a-faire', $nonVentile->filter('a')->attr('href'));
        self::assertStringContainsString('28 j', $nonVentile->text());
    }

    public function testLeGraphiqueParProfilEstLeComposantGraphiqueAvecLeRepereDuResteAFaire(): void
    {
        $projet = $this->projetVentile();

        $page = $this->ouvrir($projet);

        $options = json_decode((string) $page->filter('[data-confrontation-graphique] [data-controller=graphique]')->attr('data-graphique-options-value'), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($options);
        self::assertSame('barres', $options['type']);
        self::assertSame(['Dév. back', 'QA'], $options['categories']);
        self::assertEquals([62, null], $options['reperes']);
        self::assertIsArray($options['series']);
        self::assertSame(['Ferme', 'Provisoire', 'Non couvert'], array_column($options['series'], 'nom'));
        self::assertCount(1, $page->filter('[data-confrontation-graphique] details[data-graphique-tableau]'), 'Le tableau de données reste lisible sans JavaScript.');
        self::assertCount(0, $page->filter('[style]'), 'Aucun style en ligne (CSP).');
    }

    public function testSansResteAFaireLesTuilesDisentNonSaisiEtRenvoientVersLaSaisie(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(0), '5');

        $page = $this->ouvrir($projet);

        self::assertSame('non-saisi', $page->filter('[data-confrontation]')->attr('data-confrontation'));
        self::assertStringContainsString('Reste à faire non saisi', $page->filter('[data-confrontation-ligne]')->first()->text());
        self::assertSame('/projets/' . $projet . '/reste-a-faire', $page->filter('[data-confrontation-ligne] a')->first()->attr('href'));
        self::assertStringContainsString('Reste à faire non saisi', $page->filter('tr[data-profil=qa]')->text());
    }

    public function testSansAffectationNiResteAFaireLaCarteDitQueRienNEstAConfronter(): void
    {
        $projet = $this->base->creerProjet('camille-cp');

        $page = $this->ouvrir($projet);

        self::assertCount(0, $page->filter('table[data-confrontation-profils]'));
        self::assertStringContainsString('Aucune affectation', $page->filter('[data-confrontation-vide]')->text());
    }

    private function projetVentile(): string
    {
        $projet = $this->base->creerProjet('camille-cp');
        $back = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $back, self::lundi(0), '40');
        $this->base->ajouterAffectation($projet, $back, self::lundi(1), '10', 'provisoire');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(0), '14');
        $this->base->ajouterResteAFaire($this->base->creerLot($projet, '100', 'Développement'), '62', profilCode: 'dev_back');
        $this->base->ajouterResteAFaire($this->base->creerLot($projet, '30', 'Recette'), '28');

        return $projet;
    }

    private function ouvrir(string $projet): \Symfony\Component\DomCrawler\Crawler
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $this->client->request('GET', '/projets/' . $projet . '/staffing');
        self::assertResponseIsSuccessful();

        return $this->client->getCrawler();
    }

    private static function lundi(int $decalage): string
    {
        return HorlogeFigee::relatif('monday this week')->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }
}
