<?php

declare(strict_types=1);

namespace Aricura\AuthorizedPreview\Tests\Functional;

use Aricura\AuthorizedPreview\Domain\Repository\PreviewLinkRepository;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class GarbageCollectionTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['scheduler'];
    protected array $testExtensionsToLoad = ['aricura/typo3-authorized-preview'];

    #[Test]
    public function expiredLinksAreDeleted(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/frontend.csv');

        $task = new TableGarbageCollectionTask();
        $task->setTaskParameters(['selected_tables' => PreviewLinkRepository::TABLE]);
        self::assertTrue($task->execute());

        $remainingTokens = $this->getConnectionPool()
            ->getConnectionForTable(PreviewLinkRepository::TABLE)
            ->select(['token'], PreviewLinkRepository::TABLE)
            ->fetchFirstColumn();
        self::assertNotContains('expired-token', $remainingTokens);
        self::assertContains('valid-token-of-hidden-page', $remainingTokens);
    }
}
