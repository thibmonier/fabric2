<?php

declare(strict_types=1);

// Story: US-020, US-051

namespace App\Statistiques\Application\ChiffresBu;

use App\Shared\Application\MasquageCouts;
use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\ChiffresBuLecture;
use App\Statistiques\Domain\CiblesBu;
use App\Statistiques\Domain\CiblesBuRepository;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\Periode;

/**
 * Chiffres de la BU du mois demandé (mois en cours « à date » par défaut) et leur tendance sur six mois. Le droit (BuVoter) est exigé par l'appelant.
 * La marge et le CA produit passent par le masquage des coûts : masqués, ils sortent vides avec leur motif, tendance comprise.
 */
final readonly class ChiffresBuHandler
{
    public const int MOIS_DE_TENDANCE = 6;

    public function __construct(
        private ChiffresBuLecture $lecture,
        private CiblesBuRepository $cibles,
        private MasquageCouts $masquage,
        private Horloge $horloge,
        private RegistreIndicateurs $indicateurs,
    ) {}

    /** @throws \InvalidArgumentException mois mal formé (AAAA-MM attendu) ou dans le futur */
    public function __invoke(?string $mois = null): ChiffresBu
    {
        $aujourdhui = new \DateTimeImmutable($this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $dernier = $this->dernierMois($mois, $aujourdhui);
        $donnees = $this->lecture->chiffres($this->periodes($dernier, $aujourdhui));
        $repli = null;
        if (null === $mois && null === $donnees[self::MOIS_DE_TENDANCE - 1]->joursFacturables) {
            // Le 1er du mois (ou avant le premier import de temps), le mois courant est vide : on présente le dernier mois qui a des temps, et on le dit.
            $dernierAvecTemps = $this->dernierMoisAvecTemps($donnees);
            if (null !== $dernierAvecTemps) {
                $repli = $donnees[self::MOIS_DE_TENDANCE - 1]->periode->cle();
                $donnees = $this->lecture->chiffres($this->periodes($dernierAvecTemps, $aujourdhui));
            }
        }
        $courant = $donnees[self::MOIS_DE_TENDANCE - 1];
        $cibles = $this->cibles->cibles();
        $fraicheurs = $this->lecture->fraicheurs();
        $raison = $this->masquage->raison($courant->personnes);

        return new ChiffresBu(
            $courant->periode->cle(),
            $courant->periode->fin,
            $courant->periode->joursOuvres,
            $courant->periode->joursOuvresDuMois,
            $courant->effectif(),
            array_map(fn(Indicateur $i): ChiffreBu => $this->chiffre($i, $donnees, $cibles, $fraicheurs[$i->source()] ?? null, $i->revelerCout() ? $raison : null), $this->indicateurs->tous()),
            $repli,
        );
    }

    /** @param list<MoisChiffres> $donnees du plus ancien au mois courant */
    private function dernierMoisAvecTemps(array $donnees): ?\DateTimeImmutable
    {
        foreach (array_reverse($donnees) as $mois) {
            if (null !== $mois->joursFacturables) {
                return $mois->periode->debut;
            }
        }

        return null;
    }

    /**
     * @param list<MoisChiffres> $donnees
     */
    private function chiffre(Indicateur $indicateur, array $donnees, CiblesBu $cibles, ?\DateTimeImmutable $fraicheur, ?string $masque): ChiffreBu
    {
        [$min, $max] = $indicateur->cible($cibles);
        $valeur = null === $masque ? $indicateur->valeur($donnees[self::MOIS_DE_TENDANCE - 1]) : null;
        $tendance = array_map(static fn(MoisChiffres $m): PointChiffre => new PointChiffre($m->periode->cle(), null === $masque ? $indicateur->valeur($m) : null), $donnees);

        return new ChiffreBu(
            $indicateur->code(),
            $indicateur->libelle(),
            $indicateur->unite(),
            $indicateur->formule(),
            $valeur,
            $min,
            $max,
            null === $valeur ? null : NiveauCible::evaluer($valeur, $min, $max),
            $masque,
            $fraicheur,
            $tendance,
            null === $masque ? $indicateur->operandes($donnees[self::MOIS_DE_TENDANCE - 1]) : [],
            null === $masque ? $indicateur->sousLigne($donnees[self::MOIS_DE_TENDANCE - 1]) : null,
        );
    }

    private function dernierMois(?string $mois, \DateTimeImmutable $aujourdhui): \DateTimeImmutable
    {
        if (null === $mois) {
            return $aujourdhui->modify('first day of this month');
        }
        if (1 !== preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mois)) {
            throw new \InvalidArgumentException('Le mois s\'écrit AAAA-MM (par exemple 2026-12).');
        }
        $premier = new \DateTimeImmutable($mois . '-01');
        if ($premier > $aujourdhui) {
            throw new \InvalidArgumentException('Le mois demandé ne peut pas être dans le futur.');
        }

        return $premier;
    }

    /** @return list<Periode> du plus ancien au mois demandé */
    private function periodes(\DateTimeImmutable $dernier, \DateTimeImmutable $aujourdhui): array
    {
        return array_map(
            static fn(int $recul): Periode => Periode::mois($dernier->modify(\sprintf('-%d months', $recul)), $aujourdhui),
            range(self::MOIS_DE_TENDANCE - 1, 0),
        );
    }
}
