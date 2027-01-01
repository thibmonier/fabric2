<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Infrastructure\Ia;

use App\Projet\Infrastructure\Ia\SondeAnthropic;
use App\Shared\Domain\EtatSonde;
use App\Tests\Support\Projet\TransportFactice;
use PHPUnit\Framework\TestCase;

// US-043 CA-3 et CA-4 : un seul appel minimal sur un texte fictif ; jamais la clé ni le corps de la réponse en sortie.
final class SondeAnthropicTest extends TestCase
{
    private const string CLE = 'cle-factice-pour-test';

    public function testUnAppelMinimalSurUnTexteFictifSuffit(): void
    {
        $transport = new TransportFactice(200, json_encode(['id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-6', 'content' => [['type' => 'text', 'text' => 'OK SECRET-REPONSE']], 'stop_reason' => 'end_turn', 'stop_sequence' => null, 'usage' => ['input_tokens' => 10, 'output_tokens' => 1]], \JSON_THROW_ON_ERROR));

        $resultat = (new SondeAnthropic(self::CLE, 'claude-opus-5-6', $transport))->sonder();

        self::assertSame(EtatSonde::Joignable, $resultat->etat);
        self::assertSame(1, $transport->appels);
        $corps = json_decode((string) $transport->requete?->getBody(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($corps);
        self::assertLessThanOrEqual(16, $corps['max_tokens']);
        self::assertStringNotContainsString('SECRET-REPONSE', $resultat->libelle());
        self::assertStringNotContainsString(self::CLE, $resultat->libelle());
    }

    public function testUneCleRefuseeEstSignaleeAvecLeStatutSansLaCle(): void
    {
        $transport = new TransportFactice(401, '{"type":"error","error":{"type":"authentication_error","message":"invalid x-api-key ' . self::CLE . '"}}');

        $resultat = (new SondeAnthropic(self::CLE, 'claude-opus-5-6', $transport))->sonder();

        self::assertSame(EtatSonde::Refuse, $resultat->etat);
        self::assertSame('refusé (401)', $resultat->libelle());
    }

    public function testUnRefusDeFacturationEstDistingueSansReprendreLeMessage(): void
    {
        $transport = new TransportFactice(400, '{"type":"error","error":{"type":"billing_error","message":"credit balance is too low ' . self::CLE . '"}}');

        $resultat = (new SondeAnthropic(self::CLE, 'claude-opus-5-6', $transport))->sonder();

        self::assertSame(EtatSonde::RefuseFacturation, $resultat->etat);
        self::assertSame(400, $resultat->codeHttp);
        self::assertStringContainsString('refusé : facturation', $resultat->libelle());
        self::assertStringNotContainsString(self::CLE, $resultat->libelle());
        self::assertStringNotContainsString('credit balance', $resultat->libelle());
        self::assertFalse($resultat->estSain());
    }

    // Cas réel observé sur demo le 01/01/2027 : HTTP 400 `invalid_request_error`, le solde est dans le message seulement.
    public function testLeRefusReelDeDemoEstClasseFacturationSansReprendreLeMessage(): void
    {
        $transport = new TransportFactice(400, '{"type":"error","error":{"type":"invalid_request_error","message":"Your credit balance is too low to access the Anthropic API. Please go to Plans & Billing to upgrade or purchase credits."}}');

        $resultat = (new SondeAnthropic(self::CLE, 'claude-opus-5-6', $transport))->sonder();

        self::assertSame(EtatSonde::RefuseFacturation, $resultat->etat);
        self::assertSame(400, $resultat->codeHttp);
        self::assertSame('refusé : facturation (400)', $resultat->libelle());
        self::assertStringNotContainsString('credit balance', $resultat->libelle());
        self::assertStringNotContainsString('Plans', $resultat->libelle());
    }

    public function testUneAutreErreur400ResteInjoignable(): void
    {
        $transport = new TransportFactice(400, '{"type":"error","error":{"type":"invalid_request_error","message":"max_tokens: field required"}}');

        $resultat = (new SondeAnthropic(self::CLE, 'claude-opus-5-6', $transport))->sonder();

        self::assertSame(EtatSonde::Injoignable, $resultat->etat);
        self::assertSame('injoignable (400)', $resultat->libelle());
    }

    public function testUneErreurDuServeurEstInjoignable(): void
    {
        $transport = new TransportFactice(529, '{"type":"error","error":{"type":"overloaded_error","message":"x"}}');

        $resultat = (new SondeAnthropic(self::CLE, 'claude-opus-5-6', $transport))->sonder();

        self::assertSame(EtatSonde::Injoignable, $resultat->etat);
        self::assertSame('injoignable (529)', $resultat->libelle());
    }

    public function testSansCleAucunAppelNEstFait(): void
    {
        $transport = new TransportFactice(200, '{}');

        $resultat = (new SondeAnthropic('  ', 'claude-opus-5-6', $transport))->sonder();

        self::assertSame(EtatSonde::NonConfigure, $resultat->etat);
        self::assertSame(0, $transport->appels);
    }
}
