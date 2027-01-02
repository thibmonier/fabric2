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

// US-014 : GET et POST /api/v1/projets/{id}/notes (CA-1 à CA-5) sur PostgreSQL réel.
final class NotesApiTest extends WebTestCase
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
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testUneDecisionEstDateeAttribueeEtClassee(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->poster($projet, ['type' => 'decision', 'contenu' => 'Recette maintenue au 05/02']);

        self::assertResponseStatusCodeSame(201);
        $note = $this->corps();
        self::assertSame('decision', $note['type']);
        self::assertSame('Recette maintenue au 05/02', $note['contenu']);
        self::assertSame('camille-cp', $note['auteur']);
        self::assertSame($projet, $note['projetId']);
        self::assertEqualsWithDelta(HorlogeFigee::instant()->getTimestamp(), (new \DateTimeImmutable(self::texte($note['creeLe'])))->getTimestamp(), 30);
        self::assertSame(1, $this->nombreDeNotes());
    }

    public function testUneActionPorteSonResponsableEtSonEcheance(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->poster($projet, ['type' => 'action', 'contenu' => 'Livrer le plan', 'responsable' => 'camille-cp', 'echeance' => '2027-01-14']);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('camille-cp', $this->corps()['responsable']);
        self::assertSame('2027-01-14', $this->corps()['echeance']);
    }

    public function testLeDirecteurPeutNoterSurTousLesProjets(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->ouvrirSession('dominique-dp');

        $this->poster($projet, ['type' => 'decision', 'contenu' => 'Maintenu']);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('dominique-dp', $this->corps()['auteur']);
    }

    public function testLaRechercheEtLeFiltreParTypeListentSeulementLesNotesCorrespondantes(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');
        $this->poster($projet, ['type' => 'note', 'contenu' => 'Recette usager décalée']);
        $this->poster($projet, ['type' => 'action', 'contenu' => 'Préparer la recette']);
        $this->poster($projet, ['type' => 'decision', 'contenu' => 'Reprise des données']);

        self::assertSame(['Préparer la recette', 'Recette usager décalée'], $this->contenus($projet, '?q=recette'));
        self::assertSame(['Préparer la recette'], $this->contenus($projet, '?type=action'));
        self::assertSame(['Préparer la recette'], $this->contenus($projet, '?q=recette&type=action'));
        self::assertCount(3, $this->contenus($projet, ''));
    }

    public function testUnTypeDeFiltreInconnuRepond422(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/notes?type=rumeur', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testUneNoteVideEstRefuseeEn422SurLeChampSansRienEnregistrer(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->poster($projet, ['type' => 'note', 'contenu' => '   ']);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString('contenu', self::texte($this->corps()['detail']));
        self::assertSame(0, $this->nombreDeNotes());
    }

    public function testUnCorpsSansTypeNiContenuRepond422AvecUnMessageParChamp(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->poster($projet, []);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('type', self::texte($this->corps()['detail']));
        self::assertStringContainsString('contenu', self::texte($this->corps()['detail']));
    }

    public function testLeChefDeProjetEstRefuseSurLeProjetDUnAutre(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->ouvrirSession('camille-cp');

        $this->poster($projet, ['type' => 'note', 'contenu' => 'Intrusion']);
        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertSame(0, $this->nombreDeNotes());

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/notes', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testLAdministrateurLitLesNotesSansEcrire(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('admin');

        $this->poster($projet, ['type' => 'note', 'contenu' => 'Admin']);

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->base->nombreNotes());
    }

    public function testUnProjetInconnuRepond404EtSansSessionLApiRepond401(): void
    {
        $this->poster('018f0000-0000-7000-8000-000000000000', ['type' => 'note', 'contenu' => 'x']);
        self::assertResponseStatusCodeSame(401);

        $this->ouvrirSession('camille-cp');
        $this->poster('018f0000-0000-7000-8000-000000000000', ['type' => 'note', 'contenu' => 'x']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testLeContenuDUneNoteRefuseeNEstJamaisJournalise(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');
        $marque = 'MARQUE-CONFIDENTIELLE-' . bin2hex(random_bytes(6));

        $this->poster($projet, ['type' => 'note', 'contenu' => $marque . str_repeat('x', 2100)]);
        $this->poster($projet, ['type' => 'note', 'contenu' => $marque]);

        self::assertResponseStatusCodeSame(201);
        $journal = (string) @file_get_contents(self::getContainer()->getParameter('kernel.logs_dir') . '/test.log');
        self::assertStringNotContainsString($marque, $journal);
    }

    /** @param array<string, mixed> $corps */
    private function poster(string $projet, array $corps): void
    {
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/notes', $corps, ['HTTP_ACCEPT' => 'application/json']);
    }

    /** @return list<string> */
    private function contenus(string $projet, string $requete): array
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/notes' . $requete, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $notes = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($notes);

        return array_values(array_map(static fn(mixed $n): string => \is_array($n) && \is_string($n['contenu']) ? $n['contenu'] : '', $notes));
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Texte attendu.');
    }

    private function nombreDeNotes(): int
    {
        return $this->base->nombreNotes();
    }

    /** @return array<string, mixed> */
    private function corps(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
