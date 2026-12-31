<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application\ChiffresBu;

use App\Acces\Domain\Role;
use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Periode;
use App\Statistiques\Domain\ProjetCarnet;
use App\Statistiques\Domain\ProjetValorise;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Presentation\Web\ChiffreBuVue;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ChiffresBuEnMemoire;
use App\Tests\Support\Statistiques\CiblesBuEnMemoire;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * US-049 (TASK-319) : filet de la refactorisation OCP. Chaque indicateur, dans chaque état (complet, masqué, sans donnée, sous la cible, au-dessus, sur-staffé),
 * est figé avec ce que le handler en renvoie ET ce que l'écran en affiche (ChiffreBuVue). Les valeurs attendues sont dans caracterisation.json,
 * produites par le code d'avant la refactorisation : elles ne changent pas avec elle.
 */
final class ChiffresBuCaracterisationTest extends TestCase
{
    private const array SOURCES = ['tace' => 'temps', 'intercontrat' => 'affectations', 'conges' => 'absences', 'ca_produit' => 'temps', 'marge' => 'temps', 'tjm_realise' => 'temps', 'carnet' => 'temps', 'facturation' => 'echeances'];

    /** @return iterable<string, array{string}> */
    public static function etats(): iterable
    {
        foreach (['complet', 'masque', 'sans_donnee', 'sous_la_cible', 'au_dessus', 'sur_staffe', 'sans_tarif'] as $etat) {
            yield $etat => [$etat];
        }
    }

    #[DataProvider('etats')]
    public function testChaqueIndicateurRestePourChaqueEtat(string $etat): void
    {
        $attendu = json_decode((string) file_get_contents(__DIR__ . '/caracterisation.json'), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($attendu);

        self::assertSame($attendu[$etat] ?? null, self::normaliser($this->observer($etat)));
    }

    /** @return array<string, mixed> */
    public function observer(string $etat): array
    {
        $lecture = new ChiffresBuEnMemoire();
        $lecture->fraicheurs = ['temps' => new \DateTimeImmutable('2026-12-20T06:00:00+01:00'), 'echeances' => null, 'affectations' => new \DateTimeImmutable('2026-12-21T06:00:00+01:00')];
        if ('sans_donnee' !== $etat) {
            $lecture->declarer('2026-12', $this->mois($etat))->declarer('2026-11', $this->mois('complet', '2026-11', '150'));
        }
        $role = 'masque' === $etat ? Role::Administrateur : Role::Directeur;
        $handler = new ChiffresBuHandler($lecture, CiblesBuEnMemoire::parDefaut(), new MasquageEnMemoire($role), new HorlogeFixe());
        $chiffres = $handler();
        $aDate = $chiffres->joursOuvresEcoules < $chiffres->joursOuvresDuMois;

        return [
            'mois' => $chiffres->mois, 'fin' => $chiffres->fin->format('Y-m-d'), 'ecoules' => $chiffres->joursOuvresEcoules, 'duMois' => $chiffres->joursOuvresDuMois, 'effectif' => $chiffres->effectif,
            'chiffres' => array_map(static fn(ChiffreBu $c): array => self::chiffre($c, $aDate), $chiffres->chiffres),
        ];
    }

    /** @return array<string, mixed> */
    private static function chiffre(ChiffreBu $c, bool $aDate): array
    {
        $vue = new ChiffreBuVue($c, self::SOURCES[$c->code], $aDate);

        return [
            'code' => $c->code, 'libelle' => $c->libelle, 'unite' => $c->unite, 'formule' => $c->formule,
            'valeur' => $c->valeur?->enTexte(), 'cibleMin' => $c->cibleMin?->enTexte(), 'cibleMax' => $c->cibleMax?->enTexte(), 'niveau' => $c->niveau?->value,
            'masque' => $c->masque, 'fraicheur' => $c->fraicheur?->format('c'), 'disponible' => $c->disponible(),
            'tendance' => array_map(static fn($p): array => [$p->mois, $p->valeur?->enTexte()], $c->tendance),
            'operandes' => array_map(static fn($o): array => [$o->libelle, $o->valeur?->enTexte(), $o->unite], $c->operandes),
            'vue' => [
                'description' => $vue->description(), 'source' => $vue->sourceLibelle(), 'systeme' => $vue->systeme(), 'valeur' => $vue->valeur(), 'nombre' => $vue->nombre(),
                'uniteAffichee' => $vue->uniteAffichee(), 'indisponible' => $vue->indisponible(), 'badge' => $vue->badge(), 'note' => $vue->note(), 'cible' => $vue->cible(),
                'niveau' => $vue->niveau(), 'etat' => $vue->etat(), 'precision' => $vue->precision(), 'unite' => $vue->unite(), 'aUneTendance' => $vue->aUneTendance(),
                'moisCourant' => $vue->moisCourant(), 'categories' => $vue->categories(), 'libellesMois' => $vue->libellesMois(), 'series' => $vue->series(),
                'operandes' => array_map($vue->operande(...), $c->operandes),
            ],
        ];
    }

    /** Le JSON ne distingue pas 0.0 de 0 : on compare ce que le fichier peut dire. */
    private static function normaliser(mixed $valeur): mixed
    {
        return json_decode((string) json_encode($valeur, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }

    private function mois(string $etat, string $cle = '2026-12', string $facturables = '164'): MoisChiffres
    {
        $periode = Periode::mois(new \DateTimeImmutable($cle . '-01'), new \DateTimeImmutable('2026-12-28'));
        $ca = 'au_dessus' === $etat ? '400000' : '260000';
        $cout = 'sans_tarif' === $etat ? null : Quantite::depuis('156000');
        $facturables = 'sous_la_cible' === $etat ? '160' : $facturables;

        return new MoisChiffres(
            $periode,
            Quantite::depuis($facturables),
            Quantite::depuis('200'),
            Quantite::depuis('20'),
            Quantite::depuis('sur_staffe' === $etat ? '230' : '170'),
            Quantite::depuis('200'),
            10,
            [new ProjetValorise(Quantite::depuis($ca), Quantite::depuis('400'), Quantite::depuis('400'), $cout)],
            [new ProjetCarnet(Quantite::depuis('100000'), Quantite::depuis('70'), Quantite::depuis('30')), new ProjetCarnet(Quantite::depuis('50000'), Quantite::depuis('10'), null)],
            Quantite::depuis('12000'),
        );
    }
}
