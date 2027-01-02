<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Scheduler;

use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\PurgerFichiersImports;
use App\Integration\Infrastructure\Scheduler\PlanningImports;
use PHPUnit\Framework\TestCase;

// US-024 : import Float chaque jour à 06:00, heure de Paris (décision du PO).
final class PlanningImportsTest extends TestCase
{
    public function testLImportFloatEstPlanifieChaqueJourASixHeuresHeureDeParis(): void
    {
        $messages = (new PlanningImports())->getSchedule()->getRecurringMessages();

        self::assertCount(2, $messages);
        $paris = new \DateTimeZone('Europe/Paris');
        $prochain = $messages[0]->getTrigger()->getNextRunDate(new \DateTimeImmutable('2027-01-04 00:30', $paris));
        self::assertEquals(new \DateTimeImmutable('2027-01-04 06:00', $paris), $prochain);
        $suivant = $messages[0]->getTrigger()->getNextRunDate(new \DateTimeImmutable('2027-01-04 06:00', $paris));
        self::assertEquals(new \DateTimeImmutable('2027-01-05 06:00', $paris), $suivant);
        // Changement d'heure (28/03/2027) : l'heure locale reste 06:00.
        $heureEte = $messages[0]->getTrigger()->getNextRunDate(new \DateTimeImmutable('2027-03-27 07:00', $paris));
        self::assertEquals(new \DateTimeImmutable('2027-03-28 06:00', $paris), $heureEte);
        $contexte = new \Symfony\Component\Scheduler\Generator\MessageContext('default', 'id', $messages[0]->getTrigger(), new \DateTimeImmutable());
        self::assertInstanceOf(LancerImportFloat::class, iterator_to_array($messages[0]->getMessages($contexte), false)[0]);
    }

    // Audit sécurité s9 : le fichier brut conservé pour le rejeu est supprimé 7 jours après le dépôt, par une purge horaire.
    public function testLesFichiersBrutsSontPurgesChaqueHeure(): void
    {
        $purge = (new PlanningImports())->getSchedule()->getRecurringMessages()[1];

        $premier = $purge->getTrigger()->getNextRunDate(new \DateTimeImmutable('2027-01-04 00:30'));
        self::assertNotNull($premier);
        $suivant = $purge->getTrigger()->getNextRunDate($premier);
        self::assertNotNull($suivant);
        self::assertSame(3600, $suivant->getTimestamp() - $premier->getTimestamp());
        $contexte = new \Symfony\Component\Scheduler\Generator\MessageContext('default', 'id', $purge->getTrigger(), new \DateTimeImmutable());
        self::assertInstanceOf(PurgerFichiersImports::class, iterator_to_array($purge->getMessages($contexte), false)[0]);
    }

    // Technique 7 : aux deux changements d'heure (28/03/2027 et 31/10/2027), 06:00 reste 06:00 à Paris, chaque jour.
    /** @return iterable<string, array{string, string}> */
    public static function jours(): iterable
    {
        foreach (['2027-03-26', '2027-03-27', '2027-03-28', '2027-03-29', '2027-10-29', '2027-10-30', '2027-10-31', '2027-11-01'] as $jour) {
            yield $jour => [$jour, (new \DateTimeImmutable($jour))->modify('+1 day')->format('Y-m-d')];
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('jours')]
    public function testSixHeuresResteSixHeuresLocalesAuxChangementsDHeure(string $jour, string $lendemain): void
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $declencheur = (new PlanningImports())->getSchedule()->getRecurringMessages()[0]->getTrigger();

        $prochain = $declencheur->getNextRunDate(new \DateTimeImmutable($jour . ' 06:00', $paris));

        self::assertNotNull($prochain);
        self::assertSame($lendemain . ' 06:00', $prochain->setTimezone($paris)->format('Y-m-d H:i'));
    }
}
