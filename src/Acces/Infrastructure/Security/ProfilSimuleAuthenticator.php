<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Infrastructure\Security;

use App\Acces\Application\OuvrirSession;
use App\Acces\Application\OuvrirSessionHandler;
use App\Acces\Domain\ProfilInconnu;
use App\Shared\Infrastructure\Http\ReponseProbleme;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Ouvre la session à partir d'un profil simulé : formulaire de /connexion (écran) ou POST /api/v1/session (API).
 * Les deux entrées appellent le même handler ; inactif en production (CA-4).
 */
final class ProfilSimuleAuthenticator extends AbstractAuthenticator
{
    public const string CHEMIN_ECRAN = '/connexion';
    public const string CHEMIN_API = '/api/v1/session';
    public const string JETON_CSRF = 'connexion';

    public function __construct(
        private readonly OuvrirSessionHandler $ouvrirSession,
        #[Autowire('%app.profil_simule_actif%')]
        private readonly bool $actif,
        #[Autowire(service: 'limiter.connexion')]
        private readonly RateLimiterFactoryInterface $limiteur,
    ) {}

    public function supports(Request $request): bool
    {
        return $this->actif
            && $request->isMethod('POST')
            && \in_array($request->getPathInfo(), [self::CHEMIN_ECRAN, self::CHEMIN_API], true);
    }

    public function authenticate(Request $request): Passport
    {
        $this->limiterParAdresse($request);
        $this->estApi($request) && $this->refuserSiNonJsonOuInterSites($request);
        $code = $this->estApi($request) ? $this->codeDepuisJson($request) : $request->request->getString('profil');

        try {
            $utilisateur = ($this->ouvrirSession)(new OuvrirSession($code));
        } catch (ProfilInconnu $e) {
            throw new CustomUserMessageAuthenticationException('Ce profil n\'existe pas.', previous: $e);
        }

        $badges = $this->estApi($request) ? [] : [new CsrfTokenBadge(self::JETON_CSRF, $request->request->getString('_csrf_token'))];

        return new SelfValidatingPassport(new UserBadge($code, static fn(): UtilisateurSecurise => new UtilisateurSecurise($utilisateur)), $badges);
    }

    // Écran : redirection vers l'accueil. API : la requête continue vers l'opération qui renvoie « moi ».
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return $this->estApi($request) ? null : new RedirectResponse('/accueil');
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return ReponseProbleme::tropDeRequetes();
        }
        if ($this->estApi($request)) {
            return ReponseProbleme::nonAuthentifie();
        }

        return new RedirectResponse(self::CHEMIN_ECRAN . '?erreur=1');
    }

    private function estApi(Request $request): bool
    {
        return self::CHEMIN_API === $request->getPathInfo();
    }

    // shortcut: compteur par adresse IP (derrière Railway, TRUSTED_PROXIES doit être défini), stocké dans le cache de l'instance ; à partager (Redis) si l'application passe à plusieurs instances.
    private function limiterParAdresse(Request $request): void
    {
        $limite = $this->limiteur->create($request->getClientIp() ?? 'inconnue')->consume();
        if (!$limite->isAccepted()) {
            throw new TooManyLoginAttemptsAuthenticationException((int) ceil(max(1, $limite->getRetryAfter()->getTimestamp() - time()) / 60));
        }
    }

    /**
     * Anti-CSRF de la connexion API (sans jeton) : JSON uniquement (un formulaire HTML ne peut pas l'envoyer sans pré-vérification CORS)
     * et jamais une requête que le navigateur déclare venue d'un autre site ou d'une autre origine.
     */
    private function refuserSiNonJsonOuInterSites(Request $request): void
    {
        $siteDeLaRequete = $request->headers->get('Sec-Fetch-Site');
        $origine = $request->headers->get('Origin');
        $json = str_starts_with(strtolower((string) $request->headers->get('Content-Type')), 'application/json');
        if (!$json || (null !== $siteDeLaRequete && !\in_array($siteDeLaRequete, ['same-origin', 'none'], true)) || (null !== $origine && $origine !== $request->getSchemeAndHttpHost())) {
            throw new CustomUserMessageAuthenticationException('Requête de connexion refusée.');
        }
    }

    private function codeDepuisJson(Request $request): string
    {
        $donnees = json_decode($request->getContent(), true);

        return \is_array($donnees) && \is_string($donnees['profil'] ?? null) ? $donnees['profil'] : '';
    }
}
