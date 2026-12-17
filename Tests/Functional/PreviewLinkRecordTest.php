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

    #[Test]
    public function newLinkGetsRandomTokenAndDefaultExpiry(): void
    {
        $this->createLink(3, ['token' => 'chosen-by-editor']);
        $this->createLink(3, ['endtime' => 2000000000]);

        [$first, $second] = $this->getLinks(3);
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $first['token']);
        self::assertNotSame($first['token'], $second['token']);
        self::assertSame($GLOBALS['EXEC_TIME'] + 7 * 86400, (int)$first['endtime']);
        self::assertSame(2000000000, (int)$second['endtime']);
    }

    #[Test]
    public function tokenCannotBeChangedLater(): void
    {
        $this->createLink(3, []);
        $link = $this->getLinks(3)[0];

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start(['tx_authorizedpreview_links' => [$link['uid'] => ['token' => 'weak', 'description' => 'changed']]], []);
        $dataHandler->process_datamap();

        $updated = $this->getLinks(3)[0];
        self::assertSame($link['token'], $updated['token']);
        self::assertSame('changed', $updated['description']);
    }

    #[Test]
    public function copiedPageGetsNewToken(): void
    {
        $this->createLink(3, []);

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([], ['pages' => [3 => ['copy' => 1]]]);
        $dataHandler->process_cmdmap();
        $copiedPageId = (int)$dataHandler->copyMappingArray_merged['pages'][3];

        $original = $this->getLinks(3)[0];
        $copy = $this->getLinks($copiedPageId)[0];
        self::assertNotSame('', $copy['token']);
        self::assertNotSame($original['token'], $copy['token']);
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
