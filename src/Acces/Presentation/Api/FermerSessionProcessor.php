<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Bundle\SecurityBundle\Security;

/** @implements ProcessorInterface<null, null> */
final readonly class FermerSessionProcessor implements ProcessorInterface
{
    public function __construct(private Security $security) {}

    // shortcut: pas de jeton CSRF sur DELETE /session (cookie SameSite=Lax, même origine) ; à durcir avec OIDC au lot 1.
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $this->security->logout(false);

        return null;
    }
}
