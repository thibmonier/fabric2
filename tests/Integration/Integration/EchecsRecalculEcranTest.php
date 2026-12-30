<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Application\EvaluerRegles\RecalculerProjetMessage;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\ErrorDetailsStamp;
use Symfony\Component\Messenger\Transport\TransportInterface;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-016 CA-5 : un recalcul placé en file d'échec est visible sur l'écran Imports (projet, motif court, sans donnée personnelle).
final class EchecsRecalculEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
    }

    public function testSansEchecLeBlocDitQueTousLesRecalculsOntAbouti(): void
    {
        $this->ouvrir();

        self::assertSelectorTextContains('[data-echecs]', 'Aucun recalcul en échec');
    }

    public function testUnRecalculEnEchecAfficheLeProjetEtUnMotifCourt(): void
    {
        $projet = (new BaseProjets(self::getContainer()->get(Connection::class)))->creerProjet();
        $file = self::getContainer()->get('test.messenger.transport.failed');
        self::assertInstanceOf(TransportInterface::class, $file);
        $file->send(new Envelope(new RecalculerProjetMessage($projet), [new ErrorDetailsStamp(\RuntimeException::class, 0, 'Mot de passe du compte jean.dupont')]));

        $this->ouvrir();

        $texte = $this->client->getCrawler()->filter('[data-echecs]')->text();
        self::assertStringContainsString('Projet 1', $texte);
        self::assertStringContainsString('Erreur technique (RuntimeException)', $texte);
        self::assertStringNotContainsString('jean.dupont', $texte);
        self::assertCount(1, $this->client->getCrawler()->filter('[data-echec]'));
    }

    private function ouvrir(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/imports');
        self::assertResponseIsSuccessful();
    }
}
