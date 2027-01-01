<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-009 : bloc Échéancier de la fiche projet (CA-1 à CA-4), état vide, masquage des montants, parité avec l'API.
final class EcheancierEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private CasMarges $cas;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->cas = new CasMarges($this->base);
    }

    public function testLeTableauMontreDateMontantStatutEtRetardDeChaqueEcheance(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->base->ajouterEcheance($projet, 'Commande', '2026-09-15', '21600', 'encaissee', '2026-09-16');
        $this->base->ajouterEcheance($projet, 'Revue trimestrielle', self::jour('-8 days'), '14400');
        $this->base->ajouterEcheance($projet, 'Solde', self::jour('+60 days'), '130', 'prevue');

        $page = $this->ouvrir($projet);

        $lignes = $page->filter('[data-echeancier] tr[data-echeance]');
        self::assertCount(3, $lignes);
        self::assertSame('Commande', trim($lignes->eq(0)->filter('th[scope=row]')->text()));
        self::assertSame('15/09/2026', trim($lignes->eq(0)->filter('[data-echeance-date]')->text()));
        self::assertSame('21 600 €', $this->texte($lignes->eq(0)->filter('[data-echeance-montant]')));
        self::assertSame('Encaissée', $this->texte($lignes->eq(0)->filter('[data-echeance-statut]')));
        self::assertSame('Sans objet', $this->texte($lignes->eq(0)->filter('[data-echeance-retard]')));
        self::assertSame('À facturer', $this->texte($lignes->eq(1)->filter('[data-echeance-statut]')));
        self::assertSame('8 jours de retard', $this->texte($lignes->eq(1)->filter('[data-echeance-retard]')));
        self::assertSame('Prévue', $this->texte($lignes->eq(2)->filter('[data-echeance-statut]')));
        self::assertSame('Pas encore due', $this->texte($lignes->eq(2)->filter('[data-echeance-retard]')));
        self::assertCount(1, $page->filter('[data-echeancier] caption'));
        self::assertCount(5, $page->filter('[data-echeancier] thead th'));
    }

    public function testUneEcheanceNonFactureeDepasseeAfficheUneAlerteOrangeLieeALEcheance(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $id = $this->base->ajouterEcheance($projet, 'Revue trimestrielle', self::jour('-8 days'), '14400');

        $page = $this->ouvrir($projet);

        $alerte = $page->filter('[data-alerte-echeance]');
        self::assertCount(1, $alerte);
        // Carte statique : annoncée poliment (status), pas à chaque chargement (alert).
        self::assertSame('status', $alerte->attr('role'));
        self::assertSame('orange', $alerte->attr('data-niveau'));
        self::assertStringContainsString('À surveiller', $alerte->text());
        self::assertStringContainsString('Échéance non facturée : 8 jours pour un seuil à surveiller de 5 jours.', $this->texte($alerte));
        self::assertStringContainsString('« Revue trimestrielle », 14 400 €', $this->texte($alerte));
        self::assertSame('#echeance-' . $id, $alerte->filter('a')->attr('href'));
        self::assertCount(1, $page->filter('tr#echeance-' . $id));
    }

    public function testElleEstCritiqueA16Jours(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->base->ajouterEcheance($projet, 'Revue trimestrielle', self::jour('-16 days'), '14400');

        $alerte = $this->ouvrir($projet)->filter('[data-alerte-echeance]');

        self::assertSame('rouge', $alerte->attr('data-niveau'));
        self::assertStringContainsString('Critique', $alerte->text());
    }

    public function testUneEcheanceFactureeEnRetardNAfficheAucuneAlerte(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->base->ajouterEcheance($projet, 'Revue trimestrielle', self::jour('-20 days'), '14400', 'facturee', self::jour('-2 days'));

        self::assertCount(0, $this->ouvrir($projet)->filter('[data-alerte-echeance]'));
    }

    public function testSansEcheanceLEtatVideEstExplicite(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);

        $page = $this->ouvrir($projet);

        self::assertCount(1, $page->filter('[data-echeancier-vide]'));
        self::assertStringContainsString('Aucune échéance n\'est enregistrée pour ce projet.', $page->filter('[data-echeancier-vide]')->text());
        self::assertCount(0, $page->filter('[data-echeancier] table'));
    }

    public function testMargeMasqueeAucunEuroEtLeMotifALaPlace(): void
    {
        [$projet] = $this->cas->avecPersonnes(2);
        $this->base->ajouterEcheance($projet, 'Revue trimestrielle', self::jour('-8 days'), '14400');

        $page = $this->ouvrir($projet);

        self::assertCount(1, $page->filter('[data-echeancier] [data-motif-masquage]'));
        self::assertSame('Masqué', $this->texte($page->filter('[data-echeancier] [data-echeance-montant]')->first()));
        self::assertStringNotContainsString('€', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('€', $this->texte($page->filter('[data-alerte-echeance]')), 'L\'alerte ne dit pas le montant.');
    }

    public function testLEcranRefuseLeChefDeProjetDUnAutreProjet(): void
    {
        [$projet] = $this->cas->avecPersonnes(6, chef: 'alex-cp');
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);

        $this->client->request('GET', '/projets/' . $projet);

        self::assertResponseStatusCodeSame(403);
    }

    public function testLEcranEtLApiDisentLaMemeChose(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->base->ajouterEcheance($projet, 'Commande', '2026-09-15', '21600', 'encaissee', '2026-09-16');
        $this->base->ajouterEcheance($projet, 'Revue trimestrielle', self::jour('-16 days'), '14400');
        $page = $this->ouvrir($projet);
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/echeances', server: ['HTTP_ACCEPT' => 'application/json']);
        /** @var array{echeances: list<array{libelle: string, statutLibelle: string, retardJours: int, niveau: ?string}>, alerte: ?array{niveau: string}} $api */
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        $lignes = $page->filter('tr[data-echeance]');
        self::assertCount(\count($api['echeances']), $lignes);
        foreach ($api['echeances'] as $position => $echeance) {
            self::assertSame($echeance['libelle'], trim($lignes->eq($position)->filter('th')->text()));
            self::assertSame($echeance['statutLibelle'], $this->texte($lignes->eq($position)->filter('[data-echeance-statut]')));
            self::assertSame($echeance['niveau'], $lignes->eq($position)->attr('data-niveau') ?: null);
        }
        self::assertSame($api['alerte']['niveau'] ?? null, $page->filter('[data-alerte-echeance]')->attr('data-niveau'));
    }

    private function ouvrir(string $projet): Crawler
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $page = $this->client->request('GET', '/projets/' . $projet);
        self::assertResponseIsSuccessful();

        return $page;
    }

    private function texte(Crawler $noeud): string
    {
        return trim(preg_replace('/\s+/u', ' ', $noeud->text()) ?? '');
    }

    private static function jour(string $decalage): string
    {
        return (HorlogeFigee::relatif('today ' . $decalage))->format('Y-m-d');
    }
}
