<?php

declare(strict_types=1);

// Story: US-002

namespace App\Shared\Domain;

/**
 * Nombre de jours : décimal positif ou nul, deux décimales au plus, 99 999,99 au maximum (numeric(8,2) en base).
 * Représenté en texte pour ne jamais passer par un flottant.
 */
final readonly class Jours
{
    private const string FORMAT = '/^(?<entier>\d+)(?:\.(?<decimales>\d{1,2}))?$/';
    private const int ENTIERS_MAX = 5;

    private function __construct(public string $valeur) {}

    /**
     * @throws \InvalidArgumentException si le texte n'est pas un nombre décimal (anomalie « format »)
     * @throws \RangeException           si le nombre est négatif ou trop grand (anomalie « valeur »)
     */
    public static function depuis(string $texte): self
    {
        $texte = trim($texte);
        $negatif = str_starts_with($texte, '-');
        if (1 !== preg_match(self::FORMAT, $negatif ? substr($texte, 1) : $texte, $parties)) {
            throw new \InvalidArgumentException(\sprintf('« %s » n\'est pas un nombre de jours (décimal avec un point).', $texte));
        }
        if ($negatif && (float) $texte < 0.0) {
            throw new \RangeException('Le nombre de jours ne peut pas être négatif.');
        }
        if (\strlen(ltrim($parties['entier'], '0')) > self::ENTIERS_MAX) {
            throw new \RangeException('Le nombre de jours dépasse 99 999,99.');
        }

        return new self(\sprintf('%d.%s', (int) $parties['entier'], str_pad($parties['decimales'] ?? '', 2, '0')));
    }
}
