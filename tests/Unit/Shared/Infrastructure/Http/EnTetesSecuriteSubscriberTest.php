<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Http;

use App\Shared\Application\CspNonce;
use App\Shared\Infrastructure\Http\EnTetesSecuriteSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelInterface;

final class EnTetesSecuriteSubscriberTest extends TestCase
{
    public function testLesSousRequetesNeRecoiventPasLesEnTetes(): void
    {
        $evenement = new ResponseEvent(
            self::createStub(KernelInterface::class),
            new Request(),
            HttpKernelInterface::SUB_REQUEST,
            new Response(),
        );

        (new EnTetesSecuriteSubscriber(new CspNonce()))($evenement);

        self::assertFalse($evenement->getResponse()->headers->has('X-Frame-Options'));
    }

    // US-007 : le script d'import des modules (Live Component) est inline ; il passe par un nonce propre à la requête, jamais 'unsafe-inline'.
    public function testLeScriptInlineDeLImportMapPasseParUnNonceDeLaRequete(): void
    {
        $nonce = new CspNonce();
        $evenement = new ResponseEvent(self::createStub(KernelInterface::class), new Request(), HttpKernelInterface::MAIN_REQUEST, new Response());

        (new EnTetesSecuriteSubscriber($nonce))($evenement);

        $csp = (string) $evenement->getResponse()->headers->get('Content-Security-Policy');
        self::assertStringContainsString("script-src 'self' 'nonce-" . $nonce->valeur() . "'", $csp);
        self::assertStringNotContainsString('unsafe-inline', $csp);
        self::assertStringContainsString("style-src 'self';", $csp);
        self::assertStringContainsString("base-uri 'self'", $csp);
        self::assertStringContainsString("form-action 'self'", $csp);
    }

    public function testLeNonceEstUnTexteBase64DAuMoins128BitsEtStableParInstance(): void
    {
        $nonce = new CspNonce();

        self::assertMatchesRegularExpression('/^[A-Za-z0-9+\/]{22,}={0,2}$/', $nonce->valeur());
        self::assertSame($nonce->valeur(), $nonce->valeur());
        self::assertNotSame($nonce->valeur(), (new CspNonce())->valeur());
    }
}
