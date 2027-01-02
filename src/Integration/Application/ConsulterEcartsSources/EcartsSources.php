<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Application\ConsulterEcartsSources;

/**
 * Les écarts entre Float (planifié ferme) et Everwin (temps) sur les huit dernières semaines passées : l'écran et l'API lisent exactement cet objet.
 * `projets` : les projets qui ont un écart (identifiant => nom), pour le filtre ; `semaines` : les huit lundis, du plus récent au plus ancien.
 * `floatLe` et `everwinLe` : dernier import appliqué de chaque source, nul si aucun n'a abouti.
 */
final readonly class EcartsSources
{
    /**
     * @param list<LigneEcart>                $planifiesSansTemps
     * @param list<LigneEcart>                $tempsSansAffectation
     * @param array<string, string>           $projets
     * @param list<\DateTimeImmutable>        $semaines
     */
    public function __construct(
        public int $tolerance,
        public \DateTimeImmutable $du,
        public \DateTimeImmutable $au,
        public array $planifiesSansTemps,
        public array $tempsSansAffectation,
        public array $projets,
        public array $semaines,
        public ?\DateTimeImmutable $floatLe,
        public ?\DateTimeImmutable $everwinLe,
    ) {}

    public function aucunEcart(): bool
    {
        return [] === $this->planifiesSansTemps && [] === $this->tempsSansAffectation;
    }
}
