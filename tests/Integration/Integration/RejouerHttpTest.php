<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\Import;
use App\Integration\Domain\Source;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// Bouton « Rejouer » du suivi : même handler que le rejeu par l'API (US-005, TASK-041).
final class RejouerHttpTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
    }

    public function testLeSuiviPropositeUnBoutonRejouerAccessibleAuClavierQuandLeFichierEstConserve(): void
    {
        $this->ouvrirSession('admin');
        $id = $this->unImportTermine('/var/imports/test/a.csv');

        $this->client->request('GET', '/imports/' . $id);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form[action="/imports/' . $id . '/rejouer"][method=post] button[type=submit]');
        self::assertSelectorTextContains('form[action$="/rejouer"] button', 'Rejouer');
        self::assertSelectorExists('form[action$="/rejouer"] input[name=_csrf_token]');
    }

    public function testSansFichierConserveLeBoutonNEstPasProposeEtLeStatutResteEnToutesLettres(): void
    {
        $this->ouvrirSession('admin');
        $id = $this->unImportTermine(null);

        $this->client->request('GET', '/imports/' . $id);

        self::assertSelectorNotExists('form[action$="/rejouer"]');
        self::assertSelectorTextSame('[data-statut]', 'Appliqué');
    }

    public function testRejouerRemetLImportEnFileEtRevientAuSuivi(): void
    {
        $this->ouvrirSession('admin');
        $id = $this->unImportTermine('/var/imports/test/a.csv');
        $this->client->request('GET', '/imports/' . $id);
        $formulaire = $this->client->getCrawler()->selectButton('Rejouer')->form();

        $this->client->submit($formulaire);

        self::assertResponseRedirects('/imports/' . $id, 303);
        self::assertSame(StatutImport::Recu->value, $this->connexion()->fetchOne('SELECT statut FROM import'));
        $transport = self::getContainer()->get('test.messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        self::assertCount(1, $transport->getSent());
    }

    public function testUnChefDeProjetEstRefuseEn403(): void
    {
        $this->ouvrirSession('camille-cp');
        $id = $this->unImportTermine('/var/imports/test/a.csv');

        $this->client->request('POST', '/imports/' . $id . '/rejouer');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(StatutImport::Applique->value, $this->connexion()->fetchOne('SELECT statut FROM import'));
    }

    public function testUnJetonCsrfInvalideEstRefuse(): void
    {
        $this->ouvrirSession('admin');
        $id = $this->unImportTermine('/var/imports/test/a.csv');

        $this->client->request('POST', '/imports/' . $id . '/rejouer', ['_csrf_token' => 'faux']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role=alert]', 'expiré');
        self::assertSame(StatutImport::Applique->value, $this->connexion()->fetchOne('SELECT statut FROM import'));
    }

    public function testRejouerUnImportSansFichierConserveEstRefuseEn409(): void
    {
        $this->ouvrirSession('admin');
        $id = $this->unImportTermine(null);

        $this->client->request('POST', '/imports/' . $id . '/rejouer', ['_csrf_token' => $this->jetonDeLaPage()]);

        self::assertResponseStatusCodeSame(409);
        self::assertSelectorTextContains('[role=alert]', 'plus conservé');
    }

    public function testRejouerUnImportInconnuRepond404(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('POST', '/imports/' . Uuid::v7()->toRfc4122() . '/rejouer');

        self::assertResponseStatusCodeSame(404);
    }

    private function jetonDeLaPage(): string
    {
        // Le jeton est celui de la session : on le lit sur la page d'un autre import qui propose le bouton.
        $autre = $this->unImportTermine('/var/imports/test/autre.csv', 'csv_float');
        $this->client->request('GET', '/imports/' . $autre);

        return (string) $this->client->getCrawler()->filter('form[action$="/rejouer"] input[name=_csrf_token]')->attr('value');
    }

    private function unImportTermine(?string $emplacement, string $codeSource = 'csv_everwin'): string
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $source = $entityManager->getRepository(Source::class)->findOneBy(['code' => $codeSource]) ?? new Source(Uuid::v7()->toRfc4122(), $codeSource, $codeSource);
        $entityManager->persist($source);
        $import = Import::recevoir(Uuid::v7()->toRfc4122(), $source, TypeObjet::Temps, new \DateTimeImmutable());
        $import->appliquer(3, new \DateTimeImmutable());
        if (null !== $emplacement) {
            $import->conserverFichier($emplacement);
        }
        $entityManager->persist($import);
        $entityManager->flush();

        return $import->id;
    }

    private function ouvrirSession(string $code): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $code]);
        self::assertResponseStatusCodeSame(201);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
