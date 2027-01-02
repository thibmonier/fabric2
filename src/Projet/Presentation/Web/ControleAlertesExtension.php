<?php

declare(strict_types=1);

// Story: US-055, US-056

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Accueil\ProchainesEcheancesHandler;
use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ResultatControle;
use App\Shared\Domain\Horloge;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** Phrases des accueils sur le contrôle des alertes et la fenêtre des échéances, à l'heure de Paris et sur l'horloge injectée. */
final class ControleAlertesExtension extends AbstractExtension
{
    private const string FUSEAU = 'Europe/Paris';

    public function __construct(private readonly Horloge $horloge) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('libelle_dernier_controle', $this->dernierControle(...)),
            new TwigFunction('date_controle', $this->dateControle(...)),
            new TwigFunction('fin_echeances', $this->finEcheances(...)),
        ];
    }

    /** « Dernier contrôle des alertes : aujourd'hui à 09:00 » ; sans contrôle, jamais une date inventée. Sans `$detaille`, ni résultat partiel ni nombre d'échecs. */
    public function dernierControle(?ControleAlertes $controle, bool $detaille = true): string
    {
        if (null === $controle) {
            return 'Aucun contrôle des alertes enregistré';
        }
        $suffixe = !$detaille ? '' : match ($controle->resultat) {
            ResultatControle::Reussi => '',
            ResultatControle::Partiel => ' (partiel : ' . $controle->echecs . ' projet(s) non évalué(s))',
            ResultatControle::Echec => ' (en échec)',
        };

        return 'Dernier contrôle des alertes : ' . $this->dateControle($controle->termineLe) . $suffixe;
    }

    /** « aujourd'hui à 09:00 » ou « le 15/12 à 08:30 ». */
    public function dateControle(\DateTimeImmutable $instant): string
    {
        $local = $instant->setTimezone(new \DateTimeZone(self::FUSEAU));
        $aujourdhui = $this->horloge->maintenant()->setTimezone(new \DateTimeZone(self::FUSEAU))->format('Y-m-d') === $local->format('Y-m-d');

        return ($aujourdhui ? 'aujourd\'hui' : 'le ' . $local->format('d/m')) . ' à ' . $local->format('H:i');
    }

    /** Dernier jour couvert par les échéances de l'accueil, « 17/02 ». */
    public function finEcheances(): string
    {
        return $this->horloge->maintenant()->setTimezone(new \DateTimeZone(self::FUSEAU))->modify(\sprintf('+%d days', ProchainesEcheancesHandler::JOURS))->format('d/m');
    }
}
