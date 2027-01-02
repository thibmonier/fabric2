<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// Sprint 8, audit UX : le format des dates reste lisible une fois le champ rempli (le « jj/mm/aaaa » d'un placeholder disparaît à la saisie).
final class TempsEcranFormatTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    public function testLesChampsDuEtAuDisentLeFormatDesDatesEnToutesLettres(): void
    {
        $client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $projet = (new BaseProjets(self::getContainer()->get(Connection::class)))->creerProjet('camille-cp');
        $client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);

        $client->request('GET', '/projets/' . $projet . '/temps');

        self::assertSelectorTextContains('#aide-temps-periode', 'Format jj/mm/aaaa');
    }
}
