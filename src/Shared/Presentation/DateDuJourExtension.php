<?php

declare(strict_types=1);

// Story: US-017, US-018

namespace App\Shared\Presentation;

use App\Shared\Domain\Horloge;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** `date_du_jour()` : « Lundi 18 janvier 2027 · semaine 3 », le sous-titre des accueils (date de Paris, semaine ISO, horloge injectée). */
final class DateDuJourExtension extends AbstractExtension
{
    private const array JOURS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
    private const array MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    public function __construct(private readonly Horloge $horloge) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('date_du_jour', $this->dateDuJour(...))];
    }

    public function dateDuJour(): string
    {
        $jour = $this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'));
        $numero = (int) $jour->format('j');

        return \sprintf(
            '%s %s %s %s · semaine %d',
            self::JOURS[(int) $jour->format('N') - 1],
            1 === $numero ? '1er' : (string) $numero,
            self::MOIS[(int) $jour->format('n') - 1],
            $jour->format('Y'),
            (int) $jour->format('W'),
        );
    }
}
