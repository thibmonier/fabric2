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

// US-013 : l'en-tête de la fiche projet annonce le prochain jalon (libellé et date), comme la maquette.
final class FicheEnteteJalonEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testLEnTeteAnnonceLeProchainJalonAVenir(): void
    {
        $projet = $this->base->creerProjet('camille-cp', '94500', '135');
        $this->base->creerJalon($projet, self::jour('-30 days'), 'Cadrage');
        $dans20Jours = self::jour('+20 days');
        $this->base->creerJalon($projet, $dans20Jours, 'Recette usager');
        $this->base->creerJalon($projet, self::jour('+60 days'), 'Mise en production');

        $sousTitre = $this->sousTitre($projet);

        $attendu = 'prochain jalon : Recette usager ' . (new \DateTimeImmutable($dans20Jours))->format('d/m');
        self::assertStringContainsString($attendu, $sousTitre);
    }

    public function testSansJalonAVenirLEnTeteLeDit(): void
    {
        $projet = $this->base->creerProjet('camille-cp', '94500', '135');

        self::assertStringContainsString('prochain jalon : non renseigné', $this->sousTitre($projet));
    }

    private function sousTitre(string $projet): string
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $page = $this->client->request('GET', '/projets/' . $projet);
        self::assertResponseIsSuccessful();

        return trim(preg_replace('/\s+/u', ' ', $page->filter('.titre-page__sous-titre')->text()) ?? '');
    }

    private static function jour(string $decalage): string
    {
        return (HorlogeFigee::relatif('today ' . $decalage))->format('Y-m-d');
    }
}
