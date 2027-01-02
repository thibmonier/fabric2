<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Domain\Ia\AssistantPreparation;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use App\Tests\Support\Projet\IaEnMemoire;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-070 : écran « Préparer le point CP / DP » (Live Component PreparationPoint), mêmes handler et droit que l'API ; adaptateur simulé, PostgreSQL réel.
final class PreparationPointEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;
    private string $projet;
    /** @var list<string> */
    private array $notes = [];
    /** @var list<string> */
    private array $risques = [];

    protected function setUp(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
        $this->projet = $this->base->creerProjet();
    }

    protected function tearDown(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
    }

    public function testLeDirecteurOuvreLEcranAvecUnBoutonActifEtAucunElement(): void
    {
        $this->avecSources();

        $this->ouvrir('dominique-dp');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-preparation-point]');
        self::assertSelectorNotExists('button[data-preparer-point][aria-disabled="true"]');
        self::assertSelectorTextContains('button[data-preparer-point]', 'Préparer le point');
        self::assertSelectorNotExists('[data-element]');
        self::assertSelectorExists('nav[aria-label="Sections du projet"]');
    }

    /** US-065 : 404 hors périmètre ; 403 pour qui voit le projet sans pouvoir préparer (le chef de projet responsable, l'administrateur). */
    public function testHorsPerimetre404EtProjetVisibleSansDroit403(): void
    {
        foreach (['alex-cp' => 404, 'camille-cp' => 403, 'admin' => 403] as $profil => $statut) {
            $this->ouvrir($profil);
            self::assertResponseStatusCodeSame($statut, $profil);
        }
    }

    public function testLaFicheProposeLeLienAuDirecteurSeul(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'dominique-dp']);
        $this->client->request('GET', '/projets/' . $this->projet);
        self::assertSame('/projets/' . $this->projet . '/preparation-point', $this->client->getCrawler()->filter('a[data-action-preparation-point]')->attr('href'));

        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $this->client->request('GET', '/projets/' . $this->projet);
        self::assertSelectorNotExists('[data-action-preparation-point]');
    }

    public function testChaqueElementRenvoieASaNoteOuASonRisqueEtEstMarqueNonValide(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');

        $this->appeler('preparer');

        $page = $this->client->getCrawler();
        self::assertCount(5, $page->filter('[data-element]'));
        self::assertStringContainsString('Proposition de l\'IA, non validée', $page->filter('[data-proposition-etiquette]')->text());
        self::assertStringContainsString('Simulation', $page->filter('[data-simulation]')->text());
        $liens = $page->filter('[data-element] a[data-source]')->each(static fn($n): string => (string) $n->attr('href'));
        self::assertCount(5, $liens);
        foreach ($this->notes as $note) {
            self::assertContains('/projets/' . $this->projet . '/notes#note-' . $note, $liens);
        }
        foreach ($this->risques as $risque) {
            self::assertContains('/projets/' . $this->projet . '#risque-' . $risque, $liens);
        }
        self::assertSame(1, $this->compter('appel_ia'));
    }

    // Audit UX s9 : la case fait 22 px, la zone cliquable (le libellé qui la contient) doit faire au moins 44 px (WCAG 2.5.8, vérifié par Tools/verifier-mobile).
    public function testLaCaseEstDansUnLibelleCliquableDe44Pixels(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');

        $page = $this->client->getCrawler();
        self::assertCount(5, $page->filter('label.preparation__ligne input[type=checkbox][data-retenir]'));
        $css = (string) file_get_contents(\dirname(__DIR__, 3) . '/assets/styles/preparation-point.css');
        self::assertMatchesRegularExpression('/\.preparation__ligne\s*\{[^}]*min-height:\s*44px/', $css);
    }

    public function testLesSourcesPortentLAncreVersLaquelleLesLiensPointent(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');

        $this->client->request('GET', '/projets/' . $this->projet . '/notes');
        foreach ($this->notes as $note) {
            self::assertSelectorExists('#note-' . $note);
        }
        $this->client->request('GET', '/projets/' . $this->projet);
        foreach ($this->risques as $risque) {
            self::assertSelectorExists('#risque-' . $risque);
        }
    }

    public function testLaSelectionValideeGardeLesElementsRetenusEtLeurTexteCorrige(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');

        $this->appeler('valider', ['retenus.0' => '1', 'retenus.1' => '0', 'retenus.2' => '1', 'retenus.3' => '0', 'retenus.4' => '0', 'textes.0' => 'Texte corrigé par le directeur']);

        $page = $this->client->getCrawler();
        self::assertCount(2, $page->filter('[data-selection-validee] li'));
        self::assertStringContainsString('Texte corrigé par le directeur', $page->filter('[data-selection-validee]')->text());
        self::assertSame(1, $this->compter('appel_ia'));
    }

    public function testSansAucuneSelectionLaValidationEstRefusee(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');

        $this->appeler('valider', ['retenus.0' => '0', 'retenus.1' => '0', 'retenus.2' => '0', 'retenus.3' => '0', 'retenus.4' => '0']);

        self::assertSelectorExists('[data-selection-vide]');
        self::assertSelectorNotExists('[data-selection-validee]');
    }

    public function testToutEcarterVideLaProposition(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');

        $this->appeler('toutEcarter');

        self::assertSelectorNotExists('[data-element]');
        self::assertSelectorExists('button[data-preparer-point]');
    }

    public function testSansNoteNiRisqueAucunAppelEtUnEtatVide(): void
    {
        $this->ouvrir('dominique-dp');

        $this->appeler('preparer');

        self::assertSelectorExists('[data-preparation-vide]');
        self::assertSelectorNotExists('[data-element]');
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testFonctionCoupeeLeBoutonEstGriseEtExpliqueEtLActionNeFaitRien(): void
    {
        $this->avecSources();
        $_SERVER['IA_ACTIVE'] = '0';

        $this->ouvrir('dominique-dp');

        self::assertSelectorExists('button[data-preparer-point][aria-disabled="true"]');
        self::assertSelectorTextContains('[data-preparation-desactivee]', 'n’est pas activée');
        $this->appeler('preparer');
        self::assertSelectorNotExists('[data-element]');
        self::assertSame(0, $this->compter('appel_ia'));
    }

    public function testPlafondAtteintLeBoutonEstGriseEtDitLesVingtPreparations(): void
    {
        $this->avecSources();
        for ($i = 0; $i < 20; ++$i) {
            $this->connexion->insert('appel_ia', ['id' => Uuid::v7()->toRfc4122(), 'profil' => 'dominique-dp', 'appele_le' => (HorlogeFigee::instant())->format('c'), 'taille_entree' => 10, 'duree_ms' => 1, 'resultat' => 'ok']);
        }

        $this->ouvrir('dominique-dp');

        self::assertSelectorExists('button[data-preparer-point][aria-disabled="true"]');
        self::assertSelectorTextContains('[data-preparation-plafond]', 'Plafond quotidien atteint');
        self::assertSelectorTextContains('[data-preparation-plafond]', '20');
        $this->appeler('preparer');
        self::assertSelectorNotExists('[data-element]');
        self::assertSame(20, $this->compter('appel_ia'));
    }

    public function testUnFournisseurIndisponibleAfficheUneErreurSansRienProposer(): void
    {
        $this->avecSources();
        $this->client->disableReboot();
        $panne = new IaEnMemoire();
        $panne->enPanne = true;
        self::getContainer()->set(AssistantPreparation::class, $panne);
        $this->ouvrir('dominique-dp');

        $this->appeler('preparer');

        self::assertSelectorTextContains('[data-preparation-erreur]', 'momentanément indisponible');
        self::assertSelectorNotExists('[data-element]');
    }

    public function testLesElementsEcartesSontComptesSansLeurContenu(): void
    {
        $this->avecSources();
        $this->client->disableReboot();
        $memoire = new IaEnMemoire();
        $memoire->reponsePreparation = '[{"type":"point","texte":"Sans source réelle","source":"N99"},{"type":"point","texte":"Avec source","source":"N1"}]';
        self::getContainer()->set(AssistantPreparation::class, $memoire);
        $this->ouvrir('dominique-dp');

        $this->appeler('preparer');

        $page = $this->client->getCrawler();
        self::assertCount(1, $page->filter('[data-element]'));
        self::assertStringContainsString('1 élément écarté', $page->filter('[data-ecartes]')->text());
        self::assertStringNotContainsString('Sans source réelle', (string) $page->filter('body')->html());
    }

    // Décision du PO du 02/01/2027 : la sélection validée est publiée dans le fil de notes, sans doublon ni élément écarté.
    public function testLaValidationPublieUneNoteAvecLesElementsRetenusEtLeurSource(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');
        $avant = $this->compter('note');

        $this->appeler('valider', ['retenus.0' => '1', 'retenus.1' => '0', 'retenus.2' => '0', 'retenus.3' => '0', 'retenus.4' => '0', 'textes.0' => 'Texte corrigé par le directeur']);

        self::assertSame($avant + 1, $this->compter('note'));
        $ligne = $this->connexion->fetchAssociative("SELECT id, type, contenu, auteur FROM note WHERE contenu LIKE 'Ordre du jour du point CP / DP%'");
        self::assertIsArray($ligne);
        self::assertSame(['note', 'dominique-dp'], [$ligne['type'], $ligne['auteur']]);
        self::assertIsString($ligne['contenu']);
        self::assertStringStartsWith("Ordre du jour du point CP / DP\n- ", $ligne['contenu']);
        self::assertStringContainsString('Texte corrigé par le directeur', $ligne['contenu']);
        self::assertStringContainsString('(source : ', $ligne['contenu']);
        self::assertSame(1, substr_count($ligne['contenu'], "\n"));
        $id = $ligne['id'];
        self::assertIsString($id);
        $page = $this->client->getCrawler();
        self::assertStringContainsString('Ordre du jour enregistré dans le fil de notes', $page->filter('[data-ordre-enregistre]')->text());
        self::assertSame('/projets/' . $this->projet . '/notes#note-' . $id, $page->filter('[data-ordre-enregistre] a')->attr('href'));
    }

    public function testLesElementsEcartesNeSontJamaisEnregistres(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');
        $ecrans = $this->client->getCrawler()->filter('[data-element-texte]')->each(static fn($n): string => trim($n->text()));

        $this->appeler('valider', ['retenus.0' => '1', 'retenus.1' => '0', 'retenus.2' => '0', 'retenus.3' => '0', 'retenus.4' => '0']);

        $contenu = $this->connexion->fetchOne("SELECT contenu FROM note WHERE contenu LIKE 'Ordre du jour du point CP / DP%'");
        self::assertIsString($contenu);
        self::assertStringContainsString($ecrans[0], $contenu);
        foreach (array_slice($ecrans, 1) as $ecarte) {
            self::assertStringNotContainsString($ecarte, $contenu);
        }
    }

    public function testUneSecondeValidationNeCreePasDeDoublon(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');
        $this->appeler('valider');
        $apres = $this->compter('note');

        $this->appeler('valider');

        self::assertSame($apres, $this->compter('note'));
        self::assertSelectorExists('[data-ordre-enregistre] a');
    }

    public function testSelectionVideRienNEstEcrit(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');
        $avant = $this->compter('note');

        $this->appeler('valider', ['retenus.0' => '0', 'retenus.1' => '0', 'retenus.2' => '0', 'retenus.3' => '0', 'retenus.4' => '0']);

        self::assertSame($avant, $this->compter('note'));
    }

    public function testUnOrdreDuJourTropLongEstRefuseSansRienEcrireNiTronquer(): void
    {
        $this->avecSources();
        $this->client->disableReboot();
        $memoire = new IaEnMemoire();
        $element = static fn(int $i): array => ['type' => 'point', 'texte' => str_repeat('x', 300) . $i, 'source' => 'N1'];
        $memoire->reponsePreparation = json_encode(array_map($element, range(1, 10)), \JSON_THROW_ON_ERROR);
        self::getContainer()->set(AssistantPreparation::class, $memoire);
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');
        $avant = $this->compter('note');

        $this->appeler('valider');

        self::assertSame($avant, $this->compter('note'));
        self::assertSelectorTextContains('[data-ordre-trop-long]', 'accepte 2 000 au plus');
        self::assertSelectorNotExists('[data-selection-validee]');
    }

    public function testLaNotePublieeEstVisibleDansLeFilDuProjet(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');
        $this->appeler('valider');

        $this->client->request('GET', '/projets/' . $this->projet . '/notes');

        $textes = $this->client->getCrawler()->filter('[data-note-contenu]')->each(static fn($n): string => $n->text());
        self::assertContains(true, array_map(static fn(string $t): bool => str_contains($t, 'Ordre du jour du point CP / DP'), $textes));
    }

    public function testLeResultatDeLEcranEstCeluiDeLApi(): void
    {
        $this->avecSources();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');
        $textes = $this->client->getCrawler()->filter('[data-element] [data-element-texte]')->each(static fn($n): string => trim($n->text()));

        $this->client->jsonRequest('POST', '/api/v1/projets/' . $this->projet . '/preparation-point', [], ['HTTP_ACCEPT' => 'application/json']);
        $corps = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertIsArray($corps);
        /** @var list<array{texte: string}> $elements */
        $elements = $corps['elements'];
        self::assertSame(array_map(static fn(array $e): string => $e['texte'], $elements), $textes);
    }

    // Décision du PO du 02/01/2027 : les codes envoyés à l'IA ne s'affichent jamais, ni à l'écran, ni dans l'API, ni dans la note publiée.
    public function testLesVraisNomsSontRestituesSurLEcranDansLApiEtDansLaNotePubliee(): void
    {
        $this->avecUnCollaborateurCite();
        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');

        $texte = $this->client->getCrawler()->filter('[data-element] [data-element-texte]')->text();
        self::assertStringContainsString('Alice Martin', $texte);
        self::assertStringNotContainsString('CODEAM7', $texte);

        $this->client->jsonRequest('POST', '/api/v1/projets/' . $this->projet . '/preparation-point', [], ['HTTP_ACCEPT' => 'application/json']);
        $contenu = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Alice Martin', $contenu);
        self::assertStringNotContainsString('CODEAM7', $contenu);

        $this->ouvrir('dominique-dp');
        $this->appeler('preparer');
        $this->appeler('valider', ['retenus.0' => '1']);
        $note = $this->connexion->fetchOne("SELECT contenu FROM note WHERE contenu LIKE 'Ordre du jour du point CP / DP%'");
        self::assertIsString($note);
        self::assertStringContainsString('Alice Martin', $note);
        self::assertStringNotContainsString('CODEAM7', $note);
    }

    private function avecUnCollaborateurCite(): void
    {
        $source = Uuid::v7()->toRfc4122();
        $this->connexion->insert('source', ['id' => $source, 'code' => 'csv_everwin', 'libelle' => 'Export CSV Everwin']);
        $this->connexion->insert('collaborateur', ['id' => Uuid::v7()->toRfc4122(), 'source_id' => $source, 'cle_source' => 'C1', 'code' => 'CODEAM7', 'nom_affiche' => 'Alice Martin', 'facturable' => 1, 'capacite_hebdo_jours' => '5']);
        $this->connexion->insert('note', ['id' => Uuid::v7()->toRfc4122(), 'projet_id' => $this->projet, 'type' => 'note', 'contenu' => 'Alice Martin relance le client', 'auteur' => 'camille-cp', 'cree_le' => '2026-12-10T09:00:00+01:00']);
    }

    private function avecSources(): void
    {
        foreach (['decision' => 'Choisir le fournisseur', 'action' => 'Relancer le client', 'note' => 'Point de cadrage'] as $type => $contenu) {
            $id = Uuid::v7()->toRfc4122();
            $this->connexion->insert('note', ['id' => $id, 'projet_id' => $this->projet, 'type' => $type, 'contenu' => $contenu, 'auteur' => 'camille-cp', 'cree_le' => '2026-12-10T09:00:00+01:00']);
            $this->notes[] = $id;
        }
        $this->risques[] = $this->base->ajouterRisque($this->projet, 'Retard de livraison', '2027-02-01');
        $this->risques[] = $this->base->ajouterRisque($this->projet, 'Départ d\'un expert', '2027-02-15', 'ouvert', 'elevee');
    }

    private function ouvrir(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $this->projet . '/preparation-point');
    }

    /** @param array<string, string> $modifies */
    private function appeler(string $action, array $modifies = []): void
    {
        ComposantLive::appeler($this->client, $this->client->getCrawler(), $action, $modifies, 'PreparationPoint');
        self::assertResponseIsSuccessful();
    }

    private function compter(string $table): int
    {
        $n = $this->connexion->fetchOne('SELECT COUNT(*) FROM ' . $table);
        self::assertTrue(\is_int($n) || \is_string($n));

        return (int) $n;
    }
}
