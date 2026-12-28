<?php

declare(strict_types=1);

// Story: US-007

namespace App\Shared\Presentation;

use App\Shared\Application\CspNonce;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** `csp_nonce()` : le nonce à poser sur les balises <script> émises par le serveur. */
final class CspNonceExtension extends AbstractExtension
{
    public function __construct(private readonly CspNonce $nonce) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('csp_nonce', $this->nonce->valeur(...))];
    }
}
