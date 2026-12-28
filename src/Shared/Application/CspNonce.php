<?php

declare(strict_types=1);

// Story: US-007

namespace App\Shared\Application;

/**
 * Nonce de la politique de sécurité du contenu (CSP) : autorise les seuls scripts inline que le serveur émet pour la requête
 * en cours (importmap des modules JavaScript), sans jamais ouvrir `unsafe-inline`. Une instance par requête (service réinitialisé).
 */
final class CspNonce
{
    private ?string $valeur = null;

    public function valeur(): string
    {
        return $this->valeur ??= base64_encode(random_bytes(16));
    }

    public function reset(): void
    {
        $this->valeur = null;
    }
}
