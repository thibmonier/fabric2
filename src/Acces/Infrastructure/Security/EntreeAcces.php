<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Infrastructure\Security;

use App\Shared\Infrastructure\Http\ReponseProbleme;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

// Sans session : l'API reçoit un 401 problem+json (CA-5), l'écran est renvoyé vers la page de connexion.
final readonly class EntreeAcces implements AuthenticationEntryPointInterface
{
    public function __construct(
        #[Autowire('%app.profil_simule_actif%')]
        private bool $connexionDisponible,
    ) {}

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        // Sans page de connexion (production), il n'y a nulle part où renvoyer l'utilisateur.
        if (!$this->connexionDisponible || str_starts_with($request->getPathInfo(), '/api/')) {
            return ReponseProbleme::nonAuthentifie();
        }

        return new RedirectResponse(ProfilSimuleAuthenticator::CHEMIN_ECRAN);
    }
}
