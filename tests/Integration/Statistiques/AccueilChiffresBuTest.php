<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-020 (CA-1, CA-4, CA-5) : bloc « Chiffres de la BU » de l'accueil du directeur (maquette chiffres-bu) ; même handler et même droit que l'API.
final class AccueilChiffresBuTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const array CODES = ['tace', 'intercontrat', 'conges', 'ca_produit', 'marge', 'tjm_realise', 'carnet', 'facturation'];

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
    }

    public function testCA1LeDirecteurVoitLesHuitChiffresDansLOrdreDeLEcranAvecUnLienVersLeurDetail(): void
    {
        $this->ouvrir('dominique-dp');

        $codes = $this->client->getCrawler()->filter('[data-chiffres-bu] [data-chiffre-bu-tuile]')->each(static fn($n): string => (string) $n->attr('data-chiffre-bu-tuile'));
        self::assertSame(self::CODES, $codes);
        foreach (self::CODES as $code) {
            self::assertCount(1, $this->client->getCrawler()->filter('[data-chiffre-bu-tuile="' . $code . '"] a[href="/bu/chiffres/' . $code . '"]'), 'Lien vers le détail de ' . $code . '.');
        }
        self::assertSelectorTextContains('[data-chiffres-bu] h2', 'Chiffres de la BU');
    }

    public function testCA5UnChiffreSansDonneeEstNonDisponibleAvecUnLibelleEtSansChiffreInvente(): void
    {
        $this->ouvrir('dominique-dp');

        $tuile = $this->texte('[data-chiffre-bu-tuile="carnet"]');
        self::assertStringContainsString('Non disponible', $tuile);
        self::assertStringContainsString('—', $tuile);
        self::assertSelectorExists('[data-chiffre-bu-tuile="carnet"].kpi--absent');
    }

    public function testSansDonneeChaqueTuileLeDitEnToutesLettresMemeSansCible(): void
    {
        $this->ouvrir('dominique-dp');

        self::assertStringContainsString('Non disponible', $this->texte('[data-chiffre-bu-tuile="conges"]'));
        self::assertStringContainsString('Non disponible', $this->texte('[data-chiffre-bu-tuile="tace"]'));
    }

    // US-051 CA-1 : le 1er janvier sans temps en janvier, les tuiles montrent décembre et le disent.
    public function testLe1erDuMoisSansTempsLesTuilesMontrentLeMoisPrecedentAvecLaMention(): void
    {
        HorlogeFigee::figer('2027-01-01T10:00:00+01:00');
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $base->definirCoutProfil('dev', '300');
        $projet = $base->creerProjet(montantContrat: '100000');
        $base->ajouterTempsDe($base->creerCollaborateur('dev'), $projet, $base->creerLot($projet, '200'), '2026-12-14', '20');

        $this->ouvrir('dominique-dp');

        self::assertSelectorTextContains('[data-chiffres-bu-repli]', 'Chiffres de décembre : aucun temps saisi en janvier');
        self::assertSelectorTextContains('[data-chiffres-bu] .panneau__sous-titre', 'Décembre 2026');
        self::assertStringNotContainsString('Non disponible', $this->texte('[data-chiffre-bu-tuile="tace"]'));
        $this->client->request('GET', '/api/v1/bu/chiffres');
        self::assertSame('2026-12', json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['mois']);
        self::assertSame('2027-01', json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['repli']);
    }

    public function testSansAucunTempsNullePartAucuneMentionDeRepliNEstAffichee(): void
    {
        $this->ouvrir('dominique-dp');

        self::assertSelectorNotExists('[data-chiffres-bu-repli]');
    }

    protected function tearDown(): void
    {
        HorlogeFigee::degeler();
        parent::tearDown();
    }

    public function testLAdministrateurNeVoitPasLeBlocQuiAPourAccueilUneCoqueVide(): void
    {
        $this->ouvrir('admin');

        // L'accueil de l'administrateur ne compose rien : le bloc n'existe pas.
        self::assertSelectorNotExists('[data-chiffres-bu]');
    }

    public function testCA4LeChefDeProjetNeVoitPasLeBloc(): void
    {
        $this->ouvrir('camille-cp');

        self::assertSelectorNotExists('[data-chiffres-bu]');
    }

    private function ouvrir(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/accueil');
        self::assertResponseIsSuccessful();
    }

    private function texte(string $selecteur): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $this->client->getCrawler()->filter($selecteur)->first()->text()));
    }
}
