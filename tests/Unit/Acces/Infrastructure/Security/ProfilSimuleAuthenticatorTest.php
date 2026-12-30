<?php

declare(strict_types=1);

namespace App\Tests\Unit\Acces\Infrastructure\Security;

use App\Acces\Application\OuvrirSessionHandler;
use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\ProfilSimuleIdentityProvider;
use App\Acces\Infrastructure\Security\ProfilSimuleAuthenticator;
use App\Tests\Support\InMemoryUtilisateurRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;

final class ProfilSimuleAuthenticatorTest extends TestCase
{
    private function authenticator(bool $actif = true, int $tentatives = 1000): ProfilSimuleAuthenticator
    {
        $utilisateurs = new InMemoryUtilisateurRepository(new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet));
        $limiteur = new RateLimiterFactory(['id' => 'connexion', 'policy' => 'sliding_window', 'limit' => $tentatives, 'interval' => '1 minute'], new InMemoryStorage());

        return new ProfilSimuleAuthenticator(new OuvrirSessionHandler(new ProfilSimuleIdentityProvider($utilisateurs)), $actif, $limiteur);
    }

    /** @return iterable<string, array{string, string, bool, bool}> */
    public static function requetes(): iterable
    {
        yield 'formulaire de connexion' => ['POST', '/connexion', true, true];
        yield 'API' => ['POST', '/api/v1/session', true, true];
        yield 'lecture de la page' => ['GET', '/connexion', true, false];
        yield 'autre chemin' => ['POST', '/accueil', true, false];
        yield 'désactivé en production (formulaire)' => ['POST', '/connexion', false, false];
        yield 'désactivé en production (API)' => ['POST', '/api/v1/session', false, false];
    }

    #[DataProvider('requetes')]
    public function testSeulLesAppelsDeConnexionSontPrisEnCharge(string $methode, string $chemin, bool $actif, bool $attendu): void
    {
        self::assertSame($attendu, $this->authenticator($actif)->supports(Request::create($chemin, $methode)));
    }

    public function testLeFormulaireExigeUnJetonCsrfEtOuvreLeProfilChoisi(): void
    {
        $requete = Request::create('/connexion', 'POST', ['profil' => 'camille-cp', '_csrf_token' => 'jeton']);

        $passport = $this->authenticator()->authenticate($requete);

        self::assertTrue($passport->hasBadge(CsrfTokenBadge::class));
        $badge = $passport->getBadge(CsrfTokenBadge::class);
        self::assertInstanceOf(CsrfTokenBadge::class, $badge);
        self::assertSame('connexion', $badge->getCsrfTokenId());
        self::assertSame('jeton', $badge->getCsrfToken());
    }

    public function testLApiLitLeProfilDansLeCorpsJsonSansJetonCsrf(): void
    {
        $requete = Request::create('/api/v1/session', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: '{"profil":"camille-cp"}');

        $passport = $this->authenticator()->authenticate($requete);

        self::assertFalse($passport->hasBadge(CsrfTokenBadge::class));
    }

    /** @return iterable<string, array{string}> */
    public static function corpsInvalides(): iterable
    {
        yield 'JSON invalide' => ['pas du json'];
        yield 'profil absent' => ['{}'];
        yield 'profil non textuel' => ['{"profil":12}'];
        yield 'profil inconnu' => ['{"profil":"inconnu"}'];
    }

    #[DataProvider('corpsInvalides')]
    public function testUnCorpsInvalideEstRefuse(string $corps): void
    {
        $this->expectException(CustomUserMessageAuthenticationException::class);

        $this->authenticator()->authenticate(Request::create('/api/v1/session', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: $corps));
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function requetesInterSites(): iterable
    {
        yield 'formulaire HTML' => [['CONTENT_TYPE' => 'application/x-www-form-urlencoded']];
        yield 'texte brut' => [['CONTENT_TYPE' => 'text/plain']];
        yield 'sans type' => [[]];
        yield 'autre site (Sec-Fetch-Site)' => [['CONTENT_TYPE' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'cross-site']];
        yield 'même site mais autre origine' => [['CONTENT_TYPE' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-site']];
        yield 'autre origine (Origin)' => [['CONTENT_TYPE' => 'application/json', 'HTTP_ORIGIN' => 'https://autre.example']];
    }

    /** @param array<string, string> $entetes */
    #[DataProvider('requetesInterSites')]
    public function testLApiRefuseUneRequeteNonJsonOuVenantDUnAutreSite(array $entetes): void
    {
        $this->expectException(CustomUserMessageAuthenticationException::class);

        $this->authenticator()->authenticate(Request::create('https://fabrique.example/api/v1/session', 'POST', server: $entetes, content: '{"profil":"camille-cp"}'));
    }

    public function testLApiAccepteUneRequeteJsonDeLaMemeOrigine(): void
    {
        $entetes = ['CONTENT_TYPE' => 'application/json; charset=utf-8', 'HTTP_ORIGIN' => 'https://fabrique.example', 'HTTP_SEC_FETCH_SITE' => 'same-origin'];

        $passport = $this->authenticator()->authenticate(Request::create('https://fabrique.example/api/v1/session', 'POST', server: $entetes, content: '{"profil":"camille-cp"}'));

        self::assertFalse($passport->hasBadge(CsrfTokenBadge::class));
    }

    public function testLesTentativesDeConnexionSontLimiteesParAdresse(): void
    {
        $authenticator = $this->authenticator(tentatives: 2);
        $requete = static fn(string $ip): Request => Request::create('/connexion', 'POST', ['profil' => 'camille-cp', '_csrf_token' => 'j'], server: ['REMOTE_ADDR' => $ip]);
        $authenticator->authenticate($requete('203.0.113.1'));
        $authenticator->authenticate($requete('203.0.113.1'));

        $autreAdresse = $authenticator->authenticate($requete('203.0.113.2'));

        self::assertTrue($autreAdresse->hasBadge(CsrfTokenBadge::class));
        $this->expectException(TooManyLoginAttemptsAuthenticationException::class);
        $authenticator->authenticate($requete('203.0.113.1'));
    }

    public function testUneConnexionLimiteeRepond429EnProblemJsonPourLApi(): void
    {
        $reponse = $this->authenticator()->onAuthenticationFailure(Request::create('/api/v1/session', 'POST'), new TooManyLoginAttemptsAuthenticationException(1));

        self::assertSame(429, $reponse->getStatusCode());
        self::assertSame('application/problem+json', $reponse->headers->get('Content-Type'));
        self::assertNotNull($reponse->headers->get('Retry-After'));
    }

    public function testLeSuccesRedirigeVersLAccueilPourLEcranEtContinuePourLApi(): void
    {
        $authenticator = $this->authenticator();
        $jeton = self::createStub(TokenInterface::class);

        $ecran = $authenticator->onAuthenticationSuccess(Request::create('/connexion', 'POST'), $jeton, 'main');
        $api = $authenticator->onAuthenticationSuccess(Request::create('/api/v1/session', 'POST'), $jeton, 'main');

        self::assertNotNull($ecran);
        self::assertSame('/accueil', $ecran->headers->get('Location'));
        self::assertNull($api);
    }

    public function testLEchecRenvoieUn401ProblemJsonPourLApiEtUneRedirectionPourLEcran(): void
    {
        $authenticator = $this->authenticator();
        $erreur = new AuthenticationException();

        $api = $authenticator->onAuthenticationFailure(Request::create('/api/v1/session', 'POST'), $erreur);
        $ecran = $authenticator->onAuthenticationFailure(Request::create('/connexion', 'POST'), $erreur);

        self::assertSame(401, $api->getStatusCode());
        self::assertSame('application/problem+json', $api->headers->get('Content-Type'));
        self::assertSame('/connexion?erreur=1', $ecran->headers->get('Location'));
    }
}
