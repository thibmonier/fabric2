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
use Psr\Log\AbstractLogger;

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

    // Sécurité 5 : la cause (classe de l'exception, statut HTTP) est journalisée, jamais le message brut, la clé ni le texte envoyé.
    public function testLaCauseDUnEchecEstJournaliseeSansMessageNiCleNiTexte(): void
    {
        $journal = new JournalCollecteur();
        $transport = new TransportFactice(401, '{"type":"error","error":{"type":"authentication_error","message":"invalid x-api-key SECRET-DU-MESSAGE"}}');

        try {
            (new AssistantRedactionAnthropic(self::CLE, 'claude-opus-5-6', $transport, $journal))->proposer(self::consigne());
            self::fail('Le fournisseur indisponible devait remonter.');
        } catch (FournisseurIndisponible) {
        }

        self::assertCount(1, $journal->lignes);
        self::assertStringStartsWith('error: ', $journal->lignes[0]);
        self::assertStringContainsString('AuthenticationException', $journal->lignes[0]);
        self::assertStringContainsString('401', $journal->lignes[0]);
        foreach ([self::CLE, 'SECRET-DU-MESSAGE', 'invalid x-api-key', self::consigne()->donnees] as $interdit) {
            self::assertStringNotContainsString($interdit, $journal->lignes[0]);
        }
    }

    public function testUnQuotaDepasseSeDistingueDUneCleRevoquee(): void
    {
        $journal = new JournalCollecteur();
        $transport = new TransportFactice(429, '{"type":"error","error":{"type":"rate_limit_error","message":"x"}}');

        try {
            (new AssistantRedactionAnthropic(self::CLE, 'claude-opus-5-6', $transport, $journal))->proposer(self::consigne());
        } catch (FournisseurIndisponible) {
        }

        self::assertStringContainsString('429', $journal->lignes[0] ?? '');
    }

    // Sécurité 4 : un seul appel facturé par ligne de journal, donc aucune nouvelle tentative automatique.
    #[\PHPUnit\Framework\Attributes\DataProvider('statutsRejoues')]
    public function testUneErreurNEstJamaisRejouee(int $statut): void
    {
        $transport = new TransportFactice($statut, '{"type":"error","error":{"type":"api_error","message":"x"}}');

        try {
            (new AssistantRedactionAnthropic(self::CLE, 'claude-opus-5-6', $transport))->proposer(self::consigne());
        } catch (FournisseurIndisponible) {
        }

        self::assertSame(1, $transport->appels);
    }

    /** @return iterable<string, array{int}> */
    public static function statutsRejoues(): iterable
    {
        yield '429' => [429];
        yield '500' => [500];
        yield '529' => [529];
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

final class JournalCollecteur extends AbstractLogger
{
    /** @var list<string> */
    public array $lignes = [];

    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        $this->lignes[] = (\is_string($level) ? $level : '') . ': ' . $message . ' ' . json_encode($context);
    }
}
