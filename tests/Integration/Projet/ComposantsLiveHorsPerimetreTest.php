<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// Sprint 8, audit de sécurité : un chef de projet qui rejoue l'état signé d'un composant d'un autre projet reçoit 404, jamais 403.
final class ComposantsLiveHorsPerimetreTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private Connection $connexion;
    private string $projet;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->projet = (new BaseProjets($this->connexion))->creerProjet('camille-cp', '100000', '100');
    }

    public function testLeComposantDeRisquesRejoueParUnAutreChefDeProjetRepond404EnLectureEtEnEcriture(): void
    {
        $this->rejouer('/projets/' . $this->projet, 'DeclarationRisque', 'declarer', ['libelle' => 'Intrus', 'gravite' => 'faible', 'action' => 'Agir', 'responsable' => 'Moi', 'echeance' => '29/01/2027'], 404);

        self::assertSame(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM risque'));
    }

    public function testLeComposantDeRisquesRerenduParUnAutreChefDeProjetRepond404SansAction(): void
    {
        $this->rejouer('/projets/' . $this->projet, 'DeclarationRisque', '', ['libelle' => 'Intrus'], 404);
    }

    public function testLeComposantDeRisquesRejoueParLeDirecteurRepond403EnEcritureSeulement(): void
    {
        $this->rejouer('/projets/' . $this->projet, 'DeclarationRisque', 'declarer', ['libelle' => 'Intrus', 'gravite' => 'faible', 'action' => 'Agir', 'responsable' => 'Moi', 'echeance' => '29/01/2027'], 403, 'dominique-dp');

        self::assertSame(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM risque'));
    }

    public function testLeComposantDeTempsRejoueParUnAutreChefDeProjetRepond404(): void
    {
        $this->rejouer('/projets/' . $this->projet . '/temps', 'DetailTempsLive', '', ['decoupage' => 'profil'], 404);
    }

    public function testLeComposantDeReportRejoueParUnAutreChefDeProjetRepond404(): void
    {
        $alerte = (new BaseAlertes($this->connexion))->ouvrir($this->projet, 'derive_budget', 'orange', '2026-12-10');

        $this->rejouer('/alertes/' . $alerte . '?reporter=1', 'ReportAlerte', 'reporter', ['date' => '2026-12-20'], 404);

        self::assertNull($this->connexion->fetchOne('SELECT reportee_jusqu_au FROM alerte WHERE id = :id', ['id' => $alerte]));
    }

    public function testLeComposantDePreparationRejoueParUnChefDeProjetHorsPerimetreRepond404SansAppelDIa(): void
    {
        $this->rejouer('/projets/' . $this->projet . '/preparation-point', 'PreparationPoint', 'preparer', [], 404, 'alex-cp', 'dominique-dp');

        self::assertSame(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM appel_ia'));
    }

    /** @param array<string, string> $modifies */
    private function rejouer(string $page, string $composant, string $action, array $modifies, int $statut, string $intrus = 'alex-cp', string $profil = 'camille-cp'): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', $page);
        $etat = $this->client->getCrawler();
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $intrus]);

        ComposantLive::appeler($this->client, $etat, $action, $modifies, $composant);

        self::assertResponseStatusCodeSame($statut);
    }
}
