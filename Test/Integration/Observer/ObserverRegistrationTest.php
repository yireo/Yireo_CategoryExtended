<?php declare(strict_types=1);

namespace Yireo\CategoryExtended\Test\Integration\Observer;

use Magento\Framework\Event\ConfigInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\CategoryExtended\Observer\AddExtendedAttributesToCategoryCollectionBeforeLoad;
use Yireo\CategoryExtended\Observer\RedirectCategoryRequestIfDisplayModeIsCmsPage;
use Yireo\CategoryExtended\Observer\RedirectCategoryRequestIfDisplayModeIsCustomUrl;

class ObserverRegistrationTest extends TestCase
{
    private const OBSERVERS = [
        'catalog_controller_category_init_after' => [
            'Yireo_CategoryExtended::redirectCategoryRequestIfDisplayModeIsCmsPage'
                => RedirectCategoryRequestIfDisplayModeIsCmsPage::class,
            'Yireo_CategoryExtended::redirectCategoryRequestIfDisplayModeIsCustomUrl'
                => RedirectCategoryRequestIfDisplayModeIsCustomUrl::class,
        ],
        'catalog_category_collection_load_before' => [
            'Yireo_CategoryExtended::addExtendedAttributesToCategoryCollectionBeforeLoad'
                => AddExtendedAttributesToCategoryCollectionBeforeLoad::class,
        ],
    ];

    /**
     * @magentoAppArea frontend
     */
    public function testObserversAreRegisteredInFrontend(): void
    {
        foreach (self::OBSERVERS as $eventName => $observers) {
            $registeredObservers = $this->getObservers($eventName);
            foreach ($observers as $observerName => $observerClass) {
                $this->assertArrayHasKey($observerName, $registeredObservers);
                $this->assertSame($observerClass, $registeredObservers[$observerName]['instance']);
            }
        }
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testObserversAreNotRegisteredInAdminhtml(): void
    {
        foreach (self::OBSERVERS as $eventName => $observers) {
            $registeredObservers = $this->getObservers($eventName);
            foreach (array_keys($observers) as $observerName) {
                $this->assertArrayNotHasKey($observerName, $registeredObservers);
            }
        }
    }

    private function getObservers(string $eventName): array
    {
        return Bootstrap::getObjectManager()->get(ConfigInterface::class)->getObservers($eventName);
    }
}
