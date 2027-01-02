<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * @phpstan-type Accueil array{decisions: array{projetsCritiques: int}, margePerdue: array{euros: ?string}}
 * @phpstan-type Finance array{margePerdueTotale: ?string, projets: list<array{id: string, margePerdue: ?string}>, projetsSousMarge: ?list<array{id: string, margePerdue: ?string}>, retard: array{echeances: int, montant: ?string, jours: int}}
 * @phpstan-type Projets array{repartition: array{critiques: int}}
 */
// US-059 (TASK-448, ADR-012 « une seule source par chiffre ») : chaque chiffre de l'accueil du directeur est celui de son dashboard, même jeu de données, même filtre par défaut.
final class CoherenceAccueilDashboardsTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private string $critique;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($connexion);
        $this->base->definirCoutProfil('dev', '300');
        // Un projet critique qui perd de la marge, un projet sous contrôle qui en perd aussi : la marge perdue des deux écrans doit les compter de la même façon.
        $this->critique = $this->projet($connexion, '100000', '50', '200', '160', 'rouge');
        $this->projet($connexion, '80000', '40', '150', '300', 'vert');
        $this->base->ajouterEcheance($this->critique, 'Jalon 1', HorlogeFigee::jour('-10 days'), '12000');
        $this->base->ajouterEcheance($this->critique, 'Jalon 2', HorlogeFigee::jour('-3 days'), '5000');
    }

    public function testLesChiffresDeLAccueilSontCeuxDeLeurDashboard(): void
    {
        $this->session('dominique-dp');
        /** @var Accueil $accueil */
        $accueil = $this->json('/api/v1/accueil');
        /** @var Finance $finance */
        $finance = $this->json('/api/v1/bu/finance');
        /** @var Projets $projets */
        $projets = $this->json('/api/v1/bu/projets');

        self::assertSame($projets['repartition']['critiques'], $accueil['decisions']['projetsCritiques'], 'Projets critiques.');
        // Une seule règle (MargePerduProjet) : l'accueil cumule les seuls projets critiques, Finance liste tous les projets sous leur marge vendue ; le projet critique pèse le même montant des deux côtés.
        $ligneCritique = array_find($finance['projetsSousMarge'] ?? [], fn(array $l): bool => $l['id'] === $this->critique);
        self::assertNotNull($ligneCritique, 'Le projet critique figure dans la liste de Finance.');
        self::assertNotNull($accueil['margePerdue']['euros'], 'Le projet critique a une marge perdue chiffrée.');
        self::assertSame($ligneCritique['margePerdue'], $accueil['margePerdue']['euros'], 'Marge perdue d\'un projet : la même règle à l\'accueil et sur Finance.');
        self::assertCount(2, $finance['projetsSousMarge'] ?? [], 'Finance liste aussi le projet sous contrôle, que l\'accueil ne cumule pas.');
        $this->client->request('GET', '/accueil');
        $tuile = $this->client->getCrawler()->filter('[data-kpi=facturation-retard]')->text();
        self::assertStringContainsString('17 000 €', $tuile, 'Facturation en retard : le montant de Finance.');
        self::assertSame('17000.00', $finance['retard']['montant']);
        self::assertStringContainsString($finance['retard']['echeances'] . ' échéances', $tuile);
        self::assertStringContainsString($finance['retard']['jours'] . ' jours', $tuile);
    }

    public function testLesDeuxEcransNommentLeurPerimetreEtDisentLaMemeMargePerdueDuProjetCritique(): void
    {
        $this->session('dominique-dp');
        $this->client->request('GET', '/accueil');
        $tuile = $this->client->getCrawler()->filter('[data-kpi=marge-perdue]');
        self::assertStringContainsString('Projets critiques', $tuile->text(), 'L\'accueil nomme son périmètre.');
        self::assertSame('/finance#titre-projets-sous-marge', $tuile->filter('a')->attr('href'));
        self::assertStringContainsString('Voir tous les projets sous leur marge vendue', $tuile->filter('a')->text());
        $montantAccueil = $tuile->filter('.kpi__valeur')->text();

        $this->client->request('GET', '/finance');
        self::assertSelectorTextContains('[data-sous-marge-tuile=marge_perdue]', 'Tous les projets sous leur marge vendue');
        self::assertSelectorTextContains('[data-sous-marge-tuile=projets_sous_marge]', '2 sur 2');
        self::assertSelectorCount(2, '[data-sous-marge-projet]');
        $montants = $this->client->getCrawler()->filter('[data-sous-marge-perdu]')->each(static fn($n): float => (float) str_replace(['−', ',', ' k€'], ['', '.', ''], $n->text()));
        $decroissants = $montants;
        rsort($decroissants);
        self::assertSame($decroissants, $montants, 'Triée par montant perdu, du plus grand au plus petit.');
        self::assertSame($montantAccueil, $this->client->getCrawler()->filter('[data-sous-marge-projet="' . $this->critique . '"] [data-sous-marge-perdu]')->text(), 'Même montant sur l\'accueil et dans la liste de Finance.');
        self::assertStringStartsWith('−', $montantAccueil);
        // Le cumul des critiques (accueil) ne dépasse jamais le total de la liste (Finance) : un périmètre contenu dans l'autre.
        /** @var Finance $finance */
        $finance = $this->json('/api/v1/bu/finance');
        /** @var Accueil $accueil */
        $accueil = $this->json('/api/v1/accueil');
        self::assertLessThanOrEqual((float) $finance['margePerdueTotale'], (float) $accueil['margePerdue']['euros']);
    }

    public function testLAccueilListeLesProjetsCritiquesEtLeTotalReprendLaTuile(): void
    {
        $this->session('dominique-dp');
        $this->client->request('GET', '/accueil');

        $tuile = $this->client->getCrawler()->filter('[data-kpi=marge-perdue] .kpi__valeur')->text();
        self::assertSelectorCount(1, '[data-critique-projet]');
        self::assertSelectorTextContains('[data-critique-projet="' . $this->critique . '"] th', 'Client');
        self::assertSame($tuile, $this->client->getCrawler()->filter('[data-critique-projet="' . $this->critique . '"] [data-critique-perdu]')->text(), 'Même montant que la tuile.');
        self::assertSelectorTextContains('[data-critiques-total]', 'Total : ' . $tuile . ' sur 1 projet');
    }

    public function testFinanceDitLaPartDesProjetsCritiquesDuMemeMontantQueLAccueil(): void
    {
        $this->session('dominique-dp');
        $this->client->request('GET', '/accueil');
        $montantAccueil = ltrim($this->client->getCrawler()->filter('[data-kpi=marge-perdue] .kpi__valeur')->text(), '−');

        $this->client->request('GET', '/finance');

        self::assertSelectorTextContains('[data-sous-marge-tuile=critiques]', 'Dont projets critiques');
        self::assertSelectorTextContains('[data-sous-marge-tuile=critiques] .kpi__valeur', $montantAccueil);
        self::assertSelectorTextContains('[data-sous-marge-tuile=critiques]', '1 projet');
    }

    public function testLaColonneMargeDeFinanceNeDitPasCritiqueLaOuLaSanteDuProjetLeDit(): void
    {
        $this->session('dominique-dp');
        $this->client->request('GET', '/finance');

        $entetes = $this->client->getCrawler()->filter('[data-sous-marge-liste] thead th')->each(static fn($n): string => trim($n->text()));
        self::assertContains('Marge', $entetes);
        self::assertNotContains('Statut', $entetes);
        foreach ($this->client->getCrawler()->filter('[data-sous-marge-statut]') as $cellule) {
            self::assertStringNotContainsString('Critique', $cellule->textContent);
        }
    }

    public function testUneEcheanceFactureeEnPlusChangeLAccueilEtLeDashboardFinanceDesMemesMontants(): void
    {
        $this->session('dominique-dp');
        /** @var Finance $avant */
        $avant = $this->json('/api/v1/bu/finance');
        $connexion = self::getContainer()->get(Connection::class);
        $connexion->executeStatement("UPDATE echeance SET statut = 'facturee', date_facturation = :jour WHERE libelle = 'Jalon 1'", ['jour' => HorlogeFigee::jour()]);

        /** @var Finance $apres */
        $apres = $this->json('/api/v1/bu/finance');
        $this->client->request('GET', '/accueil');
        $tuile = $this->client->getCrawler()->filter('[data-kpi=facturation-retard]')->text();

        self::assertSame('17000.00', $avant['retard']['montant']);
        self::assertSame('5000.00', $apres['retard']['montant']);
        self::assertStringContainsString('5 000 €', $tuile, 'L\'accueil a suivi le dashboard.');
        self::assertStringContainsString('1 échéance', $tuile);
    }

    public function testLesCoutsMasquesLeSontSurLAccueilEtLeDashboardFinance(): void
    {
        $this->session('admin');
        /** @var Finance $finance */
        $finance = $this->json('/api/v1/bu/finance');

        self::assertNull($finance['margePerdueTotale'], 'Masquée sur le dashboard.');
        $this->client->request('GET', '/accueil');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-kpi=marge-perdue]', 'Absente de l\'accueil comme du dashboard.');
    }

    private function projet(Connection $connexion, string $contrat, string $consomme, string $vendu, string $reste, string $sante): string
    {
        $projet = $this->base->creerProjet('camille-cp', $contrat, null, '60000', '1000');
        $lot = $this->base->creerLot($projet, $vendu);
        $this->base->ajouterResteAFaire($lot, $reste);
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, $lot, HorlogeFigee::jour('-14 days'), $consomme);
        $connexion->insert('fait_quotidien_projet', ['projet_id' => $projet, 'jour' => HorlogeFigee::jour('-7 days'), 'consomme_jours' => $consomme, 'raf_jours' => $reste, 'statut_calcule' => 'complet', 'sante_calculee' => $sante]);

        return $projet;
    }

    private function session(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
    }

    /** @return array<mixed> */
    private function json(string $chemin): array
    {
        $this->client->request('GET', $chemin, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        \assert(\is_array($donnees));

        return $donnees;
    }
}
