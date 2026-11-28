<?php declare(strict_types=1);

namespace Yireo\CategoryExtended\Test\Integration\Block;

use DOMDocument;
use DOMXPath;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Theme\Block\Html\Topmenu;
use PHPUnit\Framework\TestCase;
use Yireo\CategoryExtended\Model\CategoryExtended;
use Yireo\CategoryExtended\Test\Integration\Fixture\CreateCategoryExtendedFixtures;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class TopmenuTest extends TestCase
{
    use CreateCategoryExtendedFixtures;

    public function testMenuLinksPointToExtendedTargets(): void
    {
        $page = $this->createCmsPage('ce-menu-page');
        $inactivePage = $this->createCmsPage('ce-menu-inactive-page', false);
        $this->createCategory('CE Menu CMS', CategoryExtended::DM_CMS_PAGE, ['cms_page' => $page->getId()]);
        $inactiveCategory = $this->createCategory('CE Menu Inactive', CategoryExtended::DM_CMS_PAGE, [
            'cms_page' => $inactivePage->getId(),
        ]);
        $this->createCategory('CE Menu Absolute', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => 'https://example.com/menu',
        ]);
        $this->createCategory('CE Menu Relative', CategoryExtended::DM_CUSTOM_URL, [
            'custom_url' => '/about-us.html?foo=bar',
        ]);
        $regularCategory = $this->createCategory('CE Menu Regular');

        $html = $this->getMenuHtml();
        $baseUrl = $this->getStoreBaseUrl();

        $this->assertSame($baseUrl . 'ce-menu-page', $this->getHref($html, 'CE Menu CMS'));
        $this->assertSame('https://example.com/menu', $this->getHref($html, 'CE Menu Absolute'));
        $this->assertSame($baseUrl . 'about-us.html?foo=bar', $this->getHref($html, 'CE Menu Relative'));
        $this->assertStringContainsString((string)$inactiveCategory->getUrlKey(), $this->getHref($html, 'CE Menu Inactive'));
        $this->assertStringContainsString((string)$regularCategory->getUrlKey(), $this->getHref($html, 'CE Menu Regular'));
    }

    public function testUnsafeStoredCustomUrlIsNotRenderedInMenu(): void
    {
        $category = $this->createCategory('CE Menu Unsafe', CategoryExtended::DM_CUSTOM_URL);
        $this->storeCustomUrlWithoutValidation($category, 'https://evil.example/" onmouseover="alert(1)');

        $html = $this->getMenuHtml();

        $this->assertStringNotContainsString('onmouseover', $html);
        $this->assertStringNotContainsString('evil.example', $html);
        $this->assertStringContainsString((string)$category->getUrlKey(), $this->getHref($html, 'CE Menu Unsafe'));
    }

    private function getMenuHtml(): string
    {
        /** @var Topmenu $block */
        $block = Bootstrap::getObjectManager()->get(LayoutInterface::class)->createBlock(Topmenu::class);

        return $block->getHtml('level-top', 'submenu', 0);
    }

    private function getHref(string $html, string $categoryName): string
    {
        $document = new DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8"><nav>' . $html . '</nav>', LIBXML_NOERROR);
        $links = (new DOMXPath($document))->query('//a[normalize-space(.)="' . $categoryName . '"]');
        $this->assertSame(1, $links->length, 'Menu link of category "' . $categoryName . '"');

        return (string)$links->item(0)->getAttribute('href');
    }
}
