<?php

declare(strict_types=1);

namespace Aricura\AuthorizedPreview\Form\Element;

use Aricura\AuthorizedPreview\Service\PreviewUriBuilder;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\StringUtility;

/**
 * Shows the frontend URL of a preview link with a copy button, instead of the bare token.
 */
final class PreviewUrlElement extends AbstractFormElement
{
    public function __construct(
        private readonly IconFactory $iconFactory,
        private readonly PreviewUriBuilder $previewUriBuilder,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function render(): array
    {
        $resultArray = $this->initializeResultArray();
        $token = (string)$this->data['parameterArray']['itemFormElValue'];
        $pageId = (int)$this->data['databaseRow']['pid'];
        $fieldId = StringUtility::getUniqueId('formengine-preview-url-');

        $url = $token !== '' ? (string)$this->previewUriBuilder->build($pageId, $token) : '';
        $urlHtml = htmlspecialchars($url, ENT_QUOTES);

        $fieldInformationResult = $this->renderFieldInformation();
        $resultArray = $this->mergeChildReturnIntoExistingResult($resultArray, $fieldInformationResult, false);

        $element = '<input id="' . $fieldId . '" type="text" readonly="readonly" class="form-control disabled" value="' . $urlHtml . '" />';
        if ($url !== '') {
            $title = sprintf(
                $this->getLanguageService()->sL('LLL:EXT:backend/Resources/Private/Language/locallang_copytoclipboard.xlf:copyToClipboard.title'),
                $this->getLanguageService()->sL($this->data['parameterArray']['fieldConf']['label'] ?? ''),
            );
            $element = '
                <div class="input-group">
                    ' . $element . '
                    <typo3-copy-to-clipboard class="btn btn-default" title="' . htmlspecialchars($title, ENT_QUOTES) . '" text="' . $urlHtml . '">
                        ' . $this->iconFactory->getIcon('actions-clipboard', IconSize::SMALL) . '
                    </typo3-copy-to-clipboard>
                </div>';
            $resultArray['javaScriptModules'][] = JavaScriptModuleInstruction::create('@typo3/backend/copy-to-clipboard.js');
        }

        $resultArray['html'] = '
            ' . $this->renderLabel($fieldId) . '
            <div class="formengine-field-item t3js-formengine-field-item">
                ' . $fieldInformationResult['html'] . '
                <div class="form-control-wrap">
                    ' . $element . '
                </div>
            </div>';

        return $resultArray;
    }
}
