<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Infrastructure\Ia;

use App\Projet\Domain\Ia\ConsignePreparationPoint;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Infrastructure\Ia\AssistantRedactionAnthropic;
use App\Tests\Support\Projet\ConsignePreparationFactice;
use App\Tests\Support\Projet\TransportFactice;
use PHPUnit\Framework\TestCase;

// US-070 CA-4 : l'adaptateur réel envoie l'instruction de préparation et les sources pseudonymisées ; ici un client PSR-18 factice, jamais le réseau.
final class AssistantPreparationAnthropicTest extends TestCase
{
    private const string CLE = 'cle-factice-pour-test';

    public function testLaDemandeEnvoieLInstructionDePreparationEtLesSourcesSeules(): void
    {
        $transport = new TransportFactice(200, self::reponse('[]'));
        $consigne = ConsignePreparationFactice::creer();

        $texte = (new AssistantRedactionAnthropic(self::CLE, 'claude-opus-5-6', $transport))->preparer($consigne);

        self::assertSame('[]', $texte);
        self::assertNotNull($transport->requete);
        $corps = json_decode((string) $transport->requete->getBody(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($corps);
        self::assertSame(ConsignePreparationPoint::INSTRUCTION, $corps['system']);
        self::assertSame([['role' => 'user', 'content' => $consigne->donnees]], $corps['messages']);
    }

    public function testCeNEstPasUneSimulation(): void
    {
        self::assertFalse((new AssistantRedactionAnthropic(self::CLE, 'claude-opus-5-6', new TransportFactice(200, self::reponse('[]'))))->simulation());
    }

    public function testUneErreurDuFournisseurDevientIndisponibleSansCleNiContenu(): void
    {
        $transport = new TransportFactice(401, '{"type":"error","error":{"type":"authentication_error","message":"invalid x-api-key"}}');

        try {
            (new AssistantRedactionAnthropic(self::CLE, 'claude-opus-5-6', $transport))->preparer(ConsignePreparationFactice::creer());
            self::fail('Le fournisseur indisponible devait remonter.');
        } catch (FournisseurIndisponible $erreur) {
            self::assertStringNotContainsString(self::CLE, $erreur->getMessage());
            self::assertStringNotContainsString('Choisir', $erreur->getMessage());
        }
        self::assertSame(1, $transport->appels);
    }

    private static function reponse(string $texte): string
    {
        return json_encode(['id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-6', 'content' => [['type' => 'text', 'text' => $texte]], 'stop_reason' => 'end_turn', 'stop_sequence' => null, 'usage' => ['input_tokens' => 10, 'output_tokens' => 5]], \JSON_THROW_ON_ERROR);
    }
}
