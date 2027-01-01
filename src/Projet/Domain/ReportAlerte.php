<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Domain;

/**
 * Report d'une alerte jusqu'à un jour (Europe/Paris), de 1 à 30 jours au plus (ADR-013). Actif tant que le jour courant précède `jusquAu` et que l'alerte
 * n'est pas plus grave qu'au jour du report ; une aggravation le lève (`leveLe`) et une rétrogradation ultérieure ne le réactive pas.
 */
final readonly class ReportAlerte
{
    public const int JOURS_MAXIMUM = 30;
    private const string FUSEAU = 'Europe/Paris';

    public function __construct(public \DateTimeImmutable $jusquAu, public NiveauAlerte $niveauAuReport, public ?\DateTimeImmutable $leveLe = null) {}

    /** @throws ChampsInvalides date passée, du jour, ou à plus de 30 jours */
    public static function pour(\DateTimeImmutable $jusquAu, NiveauAlerte $niveauCourant, \DateTimeImmutable $maintenant): self
    {
        $jour = self::jour($jusquAu->format('Y-m-d'));
        $ecart = self::jourDe($maintenant)->diff($jour);
        if ($ecart->invert || $ecart->days < 1 || $ecart->days > self::JOURS_MAXIMUM) {
            throw new ChampsInvalides(['jusquAu' => \sprintf('la date de report doit tomber entre demain et dans %d jours.', self::JOURS_MAXIMUM)]);
        }

        return new self($jour, $niveauCourant);
    }

    public function actifA(\DateTimeImmutable $maintenant, NiveauAlerte $niveauCourant): bool
    {
        return EtatReport::Actif === $this->etatA($maintenant, $niveauCourant);
    }

    public function etatA(\DateTimeImmutable $maintenant, NiveauAlerte $niveauCourant): EtatReport
    {
        return match (true) {
            null !== $this->leveLe, $niveauCourant->depasse($this->niveauAuReport) => EtatReport::Aggrave,
            self::jourDe($maintenant) >= $this->jusquAu => EtatReport::Echu,
            default => EtatReport::Actif,
        };
    }

    public function leveeLe(\DateTimeImmutable $le): self
    {
        return new self($this->jusquAu, $this->niveauAuReport, $le);
    }

    private static function jourDe(\DateTimeImmutable $instant): \DateTimeImmutable
    {
        return self::jour($instant->setTimezone(new \DateTimeZone(self::FUSEAU))->format('Y-m-d'));
    }

    private static function jour(string $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date, new \DateTimeZone(self::FUSEAU));
    }
}
