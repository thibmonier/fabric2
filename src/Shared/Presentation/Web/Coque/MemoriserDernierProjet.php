<?php

declare(strict_types=1);

// Story: US-028

namespace App\Shared\Presentation\Web\Coque;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/** Mémorise le projet d'une fiche ou d'un point hebdomadaire une fois l'écran affiché (réponse 200 : le droit de le voir a été accordé). */
#[AsEventListener]
final readonly class MemoriserDernierProjet
{
    private const array ROUTES = ['projet_voir', 'projet_point_hebdo'];

    public function __construct(private DernierProjetConsulte $dernier) {}

    public function __invoke(ResponseEvent $evenement): void
    {
        $requete = $evenement->getRequest();
        if (!$evenement->isMainRequest() || 200 !== $evenement->getResponse()->getStatusCode() || !\in_array($requete->attributes->get('_route'), self::ROUTES, true)) {
            return;
        }
        $parametres = $requete->attributes->get('_route_params');
        $id = \is_array($parametres) ? ($parametres['id'] ?? null) : null;
        if (\is_string($id) && $requete->hasSession()) {
            $this->dernier->memoriser($id);
        }
    }
}
