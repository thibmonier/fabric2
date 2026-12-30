<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

/**
 * Nombre de jours (ou pourcentage) à deux décimales, signé : une dérive peut être négative.
 * Calculé en centièmes entiers pour ne jamais passer par un flottant.
 */
final readonly class Quantite
{
    private const string FORMAT = '/^(?<signe>-)?(?<entier>\d+)(?:\.(?<decimales>\d{1,2}))?$/';

    private function __construct(private int $centiemes) {}

    public static function zero(): self
    {
        return new self(0);
    }

    /** @throws \InvalidArgumentException si le texte n'est pas un décimal avec un point (« 12.5 », « -7.50 ») */
    public static function depuis(string $texte): self
    {
        if (1 !== preg_match(self::FORMAT, trim($texte), $parties)) {
            throw new \InvalidArgumentException(\sprintf('« %s » n\'est pas un nombre décimal (avec un point).', $texte));
        }
        $centiemes = (int) ($parties['entier'] . str_pad($parties['decimales'] ?? '', 2, '0'));

        return new self('-' === $parties['signe'] ? -$centiemes : $centiemes);
    }

    public static function depuisCentiemes(int $centiemes): self
    {
        return new self($centiemes);
    }

    public function centiemes(): int
    {
        return $this->centiemes;
    }

    public function plus(self $autre): self
    {
        return new self($this->centiemes + $autre->centiemes);
    }

    public function moins(self $autre): self
    {
        return new self($this->centiemes - $autre->centiemes);
    }

    /**
     * Cette quantité × numérateur ÷ dénominateur, arrondie au centième en s'éloignant de zéro, sur des entiers (jamais un flottant).
     *
     * @throws \DivisionByZeroError si le dénominateur est nul
     * @throws \RangeException      si le calcul dépasse la capacité d'un entier : jamais une valeur fausse
     */
    public function proportion(self $numerateur, self $denominateur): self
    {
        $diviseur = abs($denominateur->centiemes);
        $produit = abs($this->centiemes) * abs($numerateur->centiemes);
        if ($produit > intdiv(\PHP_INT_MAX - $diviseur, 2)) {
            throw new \RangeException('Dépassement de capacité dans le calcul d\'une proportion.');
        }
        $arrondi = intdiv(2 * $produit + $diviseur, 2 * $diviseur);
        $negatif = $this->estNegatif() !== ($numerateur->estNegatif() !== $denominateur->estNegatif());

        return new self($negatif ? -$arrondi : $arrondi);
    }

    public function plusGrandQue(self $autre): bool
    {
        return $this->centiemes > $autre->centiemes;
    }

    public function estNul(): bool
    {
        return 0 === $this->centiemes;
    }

    public function estNegatif(): bool
    {
        return $this->centiemes < 0;
    }

    /**
     * Part de la base en pourcentage, arrondie au centième (demi supérieur, en s'éloignant de zéro).
     *
     * @throws \DivisionByZeroError si la base est nulle (intdiv) : l'appelant décide alors de ne rien afficher
     */
    public function enPourcentDe(self $base): string
    {
        $diviseur = abs($base->centiemes);
        $arrondi = intdiv(2 * abs($this->centiemes) * 10000 + $diviseur, 2 * $diviseur);

        return (new self($this->estNegatif() !== $base->estNegatif() ? -$arrondi : $arrondi))->enTexte();
    }

    public function enTexte(): string
    {
        $absolu = abs($this->centiemes);

        return \sprintf('%s%d.%02d', $this->estNegatif() ? '-' : '', intdiv($absolu, 100), $absolu % 100);
    }
}
