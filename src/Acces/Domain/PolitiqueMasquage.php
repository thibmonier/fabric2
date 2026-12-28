<?php

declare(strict_types=1);

// Story: US-008

namespace App\Acces\Domain;

/**
 * Un coût (ou une marge) qui permettrait de déduire le coût d'une personne n'est jamais montré au chef de projet : moins de `seuilPersonnes`
 * personnes dans le consommé. Le directeur voit tout ; sans rôle connu ou pour tout autre rôle, tout est masqué (refus par défaut).
 */
final readonly class PolitiqueMasquage
{
    public function __construct(private int $seuilPersonnes)
    {
        if ($seuilPersonnes < 1) {
            throw new \InvalidArgumentException('Le seuil de personnes du masquage doit être au moins 1.');
        }
    }

    public function evaluer(?Role $role, int $personnes): Masquage
    {
        return match ($role) {
            Role::Directeur => Masquage::visible(),
            Role::ChefDeProjet => $personnes < $this->seuilPersonnes ? Masquage::pour($this->raisonSeuil()) : Masquage::visible(),
            default => Masquage::pour('Masqué : les coûts sont réservés au directeur de projets.'),
        };
    }

    private function raisonSeuil(): string
    {
        return \sprintf('Masqué : moins de %d personnes dans le consommé, le coût révélerait celui d\'une personne.', $this->seuilPersonnes);
    }
}
