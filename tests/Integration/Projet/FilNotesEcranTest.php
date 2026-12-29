<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-014 : composant FilNotes de la fiche projet (saisie, recherche, filtre par type) et mêmes droits que l'API.
final class FilNotesEcranTest extends WebTestCase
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

    public function testLaFicheSansNoteLeDitEtProposeLeFormulaire(): void
    {
        $projet = $this->base->creerProjet();

        $this->ouvrir('camille-cp', $projet);

        self::assertSelectorTextContains('[data-fil-notes-vide]', 'Aucune note');
        self::assertSelectorExists('form[data-fil-notes-formulaire] textarea');
        self::assertSelectorExists('[data-live-name-value=FilNotes]');
    }

    public function testLeChefDeProjetPublieUneDecisionDateeAttribueeEtClassee(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrir('camille-cp', $projet);

        $this->appeler('publier', ['nouveauType' => 'decision', 'contenu' => 'Recette maintenue au 05/02']);

        self::assertResponseIsSuccessful();
        $ligne = $this->connexion->fetchAssociative('SELECT type, contenu, auteur, cree_le FROM note');
        self::assertIsArray($ligne);
        self::assertSame(['decision', 'Recette maintenue au 05/02', 'camille-cp'], [$ligne['type'], $ligne['contenu'], $ligne['auteur']]);
        $fil = $this->client->getCrawler();
        self::assertSelectorTextContains('[data-note]', 'Recette maintenue au 05/02');
        self::assertStringContainsString('Décision', $fil->filter('[data-note]')->first()->text());
        self::assertStringContainsString('Camille', $fil->filter('[data-note]')->first()->text());
        self::assertSame('status', $fil->filter('[data-fil-notes-confirmation]')->attr('role'));
        self::assertSame('', $fil->filter('textarea')->text(), 'Le formulaire est vidé après la publication.');
    }

    public function testUneActionAfficheSonResponsableSonEcheanceEtSonRetard(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrir('camille-cp', $projet);

        $this->appeler('publier', ['nouveauType' => 'action', 'contenu' => 'Livrer le plan', 'responsable' => 'camille-cp', 'echeance' => '14/01/2020']);

        $note = $this->client->getCrawler()->filter('[data-note]')->first()->text();
        self::assertStringContainsString('Responsable : Camille', $note);
        self::assertStringContainsString('échéance 14/01', $note);
        self::assertStringContainsString('Échue depuis', $note);
    }

    public function testUneNoteVideAfficheUnMessageSurLeChampSansRienEnregistrer(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrir('camille-cp', $projet);

        $this->appeler('publier', ['nouveauType' => 'note', 'contenu' => '  ']);

        self::assertResponseIsSuccessful();
        $champ = $this->client->getCrawler()->filter('textarea');
        self::assertSame('true', $champ->attr('aria-invalid'));
        $message = $this->client->getCrawler()->filter('#' . $champ->attr('aria-describedby'));
        self::assertSame('alert', $message->attr('role'));
        self::assertStringContainsString('obligatoire', $message->text());
        self::assertSame(0, (int) $this->connexion->fetchOne('SELECT count(*) FROM note'));
    }

    public function testUneEcheanceIllisibleAfficheUnMessageSurLeChamp(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrir('camille-cp', $projet);

        $this->appeler('publier', ['nouveauType' => 'action', 'contenu' => 'Livrer', 'echeance' => 'bientôt']);

        self::assertSame('true', $this->client->getCrawler()->filter('input[data-champ-echeance]')->attr('aria-invalid'));
        self::assertSame(0, (int) $this->connexion->fetchOne('SELECT count(*) FROM note'));
    }

    public function testLaRechercheNeListeQueLesNotesContenantLeMot(): void
    {
        $projet = $this->base->creerProjet();
        for ($i = 1; $i <= 18; ++$i) {
            $this->noter($projet, 'note', 'Constat numéro ' . $i);
        }
        $this->noter($projet, 'note', 'La recette usager est décalée');
        $this->noter($projet, 'decision', 'Pas de recette avant mars');
        $this->ouvrir('camille-cp', $projet);
        self::assertCount(20, $this->client->getCrawler()->filter('[data-note]'));

        $this->appeler('', ['q' => 'recette']);

        $notes = $this->client->getCrawler()->filter('[data-note]')->each(static fn(Crawler $n): string => $n->filter('[data-note-contenu]')->text());
        self::assertSame(['Pas de recette avant mars', 'La recette usager est décalée'], $notes);
    }

    public function testLeFiltreParTypeNeListeQueCeTypeEtLesCompteursRestentCeuxDuProjet(): void
    {
        $projet = $this->base->creerProjet();
        $this->noter($projet, 'note', 'Constat');
        $this->noter($projet, 'decision', 'Choix');
        $this->noter($projet, 'action', 'Livrer');
        $this->noter($projet, 'action', 'Relire');
        $this->ouvrir('camille-cp', $projet);

        $this->appeler('', ['filtre' => 'action']);

        $page = $this->client->getCrawler();
        self::assertSame(['Relire', 'Livrer'], $page->filter('[data-note]')->each(static fn(Crawler $n): string => $n->filter('[data-note-contenu]')->text()));
        self::assertSame(['Tout 4', 'Notes 1', 'Décisions 1', 'Actions 2'], $page->filter('[data-filtre-type] label')->each(static fn(Crawler $n): string => trim((string) preg_replace('/\s+/u', ' ', $n->text()))));
        self::assertSame('action', $page->filter('[data-filtre-type] input:checked')->attr('value'));
    }

    public function testUneRechercheSansResultatLeDit(): void
    {
        $projet = $this->base->creerProjet();
        $this->noter($projet, 'note', 'Constat');
        $this->ouvrir('camille-cp', $projet);

        $this->appeler('', ['q' => 'introuvable']);

        self::assertSelectorTextContains('[data-fil-notes-vide]', 'Aucune note ne correspond');
    }

    public function testLeDirecteurPublieSurLeProjetDUnChefDeProjet(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->ouvrir('dominique-dp', $projet);

        $this->appeler('publier', ['nouveauType' => 'decision', 'contenu' => 'Maintenu']);

        self::assertSame('dominique-dp', $this->connexion->fetchOne('SELECT auteur FROM note'));
    }

    public function testLeComposantDUnProjetAutreQueLeSienEstRefuseAuChefDeProjet(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->ouvrir('dominique-dp', $projet);
        $pageDuDirecteur = $this->client->getCrawler();

        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        ComposantLive::appeler($this->client, $pageDuDirecteur, 'publier', ['nouveauType' => 'note', 'contenu' => 'Intrusion'], 'FilNotes');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, (int) $this->connexion->fetchOne('SELECT count(*) FROM note'));
    }

    public function testLaFicheDUnAutreChefDeProjetRepond403(): void
    {
        $projet = $this->base->creerProjet('alex-cp');

        $this->ouvrir('camille-cp', $projet, 403);
    }

    /** @param array<string, string> $modifies */
    private function appeler(string $action, array $modifies): void
    {
        ComposantLive::appeler($this->client, $this->client->getCrawler(), $action, $modifies, 'FilNotes');
    }

    private function noter(string $projet, string $type, string $contenu): void
    {
        $this->connexion->insert('note', ['id' => \Symfony\Component\Uid\Uuid::v7()->toRfc4122(), 'projet_id' => $projet, 'type' => $type, 'contenu' => $contenu, 'auteur' => 'camille-cp', 'cree_le' => (new \DateTimeImmutable())->format('c')]);
        usleep(2000);
    }

    private function ouvrir(string $profil, string $projet, int $statut = 200): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $projet);
        self::assertResponseStatusCodeSame($statut);
    }
}
