<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\FloatIndisponible;
use App\Integration\Domain\JetonFloatRefuse;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client réel de l'API Float, lecture seule (client GET seulement) et URL de base fixée en configuration : aucune URL ne vient de l'utilisateur (SSRF).
 * Le jeton n'apparaît dans aucun message ni journal : seul l'en-tête Authorization le porte.
 */
final readonly class FloatHttpAffectations implements AffectationsFloat
{
    private const int PAR_PAGE = 200;
    // shortcut: garde-fou contre une pagination qui ne se termine pas, à relever si Float dépasse 20 000 allocations.
    private const int PAGES_MAX = 100;
    // Une page de 200 allocations pèse quelques dizaines de Ko : 5 Mo signalent une réponse anormale, lue entièrement en mémoire sinon.
    private const int OCTETS_MAX = 5 * 1024 * 1024;

    public function __construct(
        #[Autowire(service: ClientGetSeulement::class)]
        private HttpClientInterface $client,
        #[Autowire('%env(string:default::FLOAT_API_TOKEN)%')]
        private string $jeton,
        #[Autowire('%env(string:default::FLOAT_API_CONTACT)%')]
        private string $contact,
    ) {}

    public function allocations(): iterable
    {
        for ($page = 1; $page <= self::PAGES_MAX; ++$page) {
            [$allocations, $pages] = $this->page($page);
            yield from $allocations;
            // Fin : dernière page annoncée par Float, ou page incomplète si l'en-tête manque.
            if (null !== $pages ? $page >= $pages : \count($allocations) < self::PAR_PAGE) {
                return;
            }
        }

        // Plus de PAGES_MAX pages : mieux vaut échouer que livrer un import tronqué sans le dire.
        throw FloatIndisponible::tropDePages(self::PAGES_MAX);
    }

    /** @return array{list<\App\Integration\Domain\AllocationFloat>, int|null} */
    private function page(int $page): array
    {
        try {
            $reponse = $this->client->request('GET', 'allocations', [
                'query' => ['page' => $page, 'per-page' => self::PAR_PAGE],
                'headers' => ['Authorization' => 'Bearer ' . $this->jeton, 'User-Agent' => \sprintf('fabric2 (%s)', $this->contact), 'Accept' => 'application/json'],
                'on_progress' => static function (int $telecharge): void {
                    if ($telecharge > self::OCTETS_MAX) {
                        throw FloatIndisponible::reponseTropVolumineuse();
                    }
                },
            ]);
            $statut = $reponse->getStatusCode();
            if (401 === $statut) {
                throw JetonFloatRefuse::refuse();
            }
            if ($statut < 200 || $statut >= 300) {
                throw FloatIndisponible::statut($statut);
            }
            $total = $reponse->getHeaders(false)['x-pagination-page-count'][0] ?? null;

            return [AllocationsFloatJson::lire($reponse->getContent(false)), null === $total ? null : (int) $total];
        } catch (TransportExceptionInterface) {
            throw FloatIndisponible::injoignable();
        }
    }
}
