<?php

declare(strict_types=1);

// Story: US-016

namespace App\Integration\Infrastructure\Messenger;

use App\Integration\Domain\EchecsTraitement;
use App\Integration\Domain\EchecTraitement;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\ErrorDetailsStamp;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Component\Messenger\Transport\Receiver\ListableReceiverInterface;

/**
 * Lit la file `failed` de Messenger. shortcut : les 50 plus récents seulement, sans pagination ; à paginer si les échecs s'accumulent.
 * Le motif ne reprend que le type de l'exception, jamais son message (qui peut citer des données).
 */
#[AsAlias(EchecsTraitement::class)]
final readonly class MessengerEchecsTraitement implements EchecsTraitement
{
    private const int MAX = 50;

    public function __construct(
        #[Autowire(service: 'messenger.transport.failed')]
        private ListableReceiverInterface $file,
        private Connection $connexion,
    ) {}

    public function tous(): array
    {
        $enveloppes = array_values([...$this->file->all(self::MAX)]);
        $projets = $this->nomsDesProjets($enveloppes);
        $echecs = [];
        foreach ($enveloppes as $enveloppe) {
            $message = $enveloppe->getMessage();
            $projetId = property_exists($message, 'projetId') && \is_string($message->projetId) ? $message->projetId : null;
            $echecs[] = new EchecTraitement(
                \is_scalar($id = $enveloppe->last(TransportMessageIdStamp::class)?->getId()) ? (string) $id : '',
                (new \ReflectionClass($message))->getShortName(),
                $projetId,
                null === $projetId ? null : ($projets[$projetId] ?? null),
                self::date($enveloppe),
                self::motif($enveloppe),
            );
        }

        return $echecs;
    }

    /** Date du dernier réessai, donc de l'échec définitif. */
    private static function date(Envelope $enveloppe): ?\DateTimeImmutable
    {
        $date = $enveloppe->last(RedeliveryStamp::class)?->getRedeliveredAt();

        return null === $date ? null : \DateTimeImmutable::createFromInterface($date);
    }

    private static function motif(Envelope $enveloppe): string
    {
        $classe = $enveloppe->last(ErrorDetailsStamp::class)?->getExceptionClass();

        return null === $classe ? 'Erreur technique.' : \sprintf('Erreur technique (%s).', substr(strrchr('\\' . $classe, '\\') ?: $classe, 1));
    }

    /**
     * @param list<Envelope> $enveloppes
     *
     * @return array<string, string>
     */
    private function nomsDesProjets(array $enveloppes): array
    {
        $ids = [];
        foreach ($enveloppes as $enveloppe) {
            $message = $enveloppe->getMessage();
            property_exists($message, 'projetId') && \is_string($message->projetId) && preg_match('/^[0-9a-f-]{36}$/', $message->projetId) && $ids[] = $message->projetId;
        }
        if ([] === $ids) {
            return [];
        }

        /** @var array<string, string> */
        return $this->connexion->fetchAllKeyValue('SELECT id, nom FROM projet WHERE id IN (:ids)', ['ids' => $ids], ['ids' => ArrayParameterType::STRING]);
    }
}
