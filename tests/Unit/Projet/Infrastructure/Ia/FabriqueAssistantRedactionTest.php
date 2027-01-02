<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Infrastructure\Ia;

use App\Projet\Domain\Ia\AssistantPreparation;
use App\Projet\Infrastructure\Ia\AssistantRedactionAnthropic;
use App\Projet\Infrastructure\Ia\AssistantRedactionSimule;
use App\Projet\Infrastructure\Ia\EnvironnementIa;
use App\Projet\Infrastructure\Ia\FabriqueAssistantRedaction;
use PHPUnit\Framework\TestCase;

// US-025 (IAG-08) : un seul adaptateur actif ; réel seulement avec une clé, simulé sinon ; IA_ACTIVE lu à chaque appel.
final class FabriqueAssistantRedactionTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['IA_ACTIVE_TEST']);
    }

    public function testSansCleLAdaptateurEstSimule(): void
    {
        self::assertInstanceOf(AssistantRedactionSimule::class, FabriqueAssistantRedaction::creer('', 'claude-opus-5-6'));
        self::assertInstanceOf(AssistantRedactionSimule::class, FabriqueAssistantRedaction::creer('   ', 'claude-opus-5-6'));
    }

    public function testAvecUneCleLAdaptateurEstReelSansAucunAppel(): void
    {
        self::assertInstanceOf(AssistantRedactionAnthropic::class, FabriqueAssistantRedaction::creer('cle-factice', 'claude-opus-5-6'));
    }

    // US-070 CA-3, CA-4 : le même adaptateur prépare le point ; réel seulement avec une clé, simulé sinon.
    public function testLaPreparationDuPointSuitLeMemeChoixDAdaptateur(): void
    {
        self::assertInstanceOf(AssistantPreparation::class, FabriqueAssistantRedaction::creer('', 'claude-opus-5-6'));
        self::assertTrue(FabriqueAssistantRedaction::creer('', 'claude-opus-5-6')->simulation());
        self::assertFalse(FabriqueAssistantRedaction::creer('cle-factice', 'claude-opus-5-6')->simulation());
    }

    public function testLaFonctionNEstActiveQueSiLaVariableVautUn(): void
    {
        $env = new EnvironnementIa('IA_ACTIVE_TEST');

        self::assertFalse($env->active());
        $_SERVER['IA_ACTIVE_TEST'] = '0';
        self::assertFalse($env->active());
        $_SERVER['IA_ACTIVE_TEST'] = '1';
        self::assertTrue($env->active());
    }
}
