<?php

declare(strict_types=1);

// Story: US-020, US-051

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ChiffresBu\ChiffresBu;
use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Application\ChiffresBu\RegistreIndicateurs;
use App\Statistiques\Presentation\DroitChiffresBu;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Bloc « Chiffres de la BU » de l'accueil du directeur : huit tuiles avec leur cible. Même handler et même droit (BuVoter) que l'API ;
 * ici, seulement la mise en forme (ChiffreBuVue).
 */
#[AsTwigComponent('ChiffresBu', template: 'components/ChiffresBu.html.twig')]
final class BlocChiffresBu
{
    private ?ChiffresBu $donnees = null;

    public function __construct(private readonly DroitChiffresBu $droit, private readonly ChiffresBuHandler $chiffres, private readonly RegistreIndicateurs $indicateurs) {}

    public function donnees(): ChiffresBu
    {
        $this->droit->exigerVoir();

        return $this->donnees ??= ($this->chiffres)();
    }

    public function aDate(): bool
    {
        $donnees = $this->donnees();

        return $donnees->joursOuvresEcoules < $donnees->joursOuvresDuMois;
    }

    /** @return list<ChiffreBuVue> */
    public function tuiles(): array
    {
        $aDate = $this->aDate();

        return array_map(fn($c): ChiffreBuVue => new ChiffreBuVue($c, $this->indicateurs->parCode($c->code) ?? throw new \LogicException('Indicateur inconnu : ' . $c->code), $aDate), $this->donnees()->chiffres);
    }

    /** « Janvier 2027, à date au 18/01 · huit chiffres, avec leur cible quand elle existe » */
    public function sousTitre(): string
    {
        return ucfirst($this->tuiles()[0]->tendance->moisCourant()) . ($this->aDate() ? ', à date au ' . $this->donnees()->fin->format('d/m') : '') . ' · huit chiffres, avec leur cible quand elle existe';
    }

    /** « Chiffres de décembre : aucun temps saisi en janvier » ; vide quand le mois courant a ses temps. */
    public function repli(): ?string
    {
        $repli = $this->donnees()->repli;

        return null === $repli ? null : \sprintf('Chiffres de %s : aucun temps saisi en %s', self::nomDuMois($this->donnees()->mois), self::nomDuMois($repli));
    }

    private static function nomDuMois(string $cle): string
    {
        return ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'][(int) substr($cle, 5, 2) - 1];
    }

    public function periode(): string
    {
        $donnees = $this->donnees();

        return $this->aDate()
            ? 'Mois en cours « à date » : ' . $donnees->joursOuvresEcoules . ' jours ouvrés sur ' . $donnees->joursOuvresDuMois . '.'
            : 'Mois clos : ' . $donnees->joursOuvresDuMois . ' jours ouvrés.';
    }
}
