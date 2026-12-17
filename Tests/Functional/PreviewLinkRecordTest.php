<?php

declare(strict_types=1);

namespace Aricura\AuthorizedPreview\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class PreviewLinkRecordTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['aricura/typo3-authorized-preview'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->setUpBackendUser(1));
    }

    #[Test]
    public function linkIsCreatedAsInlineChildOfPage(): void
    {
        $this->createLink(3, ['description' => 'Client review']);

        $link = $this->getLinks(3)[0] ?? null;
        self::assertIsArray($link);
        self::assertSame(3, (int)$link['pid']);
        self::assertSame('Client review', $link['description']);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function createLink(int $pageId, array $fields): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start(
            [
                'tx_authorizedpreview_links' => ['NEW1' => ['pid' => $pageId, ...$fields]],
                'pages' => [$pageId => ['tx_authorizedpreview_links' => 'NEW1']],
            ],
            [],
        );
        $dataHandler->process_datamap();
        self::assertSame([], $dataHandler->errorLog);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getLinks(int $pageId): array
    {
        return $this->getConnectionPool()
            ->getConnectionForTable('tx_authorizedpreview_links')
            ->select(['*'], 'tx_authorizedpreview_links', ['page' => $pageId])
            ->fetchAllAssociative();
    }
}
