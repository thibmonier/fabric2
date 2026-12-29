<?php

declare(strict_types=1);

// Story: US-002, US-009, US-010

namespace App\Integration\Domain;

use App\Shared\Domain\Jours;

/** Contrôle d'une cellule du format commun. Lève InvalidArgumentException (format) ou RangeException (valeur). */
enum Regle
{
    private const int TEXTE_MAX = 200;
    private const string MONTANT = '/^\d{1,12}(\.\d{1,2})?$/';

    case Texte;
    case TexteOptionnel;
    case Jours;
    case JoursOptionnels;
    case Date;
    case DateOptionnelle;
    case Booleen;
    case Montant;
    case MontantOptionnel;
    case TypeProjet;
    case StatutEcheance;
    case NatureAffectation;
    case Lundi;

    /**
     * @throws \InvalidArgumentException
     * @throws \RangeException
     */
    public function controler(string $valeur): void
    {
        $valeur = trim($valeur);
        if ('' === $valeur) {
            $this->exigerQuandObligatoire();

            return;
        }

        match ($this) {
            self::Texte, self::TexteOptionnel => self::controlerTexte($valeur),
            self::Jours, self::JoursOptionnels => Jours::depuis($valeur),
            self::Date, self::DateOptionnelle => self::controlerDate($valeur),
            self::Booleen => self::controlerChoix($valeur, ['oui', 'non']),
            self::TypeProjet => self::controlerChoix($valeur, ['forfait', 'regie']),
            // Mêmes valeurs que App\Projet\Domain\StatutEcheance : les couches Domain ne se connaissent pas (deptrac).
            self::StatutEcheance => self::controlerChoix($valeur, ['prevue', 'a_facturer', 'facturee', 'encaissee']),
            self::NatureAffectation => self::controlerChoix($valeur, ['ferme', 'provisoire']),
            self::Lundi => self::controlerLundi($valeur),
            self::Montant, self::MontantOptionnel => self::controlerMontant($valeur),
        };
    }

    private function exigerQuandObligatoire(): void
    {
        if (!\in_array($this, [self::TexteOptionnel, self::JoursOptionnels, self::DateOptionnelle, self::MontantOptionnel], true)) {
            throw new \InvalidArgumentException('valeur obligatoire manquante');
        }
    }

    private static function controlerTexte(string $valeur): void
    {
        if (!mb_check_encoding($valeur, 'UTF-8')) {
            throw new \InvalidArgumentException('texte non encodé en UTF-8');
        }
        if (mb_strlen($valeur) > self::TEXTE_MAX) {
            throw new \RangeException(\sprintf('texte de plus de %d caractères', self::TEXTE_MAX));
        }
    }

    private static function controlerDate(string $valeur): void
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        if (false === $date || $date->format('Y-m-d') !== $valeur) {
            throw new \InvalidArgumentException(\sprintf('« %s » n\'est pas une date AAAA-MM-JJ', $valeur));
        }
    }

    /** Une semaine se désigne par son lundi : une autre date risquerait de compter deux fois la même semaine. */
    private static function controlerLundi(string $valeur): void
    {
        self::controlerDate($valeur);
        if ('1' !== (new \DateTimeImmutable($valeur))->format('N')) {
            throw new \RangeException(\sprintf('« %s » n\'est pas un lundi (la semaine se désigne par son lundi)', $valeur));
        }
    }

    /** @param list<string> $permis */
    private static function controlerChoix(string $valeur, array $permis): void
    {
        if (!\in_array($valeur, $permis, true)) {
            throw new \RangeException(\sprintf('« %s » n\'est pas dans la liste : %s', $valeur, implode(', ', $permis)));
        }
    }

    private static function controlerMontant(string $valeur): void
    {
        if (str_starts_with($valeur, '-') && 1 === preg_match('/^-\d+(\.\d+)?$/', $valeur)) {
            throw new \RangeException('montant négatif');
        }
        if (1 !== preg_match(self::MONTANT, $valeur)) {
            throw new \InvalidArgumentException(\sprintf('« %s » n\'est pas un montant (décimal avec un point)', $valeur));
        }
    }
}
