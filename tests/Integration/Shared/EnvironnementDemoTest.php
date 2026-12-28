<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Routing\RouterInterface;

// L'environnement demo (Railway, données fictives) n'est exercé par aucun autre test : sans ce garde-fou, un noyau
// qui refuse APP_ENV=demo n'apparaît qu'au déploiement.
final class EnvironnementDemoTest extends KernelTestCase
{
    protected function setUp(): void
    {
        // Les environnements autorisés ne sont vérifiés qu'à la compilation du conteneur : on part d'un cache vide.
        new Filesystem()->remove(\dirname(__DIR__, 3) . '/var/cache/demo');
    }

    // Processus séparé : le noyau demo active Foundry, dont l'état statique pèserait sur les tests suivants.
    #[RunInSeparateProcess]
    public function testLeNoyauDemarreEnDemoAvecLaConnexionDeDemonstration(): void
    {
        $noyau = self::bootKernel(['environment' => 'demo', 'debug' => false]);

        // Hors de l'environnement test, le conteneur de test n'existe pas : le routeur est lu sur le conteneur réel.
        /** @var RouterInterface $routeur */
        $routeur = $noyau->getContainer()->get('router');

        self::assertSame('demo', $noyau->getEnvironment());
        self::assertNotNull($routeur->getRouteCollection()->get('connexion'));
    }
}
