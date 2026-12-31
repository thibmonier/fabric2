<?php

declare(strict_types=1);

// Story: US-043

namespace App\Integration\Infrastructure\Float;

use App\Shared\Domain\EtatSonde;
use App\Shared\Domain\ResultatSonde;
use App\Shared\Domain\SondeConnecteur;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Un seul GET d'une allocation, par le client GET seulement : teste le jeton sans activer l'import réel (FLOAT_ACTIF).
 * Le jeton ne part que dans l'en-tête Authorization ; ni lui ni le corps de la réponse ne sont repris dans le résultat.
 */
final readonly class SondeFloat implements SondeConnecteur
{
    public function __construct(
        #[Autowire(service: ClientGetSeulement::class)]
        private HttpClientInterface $client,
        #[Autowire('%env(string:default::FLOAT_API_TOKEN)%')]
        #[\SensitiveParameter]
        private string $jeton,
        #[Autowire('%env(string:default::FLOAT_API_CONTACT)%')]
        private string $contact,
    ) {}

    public function nom(): string
    {
        return 'Float';
    }

    public function sonder(): ResultatSonde
    {
        if ('' === trim($this->jeton) || '' === trim($this->contact)) {
            return new ResultatSonde(EtatSonde::NonConfigure, null, 0);
        }

        $debut = hrtime(true);
        try {
            $statut = $this->client->request('GET', 'allocations', [
                'query' => ['page' => 1, 'per-page' => 1],
                'headers' => ['Authorization' => 'Bearer ' . trim($this->jeton), 'User-Agent' => \sprintf('fabric2 (%s)', trim($this->contact)), 'Accept' => 'application/json'],
            ])->getStatusCode();
        } catch (ExceptionInterface) {
            return new ResultatSonde(EtatSonde::Injoignable, null, self::duree($debut));
        }

        return new ResultatSonde(self::etat($statut), $statut < 200 || $statut >= 300 ? $statut : null, self::duree($debut));
    }

    private static function etat(int $statut): EtatSonde
    {
        return match (true) {
            $statut >= 200 && $statut < 300 => EtatSonde::Joignable,
            401 === $statut, 403 === $statut => EtatSonde::Refuse,
            default => EtatSonde::Injoignable,
        };
    }

    private static function duree(int|float $debut): int
    {
        return (int) ((hrtime(true) - $debut) / 1_000_000);
    }
}
