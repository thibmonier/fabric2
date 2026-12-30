<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-018 : « Décisions à prendre » de l'accueil du directeur, même contenu à l'écran et dans GET /api/v1/accueil, absent pour le chef de projet.
final class DecisionsAccueilTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;
    private string $rougeSansAnalyse;
    private string $rougeAnalyse;
    private string $orangeAnalyse;
    private string $vert;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
        $this->rougeSansAnalyse = $this->projet('rouge');
        $this->rougeAnalyse = $this->projet('rouge');
        $this->orangeAnalyse = $this->projet('orange');
        $this->projet('orange');
        $this->vert = $this->projet('vert');
        $this->point($this->rougeAnalyse, 'Recette usager plus longue que prévu.');
        $this->point($this->orangeAnalyse, 'Sous surveillance, rien à trancher.');
    }

    // CA-1 : chiffres, cause et échéance sont visibles pour chaque projet critique.
    public function testChaqueProjetCritiqueEstUneDecisionAvecSesChiffresEtSaCause(): void
    {
        $this->ouvrir('dominique-dp');

        $decision = $this->decision($this->rougeAnalyse);
        self::assertSame('analyse', $decision->attr('data-nature'));
        self::assertStringContainsString('Critique', $decision->text());
        self::assertStringContainsString('Dérive', $decision->text());
        self::assertStringContainsString('Recette usager plus longue que prévu.', $decision->text());
        self::assertStringStartsWith('Décider', trim($decision->filter('[data-decision-action]')->text()));
        self::assertSame('/projets/' . $this->rougeAnalyse, $decision->filter('[data-decision-action]')->attr('href'));
        self::assertSelectorTextContains('[data-section=decisions]', '2 projets critiques sur 5');
    }

    // CA-4 : un rouge sans point hebdomadaire le dit, et propose de demander l'analyse.
    public function testUnRougeSansAnalyseLeDit(): void
    {
        $this->ouvrir('dominique-dp');

        $decision = $this->decision($this->rougeSansAnalyse);
        self::assertSame('sans_analyse', $decision->attr('data-nature'));
        self::assertStringContainsString('Aucune analyse du chef de projet', $decision->filter('[data-sans-analyse]')->text());
        self::assertStringStartsWith('Demander l\'analyse', trim($decision->filter('[data-decision-action]')->text()));
    }

    // CA-2 : un orange déjà analysé n'est pas une décision, il reste à surveiller ; le vert n'apparaît nulle part.
    public function testUnOrangeAnalyseResteASurveillerSansEtreUneDecision(): void
    {
        $this->ouvrir('dominique-dp');

        self::assertCount(0, $this->client->getCrawler()->filter('[data-decision="' . $this->orangeAnalyse . '"]'));
        self::assertCount(0, $this->client->getCrawler()->filter('[data-decision="' . $this->vert . '"]'));
        $surveille = $this->client->getCrawler()->filter('[data-a-surveiller]');
        self::assertStringContainsString('À surveiller', $surveille->text());
        self::assertCount(1, $surveille->filter('a[href="/projets/' . $this->orangeAnalyse . '"]'));
        self::assertStringContainsString('1 point hebdomadaire manquant', $this->client->getCrawler()->filter('[data-a-relancer]')->text());
    }

    // CA-3 : une demande d'arbitrage ouverte est une décision avec un accès direct à sa réponse.
    public function testUnArbitrageOuvertEstUneDecisionAvecAccesDirectALaReponse(): void
    {
        $arbitrage = $this->arbitrage($this->orangeAnalyse, 'Décaler la bêta d\'une semaine ?', '+10 days');
        $this->ouvrir('dominique-dp');

        $decision = $this->decision($this->orangeAnalyse);
        self::assertSame('arbitrage', $decision->attr('data-nature'));
        self::assertStringContainsString('Décaler la bêta d\'une semaine ?', $decision->text());
        self::assertSame('#demande-' . $arbitrage, $decision->filter('[data-decision-action]')->attr('href'));
        self::assertCount(1, $this->client->getCrawler()->filter('[data-demande="' . $arbitrage . '"] #demande-' . $arbitrage));
        self::assertCount(0, $this->client->getCrawler()->filter('[data-a-surveiller] a[href="/projets/' . $this->orangeAnalyse . '"]'), 'Un projet avec une décision attendue n\'est plus seulement à surveiller.');
    }

    public function testUnRougeAvecArbitrageOuvertPorteLesOptionsDeLArbitrage(): void
    {
        $arbitrage = $this->arbitrage($this->rougeSansAnalyse, 'Réduire la recette ?', '+5 days', ['Réduire aux parcours prioritaires', 'Conserver, 40 jours de plus']);
        $this->ouvrir('dominique-dp');

        $decision = $this->decision($this->rougeSansAnalyse);
        self::assertSame('arbitrage', $decision->attr('data-nature'));
        self::assertStringContainsString('Réduire aux parcours prioritaires', $decision->text());
        self::assertStringContainsString('Conserver, 40 jours de plus', $decision->text());
        self::assertSame('#demande-' . $arbitrage, $decision->filter('[data-decision-action]')->attr('href'));
        self::assertCount(1, $this->client->getCrawler()->filter('[data-decision="' . $this->rougeSansAnalyse . '"]'));
    }

    public function testSansDecisionLeBlocLeDit(): void
    {
        $this->connexion->executeStatement('DELETE FROM fait_quotidien_projet');
        $this->ouvrir('dominique-dp');

        self::assertSelectorTextContains('[data-section=decisions]', 'Aucune décision à prendre');
        self::assertCount(0, $this->client->getCrawler()->filter('[data-decision]'));
    }

    // CA-5 : le chef de projet ne reçoit pas le bloc, à l'écran comme dans l'API.
    public function testLeChefDeProjetNeRecoitPasLeBloc(): void
    {
        $this->ouvrir('camille-cp');
        self::assertSelectorNotExists('[data-section=decisions]');

        $accueil = $this->api('camille-cp');
        self::assertNull($accueil['decisions'] ?? null);
    }

    public function testLApiDuDirecteurPorteLesMemesDecisionsQueLEcran(): void
    {
        $arbitrage = $this->arbitrage($this->rougeSansAnalyse, 'Réduire la recette ?', '+5 days', ['A', 'B']);

        $bloc = $this->api('dominique-dp')['decisions'] ?? null;

        self::assertIsArray($bloc);
        self::assertIsArray($bloc['decisions']);
        self::assertIsArray($bloc['aSurveiller']);
        self::assertSame([5, 2, 1, 1], [$bloc['projets'], $bloc['projetsCritiques'], $bloc['arbitragesOuverts'], $bloc['aRelancer']]);
        $parProjet = [];
        foreach ($bloc['decisions'] as $d) {
            \is_array($d) && \is_string($d['projetId']) && $parProjet[$d['projetId']] = $d;
        }
        self::assertSame(['arbitrage', 'rouge', true, $arbitrage, ['A', 'B']], [$parProjet[$this->rougeSansAnalyse]['nature'], $parProjet[$this->rougeSansAnalyse]['sante'], $parProjet[$this->rougeSansAnalyse]['critique'], $parProjet[$this->rougeSansAnalyse]['arbitrageId'], $parProjet[$this->rougeSansAnalyse]['options']]);
        self::assertSame(['analyse', 'Recette usager plus longue que prévu.'], [$parProjet[$this->rougeAnalyse]['nature'], $parProjet[$this->rougeAnalyse]['cause']]);
        self::assertSame([$this->orangeAnalyse], array_column($bloc['aSurveiller'], 'id'));
    }

    public function testLAdministrateurNAPasAccesALAccueilApi(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/api/v1/accueil', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
    }

    /** @return array<mixed> */
    private function api(string $profil): array
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/api/v1/accueil', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        return $donnees;
    }

    private function decision(string $projet): \Symfony\Component\DomCrawler\Crawler
    {
        $decision = $this->client->getCrawler()->filter('[data-decision="' . $projet . '"]');
        self::assertCount(1, $decision, 'Une décision pour ce projet.');

        return $decision;
    }

    private function ouvrir(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/accueil');
        self::assertResponseIsSuccessful();
    }

    private function projet(string $sante): string
    {
        $projet = $this->base->creerProjet('camille-cp', '100000', '100');
        $jour = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('Y-m-d');
        $this->connexion->executeStatement(
            "INSERT INTO fait_quotidien_projet (projet_id, jour, consomme_jours, raf_jours, statut_calcule, sante_calculee) VALUES (:p, :j, 0, NULL, 'raf_incomplet', :s)",
            ['p' => $projet, 'j' => $jour, 's' => $sante],
        );

        return $projet;
    }

    private function point(string $projet, string $synthese): void
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', [
            'id' => $id,
            'projet_id' => $projet,
            'semaine' => (new \DateTimeImmutable('monday this week', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'),
            'synthese' => $synthese,
            'statut_global' => 'rouge',
            'statut_affiche' => 'rouge',
            'saisi_par' => 'camille-cp',
            'saisi_le' => (new \DateTimeImmutable('now'))->format('Y-m-d\TH:i:sP'),
        ]);
        foreach (['delais', 'perimetre_qualite', 'budget', 'relation_client'] as $axe) {
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable']);
        }
    }

    /** @param list<string> $options */
    private function arbitrage(string $projet, string $cause, string $decalage, array $options = ['Oui', 'Non']): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('arbitrage', ['id' => $id, 'projet_id' => $projet, 'cause' => $cause, 'options' => json_encode($options, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'echeance' => (new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris')))->modify($decalage)->format('Y-m-d'), 'statut' => 'ouverte', 'demande_par' => 'camille-cp', 'demande_le' => (new \DateTimeImmutable('-1 day'))->format('Y-m-d H:i:sP')]);

        return $id;
    }
}
