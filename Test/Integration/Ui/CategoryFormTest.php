<?php declare(strict_types=1);

namespace Yireo\CategoryExtended\Test\Integration\Ui;

use Magento\Catalog\Model\Category\DataProvider;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\CategoryExtended\Model\CategoryExtended;
use Yireo\CategoryExtended\Test\Integration\Fixture\CreateCategoryExtendedFixtures;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class CategoryFormTest extends TestCase
{
    use CreateCategoryExtendedFixtures;

    public function testCmsPageFieldListsCmsPages(): void
    {
        $page = $this->createCmsPage('ce-form-page');

        $config = $this->getFieldConfig('content', 'cms_page');
        $values = array_map('strval', array_column($config['options'], 'value'));

        $this->assertSame('', $values[0]);
        $this->assertSame('Please select a static page.', (string)$config['options'][0]['label']);
        $this->assertContains((string)$page->getId(), $values);
    }

    public function testCustomUrlFieldIsAddedToSearchEngineOptimization(): void
    {
        $config = $this->getFieldConfig('search_engine_optimization', 'custom_url');

        $this->assertSame('input', $config['formElement']);
        $this->assertSame('Custom URL', (string)$config['label']);
    }

    public function testDisplayModeFieldContainsExtendedDisplayModes(): void
    {
        $values = array_column($this->getFieldConfig('display_settings', 'display_mode')['options'], 'value');

        $this->assertContains(CategoryExtended::DM_CMS_PAGE, $values);
        $this->assertContains(CategoryExtended::DM_CUSTOM_URL, $values);
    }

    private function getFieldConfig(string $fieldset, string $field): array
    {
        /** @var DataProvider $dataProvider */
        $dataProvider = Bootstrap::getObjectManager()->create(DataProvider::class, [
            'name' => 'category_form_data_source',
            'primaryFieldName' => 'entity_id',
            'requestFieldName' => 'id',
        ]);

        $meta = $dataProvider->getMeta();
        $this->assertArrayHasKey($field, $meta[$fieldset]['children'] ?? [], 'Field ' . $field . ' in ' . $fieldset);

        return $meta[$fieldset]['children'][$field]['arguments']['data']['config'];
    }
}
