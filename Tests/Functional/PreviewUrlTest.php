<?php

declare(strict_types=1);

namespace Aricura\AuthorizedPreview\Tests\Functional;

use Aricura\AuthorizedPreview\Service\PreviewUriBuilder;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Form\NodeFactory;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class PreviewUrlTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['aricura/typo3-authorized-preview'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->setUpBackendUser(1));
        $this->get(SiteWriter::class)->createNewBasicSite('main', 1, 'https://example.com/');
    }

    #[Test]
    public function urlOfHiddenPageContainsToken(): void
    {
        self::assertSame(
            'https://example.com/hidden?authorized_preview=abc-123',
            (string)$this->get(PreviewUriBuilder::class)->build(3, 'abc-123'),
        );
    }

    #[Test]
    public function urlIsNullForPageWithoutSite(): void
    {
        self::assertNull($this->get(PreviewUriBuilder::class)->build(999, 'abc-123'));
    }

    #[Test]
    public function formElementShowsUrlWithCopyButton(): void
    {
        $result = $this->renderElement('abc-123');

        self::assertStringContainsString('value="https://example.com/hidden?authorized_preview=abc-123"', $result['html']);
        self::assertStringContainsString('<typo3-copy-to-clipboard', $result['html']);
    }

    #[Test]
    public function formElementOfUnsavedLinkHasNoCopyButton(): void
    {
        $result = $this->renderElement('');

        self::assertStringContainsString('value=""', $result['html']);
        self::assertStringNotContainsString('<typo3-copy-to-clipboard', $result['html']);
    }

    /**
     * @return array<string, mixed>
     */
    private function renderElement(string $token): array
    {
        return $this->get(NodeFactory::class)->create([
            'renderType' => 'authorizedPreviewUrl',
            'tableName' => 'tx_authorizedpreview_links',
            'fieldName' => 'token',
            'databaseRow' => ['uid' => 1, 'pid' => 3],
            'parameterArray' => [
                'itemFormElValue' => $token,
                'fieldConf' => $GLOBALS['TCA']['tx_authorizedpreview_links']['columns']['token'],
            ],
        ])->render();
    }
}
