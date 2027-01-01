<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain;

use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\GraviteRisque;
use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueSuivi;
use App\Projet\Domain\StatutRisque;
use PHPUnit\Framework\TestCase;

// US-060 : un risque majeur (libellé, gravité, une action, un responsable, une échéance), au plus trois ouverts par projet.
final class RisqueTest extends TestCase
{
    public function testUnRisqueCompletEstDeclareOuvert(): void
    {
        $risque = $this->declarer('Dépendance à un prestataire', 'elevee', 'Sécuriser un second prestataire', 'Camille', '29/01/2027');

        self::assertSame(['Dépendance à un prestataire', GraviteRisque::Elevee, 'Sécuriser un second prestataire', 'Camille'], [$risque->libelle, $risque->gravite, $risque->action, $risque->responsable]);
        self::assertSame('2027-01-29', $risque->echeance->format('Y-m-d'));
        self::assertSame(StatutRisque::Ouvert, $risque->statut);
        self::assertNull($risque->closLe);
        self::assertSame('camille-cp', $risque->creePar);
    }

    public function testChaqueChampManquantAUnMessageEtTousSontRendusEnsemble(): void
    {
        $erreurs = $this->erreurs('', '', ' ', '', '');

        self::assertSame(['libelle', 'gravite', 'action', 'responsable', 'echeance'], array_keys($erreurs));
        self::assertSame('Choisissez faible, moyenne ou élevée.', $erreurs['gravite']);
        self::assertSame('Date attendue au format jj/mm/aaaa.', $erreurs['echeance']);
    }

    public function testUneGraviteOuUneDateInvalideSontRefusees(): void
    {
        self::assertSame(['gravite'], array_keys($this->erreurs('Risque', 'critique', 'Agir', 'Camille', '29/01/2027')));
        self::assertSame(['echeance'], array_keys($this->erreurs('Risque', 'faible', 'Agir', 'Camille', '31/02/2027')));
    }

    public function testLesLongueursSontBornees(): void
    {
        self::assertSame(['libelle'], array_keys($this->erreurs(str_repeat('x', 201), 'faible', 'Agir', 'Camille', '29/01/2027')));
        self::assertSame(['action'], array_keys($this->erreurs('Risque', 'faible', str_repeat('x', 501), 'Camille', '29/01/2027')));
        self::assertSame(['responsable'], array_keys($this->erreurs('Risque', 'faible', 'Agir', str_repeat('x', 101), '29/01/2027')));
        $limite = $this->declarer(str_repeat('é', 200), 'faible', str_repeat('é', 500), str_repeat('é', 100), '29/01/2027');
        self::assertSame(200, mb_strlen($limite->libelle));
    }

    public function testModifierGardeIdentiteStatutEtAuteurEtRevalide(): void
    {
        $risque = $this->declarer('Risque', 'faible', 'Agir', 'Camille', '29/01/2027');

        $modifie = $risque->modifier('Autre', 'moyenne', 'Autre action', 'Alex', '05/02/2027');

        self::assertSame([$risque->id, $risque->projetId, $risque->creePar, StatutRisque::Ouvert], [$modifie->id, $modifie->projetId, $modifie->creePar, $modifie->statut]);
        self::assertSame(['Autre', GraviteRisque::Moyenne, 'Autre action', 'Alex', '2027-02-05'], [$modifie->libelle, $modifie->gravite, $modifie->action, $modifie->responsable, $modifie->echeance->format('Y-m-d')]);
        $this->expectException(ChampsInvalides::class);
        $risque->modifier('', 'moyenne', 'Autre action', 'Alex', '05/02/2027');
    }

    public function testUnRisqueCloNeSeModifiePlus(): void
    {
        $clos = $this->declarer('Risque', 'faible', 'Agir', 'Camille', '29/01/2027')->clore(new \DateTimeImmutable('2027-01-05T09:00:00+01:00'));

        try {
            $clos->modifier('Autre', 'faible', 'Agir', 'Camille', '29/01/2027');
            self::fail('Un risque clos ne se modifie pas.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['risque'], array_keys($erreur->erreurs));
        }
    }

    public function testCloreDateLaClotureEtEstIdempotent(): void
    {
        $risque = $this->declarer('Risque', 'faible', 'Agir', 'Camille', '29/01/2027');
        $le = new \DateTimeImmutable('2027-01-05T09:00:00+01:00');

        $clos = $risque->clore($le);

        self::assertSame(StatutRisque::Clos, $clos->statut);
        self::assertEquals($le, $clos->closLe);
        self::assertSame($clos, $clos->clore(new \DateTimeImmutable('2027-02-01T09:00:00+01:00')));
    }

    public function testLActionEstEchueLeLendemainDeLEcheanceSeulement(): void
    {
        $risque = $this->declarer('Risque', 'faible', 'Agir', 'Camille', '02/01/2027');

        self::assertFalse($risque->actionEchue(new \DateTimeImmutable('2027-01-01T23:59:00+01:00')));
        self::assertFalse($risque->actionEchue(new \DateTimeImmutable('2027-01-02T23:59:00+01:00')));
        self::assertTrue($risque->actionEchue(new \DateTimeImmutable('2027-01-03T00:00:00+01:00')));
    }

    public function testUnRisqueCloNEstJamaisEchu(): void
    {
        $clos = $this->declarer('Risque', 'faible', 'Agir', 'Camille', '02/01/2027')->clore(new \DateTimeImmutable('2027-01-02T09:00:00+01:00'));

        self::assertFalse($clos->actionEchue(new \DateTimeImmutable('2027-03-01T09:00:00+01:00')));
    }

    public function testLeSuiviDitLesJoursDeRetardOuRienSiLActionNEstPasEchue(): void
    {
        $risque = $this->declarer('Risque', 'faible', 'Agir', 'Camille', '02/01/2027');

        self::assertSame(3, RisqueSuivi::de($risque, new \DateTimeImmutable('2027-01-05T10:00:00+01:00'))->joursDeRetard);
        self::assertNull(RisqueSuivi::de($risque, new \DateTimeImmutable('2027-01-02T10:00:00+01:00'))->joursDeRetard);
        self::assertTrue(RisqueSuivi::de($risque, new \DateTimeImmutable('2027-01-05T10:00:00+01:00'))->estEchu());
        self::assertFalse(RisqueSuivi::de($risque, new \DateTimeImmutable('2027-01-02T10:00:00+01:00'))->estEchu());
    }

    /** @return array<string, string> */
    private function erreurs(string $libelle, string $gravite, string $action, string $responsable, string $echeance): array
    {
        try {
            $this->declarer($libelle, $gravite, $action, $responsable, $echeance);
        } catch (ChampsInvalides $erreur) {
            return $erreur->erreurs;
        }
        self::fail('La saisie doit être refusée.');
    }

    private function declarer(string $libelle, string $gravite, string $action, string $responsable, string $echeance): Risque
    {
        return Risque::declarer('0194f1c2-0010-7000-8000-000000000001', '0194f1c2-0001-7000-8000-000000000001', $libelle, $gravite, $action, $responsable, $echeance, 'camille-cp', new \DateTimeImmutable('2027-01-04T09:00:00+01:00'));
    }
}
