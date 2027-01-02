<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Ia\AssistantPreparation;
use App\Projet\Domain\Ia\AssistantRedaction;
use App\Projet\Infrastructure\Ia\AssistantRedactionAnthropic;
use App\Projet\Infrastructure\Ia\AssistantRedactionSimule;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

// US-070 CA-7 : même avec une clé dans l'environnement, la suite de tests ne construit jamais l'adaptateur réel (donc jamais de client HTTP réel).
final class AucunAppelReelIaTest extends KernelTestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['ANTHROPIC_API_KEY'], $_ENV['ANTHROPIC_API_KEY']);
        putenv('ANTHROPIC_API_KEY');
        parent::tearDown();
    }

    public function testAvecUneCleDansLEnvironnementLesDeuxPortsRestentSimules(): void
    {
        putenv('ANTHROPIC_API_KEY=cle-factice-qui-ne-doit-jamais-servir');
        $_SERVER['ANTHROPIC_API_KEY'] = $_ENV['ANTHROPIC_API_KEY'] = 'cle-factice-qui-ne-doit-jamais-servir';

        self::bootKernel();
        $conteneur = self::getContainer();

        self::assertInstanceOf(AssistantRedactionSimule::class, $conteneur->get(AssistantPreparation::class));
        self::assertInstanceOf(AssistantRedactionSimule::class, $conteneur->get(AssistantRedaction::class));
        self::assertNotInstanceOf(AssistantRedactionAnthropic::class, $conteneur->get(AssistantPreparation::class));
    }
}
