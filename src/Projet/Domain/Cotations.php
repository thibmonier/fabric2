<?php

declare(strict_types=1);

// Story: US-012

namespace App\Projet\Domain;

/** Les cotations d'un point : exactement une par axe. */
final readonly class Cotations
{
    /** @param array<string, Cotation> $parAxe */
    private function __construct(private array $parAxe) {}

    /**
     * @param list<Cotation> $cotations
     *
     * @throws PointHebdoInvalide si un axe manque ou est coté deux fois
     */
    public static function depuis(array $cotations): self
    {
        $parAxe = [];
        foreach ($cotations as $cotation) {
            isset($parAxe[$cotation->axe->value]) && throw new PointHebdoInvalide('cotations', \sprintf('L\'axe « %s » est coté deux fois.', $cotation->axe->value));
            $parAxe[$cotation->axe->value] = $cotation;
        }
        $manquants = array_diff(array_column(Axe::cases(), 'value'), array_keys($parAxe));
        [] === $manquants || throw new PointHebdoInvalide('cotations', \sprintf('Les quatre axes sont à coter : il manque %s.', implode(', ', $manquants)));

        // Toujours dans l'ordre des axes, quel que soit l'ordre reçu.
        $ordonnees = [];
        foreach (Axe::cases() as $axe) {
            $ordonnees[$axe->value] = $parAxe[$axe->value] ?? throw new PointHebdoInvalide('cotations', \sprintf('L\'axe « %s » n\'est pas coté.', $axe->value));
        }

        return new self($ordonnees);
    }

    /** @return list<Cotation> dans l'ordre des axes */
    public function toutes(): array
    {
        return array_values($this->parAxe);
    }

    public function de(Axe $axe): Cotation
    {
        return $this->parAxe[$axe->value];
    }

    public function pire(): Statut
    {
        return array_reduce($this->parAxe, static fn(Statut $pire, Cotation $c): Statut => $c->niveau->gravite() > $pire->gravite() ? $c->niveau : $pire, Statut::Vert);
    }
}
