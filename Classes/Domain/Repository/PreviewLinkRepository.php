<?php

declare(strict_types=1);

namespace Aricura\AuthorizedPreview\Domain\Repository;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;

final readonly class PreviewLinkRepository
{
    public const TABLE = 'tx_authorizedpreview_links';

    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    /**
     * Checks for a live, active and not expired link of the page with this token.
     */
    public function isValidToken(#[\SensitiveParameter] string $token, int $pageId): bool
    {
        if ('' === $token) {
            return false;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        // Default restrictions cover deleted, hidden, starttime and endtime.
        $queryBuilder->getRestrictions()->add(new WorkspaceRestriction());
        $tokens = $queryBuilder
            ->select('token')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('page', $queryBuilder->createNamedParameter($pageId, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchFirstColumn();

        foreach ($tokens as $validToken) {
            if (hash_equals((string) $validToken, $token)) {
                return true;
            }
        }

        return false;
    }
}
