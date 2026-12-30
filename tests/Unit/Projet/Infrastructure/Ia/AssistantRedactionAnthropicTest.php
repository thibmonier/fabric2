<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Infrastructure\Ia;

use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\Ia\ConsigneSynthese;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\Pseudonymiseur;
use App\Projet\Domain\Statut;
use App\Projet\Infrastructure\Ia\AssistantRedactionAnthropic;
use App\Tests\Support\Projet\TransportFactice;
use PHPUnit\Framework\TestCase;

// US-025 : l'adaptateur réel parle à la Messages API ; ici un client PSR-18 factice, jamais le réseau.
final class AssistantRedactionAnthropicTest extends TestCase
{
    private const string CLE = 'cle-factice-pour-test';

    public function testLaDemandeVaAuModeleConfigureAvecLInstructionEtLesDonneesSeules(): void
    {
        $transport = new TransportFactice(200, self::reponse('Synthèse proposée.'));

        $texte = (new AssistantRedactionAnthropic(self::CLE, 'claude-opus-5-6', $transport))->proposer(self::consigne());

        self::assertSame('Synthèse proposée.', $texte);
        self::assertNotNull($transport->requete);
        self::assertSame('/v1/messages', $transport->requete->getUri()->getPath());
        self::assertSame('Bearer ' . self::CLE, $transport->requete->getHeaderLine('Authorization'));
        $corps = json_decode((string) $transport->requete->getBody(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($corps);
        self::assertSame('claude-opus-5-6', $corps['model']);
        self::assertSame(ConsigneSynthese::INSTRUCTION, $corps['system']);
        self::assertSame([['role' => 'user', 'content' => self::consigne()->donnees]], $corps['messages']);
        self::assertLessThanOrEqual(1024, $corps['max_tokens']);
    }

    public function testUneErreurDuFournisseurDevientIndisponibleSansCleNiContenu(): void
    {
        $transport = new TransportFactice(401, '{"type":"error","error":{"type":"authentication_error","message":"invalid x-api-key"}}');

        try {
            (new AssistantRedactionAnthropic(self::CLE, 'claude-opus-5-6', $transport))->proposer(self::consigne());
            self::fail('Le fournisseur indisponible devait remonter.');
        } catch (FournisseurIndisponible $erreur) {
            self::assertStringNotContainsString(self::CLE, $erreur->getMessage());
            self::assertStringNotContainsString('Délais', $erreur->getMessage());
            self::assertNull($erreur->getPrevious());
        }
    }

    public function testUneReponseSansTexteEstRefusee(): void
    {
        $transport = new TransportFactice(200, str_replace('"content":[{"type":"text","text":"x"}]', '"content":[]', self::reponse('x')));

        $this->expectException(FournisseurIndisponible::class);

        (new AssistantRedactionAnthropic(self::CLE, 'claude-opus-5-6', $transport))->proposer(self::consigne());
    }

    private static function reponse(string $texte): string
    {
        return json_encode(['id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-6', 'content' => [['type' => 'text', 'text' => $texte]], 'stop_reason' => 'end_turn', 'stop_sequence' => null, 'usage' => ['input_tokens' => 10, 'output_tokens' => 5]], \JSON_THROW_ON_ERROR);
    }

    private static function consigne(): ConsigneSynthese
    {
        $cotations = Cotations::depuis([
            Cotation::depuis('delais', 'orange', 'baisse'),
            Cotation::depuis('perimetre_qualite', 'vert', 'stable'),
            Cotation::depuis('budget', 'vert', 'stable'),
            Cotation::depuis('relation_client', 'vert', 'hausse'),
        ]);

        return ConsigneSynthese::depuis($cotations, Statut::Orange, null, null, new Pseudonymiseur([]));
    }
}
