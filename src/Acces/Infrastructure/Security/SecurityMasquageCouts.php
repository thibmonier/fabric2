<?php

declare(strict_types=1);

// Story: US-008

namespace App\Acces\Infrastructure\Security;

use App\Acces\Application\UtilisateurCourant;
use App\Acces\Domain\PolitiqueMasquage;
use App\Shared\Application\MasquageCouts;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(MasquageCouts::class)]
final readonly class SecurityMasquageCouts implements MasquageCouts
{
    public function __construct(private UtilisateurCourant $utilisateurCourant, private PolitiqueMasquage $politique) {}

    public function raison(int $personnes): ?string
    {
        return $this->politique->evaluer($this->utilisateurCourant->obtenir()?->role, $personnes)->raison;
    }
}
