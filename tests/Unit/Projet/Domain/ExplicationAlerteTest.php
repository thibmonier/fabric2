<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\ExplicationAlerte;
use App\Projet\Domain\NiveauAlerte;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-017 CA-2 : l'alerte dit sa règle, sa valeur, son seuil et le lien vers l'action.
final class ExplicationAlerteTest extends TestCase
{
    /** @return iterable<string, array{string, NiveauAlerte, string, string, string, string, string, string, string}> */
    public static function cas(): iterable
    {
        yield 'dérive critique' => ['derive_budget', NiveauAlerte::Rouge, '12.50', '10.00', 'pct', 'Dérive du budget', '+12,50 %', 'Critique à 10 %', 'reste_a_faire'];
        yield 'dérive à surveiller' => ['derive_budget', NiveauAlerte::Orange, '5.56', '5.00', 'pct', 'Dérive du budget', '+5,56 %', 'À surveiller à 5 %', 'projet'];
        yield 'consommé au-delà du budget' => ['consomme_superieur_budget', NiveauAlerte::Rouge, '321.50', '320.00', 'jours', 'Consommé au-delà du budget', '321,50 j', 'Budget révisé : 320,00 j', 'reste_a_faire'];
        yield 'échéance non facturée' => ['echeance_non_facturee', NiveauAlerte::Orange, '8.00', '5.00', 'jours', 'Échéance non facturée', '8 jours de retard', 'À surveiller à 5 jours de retard', 'echeancier'];
        yield 'point manquant' => ['point_hebdo_manquant', NiveauAlerte::Orange, '3.00', '3.00', 'jours', 'Point hebdomadaire manquant', '3 jours après le lundi', 'À surveiller à 3 jours après le lundi', 'point_hebdo'];
        yield 'reste à faire ancien' => ['reste_a_faire_ancien', NiveauAlerte::Rouge, '30.00', '28.00', 'jours', 'Reste à faire non actualisé', '30 jours sans saisie', 'Critique à 28 jours', 'reste_a_faire'];
    }

    #[DataProvider('cas')]
    public function testLExplicationDitLaRegleLaValeurLeSeuilEtLAction(string $regle, NiveauAlerte $niveau, string $valeur, string $seuil, string $unite, string $libelle, string $valeurTexte, string $seuilTexte, string $action): void
    {
        $explication = ExplicationAlerte::depuis($this->alerte($regle, $niveau, $valeur, $seuil, $unite));

        self::assertSame($libelle, $explication->regle);
        self::assertSame($valeurTexte, $explication->valeur);
        self::assertSame($seuilTexte, $explication->seuil);
        self::assertSame($action, $explication->action);
        self::assertNotSame('', $explication->actionLibelle);
        self::assertNotSame('', $explication->description);
    }

    public function testLeRouleEstLEffetDUneAlerteCritique(): void
    {
        self::assertStringContainsString('rouge', ExplicationAlerte::depuis($this->alerte('derive_budget', NiveauAlerte::Rouge, '12.50', '10.00', 'pct'))->effet);
        self::assertStringContainsString('à surveiller', ExplicationAlerte::depuis($this->alerte('derive_budget', NiveauAlerte::Orange, '6.00', '5.00', 'pct'))->effet);
    }

    public function testUneRegleInconnueResteExplicableSansErreur(): void
    {
        $explication = ExplicationAlerte::depuis($this->alerte('regle_future', NiveauAlerte::Orange, '1.00', '1.00', 'jours'));

        self::assertSame('regle_future', $explication->regle);
        self::assertSame('projet', $explication->action);
    }

    /** @return iterable<string, array{?string, ?string}> */
    public static function phrases(): iterable
    {
        yield 'virgule et centièmes nuls' => ['Atterrissage à 360,00 j pour 320,00 j de budget révisé.', 'Atterrissage à 360 j pour 320 j de budget révisé.'];
        yield 'point décimal stocké par le moteur' => ['Atterrissage à 360.00 j pour 320.00 j de budget révisé.', 'Atterrissage à 360 j pour 320 j de budget révisé.'];
        yield 'euros ronds avec milliers' => ['Échéance « Recette » de 14 400,00 € à facturer depuis 8 jours.', 'Échéance « Recette » de 14 400 € à facturer depuis 8 jours.'];
        yield 'centièmes non nuls conservés' => ['Consommé de 321.50 j pour 320,25 j de budget révisé.', 'Consommé de 321,50 j pour 320,25 j de budget révisé.'];
        yield 'aucun détail' => [null, null];
    }

    #[DataProvider('phrases')]
    public function testLaPhraseDExplicationSeLitSansCentiemesInutiles(?string $detail, ?string $attendu): void
    {
        $alerte = $this->alerte('derive_budget', NiveauAlerte::Rouge, '12.50', '10.00', 'pct', $detail);

        self::assertSame($attendu, ExplicationAlerte::depuis($alerte)->phrase);
    }

    private function alerte(string $regle, NiveauAlerte $niveau, string $valeur, string $seuil, string $unite, ?string $detail = 'Atterrissage à 360,00 j pour 320,00 j de budget révisé.'): AlerteVue
    {
        return new AlerteVue('a1', 'p1', 'Portail adhérents', 'Mutuelle Armor', 'camille-cp', $regle, $niveau, $valeur, $seuil, $unite, $detail, new \DateTimeImmutable('2027-01-04T09:00:00+01:00'), null);
    }
}
