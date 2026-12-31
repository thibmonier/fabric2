<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Presentation\DroitChiffresBu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProviderInterface<ChiffresBuApi> */
final readonly class ChiffresBuProvider implements ProviderInterface
{
    public function __construct(private DroitChiffresBu $droit, private ChiffresBuHandler $chiffres) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ChiffresBuApi
    {
        $this->droit->exigerVoir();
        $requete = $context['request'] ?? null;
        $mois = $requete instanceof Request ? $requete->query->get('mois') : null;

        try {
            return ChiffresBuApi::depuis(($this->chiffres)(null === $mois ? null : (string) $mois));
        } catch (\InvalidArgumentException $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }
}
