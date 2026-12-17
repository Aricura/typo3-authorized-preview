<?php

declare(strict_types=1);

namespace Aricura\AuthorizedPreview\Hooks;

use Aricura\AuthorizedPreview\Domain\Repository\PreviewLinkRepository;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;

/**
 * Gives every new or copied preview link its own random token, and new links a default expiry date.
 */
#[Autoconfigure(public: true)]
final readonly class PreviewLinkTokenHook
{
    private const DEFAULT_LIFETIME = 7 * 86400;

    public function __construct(
        private Context $context,
        private ConnectionPool $connectionPool,
    ) {}

    /**
     * @param array<string, mixed> $fieldArray
     */
    public function processDatamap_postProcessFieldArray(string $status, string $table, int|string $id, array &$fieldArray, DataHandler $dataHandler): void
    {
        if ($table !== PreviewLinkRepository::TABLE) {
            return;
        }

        if ('new' !== $status) {
            // The token is never changed after creation, a new link is created instead.
            unset($fieldArray['token']);

            return;
        }

        $fieldArray['token'] = $this->createToken();

        if (0 === (int) ($fieldArray['endtime'] ?? 0)) {
            $fieldArray['endtime'] = $this->context->getPropertyFromAspect('date', 'timestamp') + self::DEFAULT_LIFETIME;
        }
    }

    /**
     * Copying a page copies its links without the datamap hook above, so they get a new token here.
     */
    public function processCmdmap_postProcess(string $command, string $table, int|string $id, mixed $value, DataHandler $dataHandler): void
    {
        if ('copy' !== $command) {
            return;
        }

        $connection = $this->connectionPool->getConnectionForTable(PreviewLinkRepository::TABLE);

        foreach ($dataHandler->copyMappingArray[PreviewLinkRepository::TABLE] ?? [] as $newUid) {
            $connection->update(PreviewLinkRepository::TABLE, ['token' => $this->createToken()], ['uid' => (int)$newUid]);
        }
    }

    private function createToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}
