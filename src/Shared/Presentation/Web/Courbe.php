<?php

declare(strict_types=1);

// Story: US-031, US-035

namespace App\Shared\Presentation\Web;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Colonne « 8 semaines » : petite courbe SVG (80 × 28) d'une série de valeurs, du plus ancien au plus récent, avec un repère pointillé
 * facultatif (le budget vendu). Un point nul interrompt le tracé : aucune valeur n'est interpolée. Moins de deux points : pas de courbe.
 * Seuls des attributs de présentation SVG et des classes : la CSP n'autorise aucun style en ligne.
 */
#[AsTwigComponent('Courbe', template: 'components/Courbe.html.twig')]
final class Courbe
{
    public const int LARGEUR = 80;
    public const int HAUTEUR = 28;
    private const int MARGE_X = 3;
    private const int MARGE_DROITE = 5;
    private const int MARGE_Y = 4;

    /** @var list<?string> */
    public array $valeurs = [];
    public ?string $reference = null;
    public string $libelle = '';

    public function estTracee(): bool
    {
        return \count(array_filter($this->valeurs, static fn(?string $v): bool => null !== $v)) >= 2;
    }

    public function trace(): string
    {
        $segments = '';
        $precedent = false;
        foreach ($this->valeurs as $rang => $valeur) {
            if (null === $valeur) {
                $precedent = false;
                continue;
            }
            $segments .= ($precedent ? ' L' : (' ' === substr($segments, -1) || '' === $segments ? 'M' : ' M')) . $this->x($rang) . ' ' . $this->y((float) $valeur);
            $precedent = true;
        }

        return ltrim($segments);
    }

    /** @return array{x: string, y: string} */
    public function dernierPoint(): array
    {
        $rang = array_key_last(array_filter($this->valeurs, static fn(?string $v): bool => null !== $v)) ?? 0;

        return ['x' => $this->x($rang), 'y' => $this->y((float) ($this->valeurs[$rang] ?? 0))];
    }

    public function ordonneeReference(): ?string
    {
        return null === $this->reference ? null : $this->y((float) $this->reference);
    }

    private function x(int $rang): string
    {
        $pas = (self::LARGEUR - self::MARGE_X - self::MARGE_DROITE) / max(1, \count($this->valeurs) - 1);

        return number_format(self::MARGE_X + $rang * $pas, 1, '.', '');
    }

    private function y(float $valeur): string
    {
        $connues = array_map('floatval', array_filter([...$this->valeurs, $this->reference], static fn(?string $v): bool => null !== $v));
        $min = [] === $connues ? 0.0 : min($connues);
        $etendue = [] === $connues ? 0.0 : max($connues) - $min;
        $haut = self::HAUTEUR - 2 * self::MARGE_Y;

        return number_format(0.0 === $etendue ? self::HAUTEUR / 2 : self::HAUTEUR - self::MARGE_Y - ($valeur - $min) / $etendue * $haut, 1, '.', '');
    }
}
