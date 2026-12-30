<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Barrière d'accès de la démo publique : authentification HTTP basique devant toute l'application (la connexion par profil
 * simulé n'est pas une authentification). Active seulement en environnement `demo` quand DEMO_ACCES_UTILISATEUR et
 * DEMO_ACCES_MOT_DE_PASSE_HASH (hash Argon2id) sont définies ; /sante reste ouvert pour la sonde de l'hébergeur.
 * Jamais en clair : sans HTTPS, l'accès est refusé plutôt que de demander un mot de passe.
 *
 * shortcut: un accès validé est mémorisé 5 minutes (clé = HMAC des identifiants, jamais le mot de passe) pour ne pas payer
 * un Argon2id à chaque ressource de la page ; à remplacer par une vraie authentification dès que la démo n'est plus publique.
 */
final readonly class BarriereDemo
{
    private const string CHEMIN_OUVERT = '/sante';
    private const int DUREE_ACCES_SECONDES = 300;

    public function __construct(
        #[Autowire('%kernel.environment%')]
        private string $environnement,
        #[Autowire('%env(DEMO_ACCES_UTILISATEUR)%')]
        private string $utilisateur,
        #[Autowire('%env(DEMO_ACCES_MOT_DE_PASSE_HASH)%')]
        private string $motDePasseHash,
        #[Autowire(service: 'limiter.acces_demo')]
        private RateLimiterFactoryInterface $echecs,
        #[Autowire(service: 'cache.app')]
        private CacheInterface $cache,
    ) {}

    #[AsEventListener(event: 'kernel.request', priority: 512)]
    public function __invoke(RequestEvent $evenement): void
    {
        $requete = $evenement->getRequest();
        if (!$evenement->isMainRequest() || !$this->active() || self::CHEMIN_OUVERT === $requete->getPathInfo()) {
            return;
        }
        $reponse = $this->refus($requete);
        null === $reponse || $evenement->setResponse($reponse);
    }

    private function active(): bool
    {
        return 'demo' === $this->environnement && '' !== $this->utilisateur && '' !== $this->motDePasseHash;
    }

    private function refus(Request $requete): ?Response
    {
        if (!$requete->isSecure()) {
            return new Response('HTTPS obligatoire pour accéder à la démo.', Response::HTTP_FORBIDDEN, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        $identifiant = (string) $requete->getUser();
        $motDePasse = (string) $requete->getPassword();
        if ($this->identifiantsValides($identifiant, $motDePasse)) {
            return null;
        }
        $limite = $this->echecs->create($requete->getClientIp() ?? 'inconnue')->consume();
        if (!$limite->isAccepted()) {
            return new Response('Trop de tentatives : patientez une minute.', Response::HTTP_TOO_MANY_REQUESTS, ['Content-Type' => 'text/plain; charset=UTF-8', 'Retry-After' => '60']);
        }

        return new Response('Accès à la démo protégé : identifiants requis.', Response::HTTP_UNAUTHORIZED, ['Content-Type' => 'text/plain; charset=UTF-8', 'WWW-Authenticate' => 'Basic realm="Demo Fabrique", charset="UTF-8"']);
    }

    private function identifiantsValides(string $identifiant, string $motDePasse): bool
    {
        if ('' === $identifiant && '' === $motDePasse) {
            return false;
        }
        $cle = 'acces_demo_' . hash_hmac('sha256', $identifiant . "\0" . $motDePasse, $this->motDePasseHash);

        return $this->cache->get($cle, function (ItemInterface $item) use ($identifiant, $motDePasse): bool {
            // Les deux contrôles sont toujours faits : ni l'utilisateur ni la durée de la réponse ne révèlent lequel est faux.
            $utilisateurValide = hash_equals($this->utilisateur, $identifiant);
            $motDePasseValide = password_verify($motDePasse, $this->motDePasseHash);
            $item->expiresAfter($utilisateurValide && $motDePasseValide ? self::DUREE_ACCES_SECONDES : 0);

            return $utilisateurValide && $motDePasseValide;
        });
    }
}
