<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\System\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Store\Model\StoreManagerInterface;

class ReportScope implements OptionSourceInterface
{
    public function __construct(private readonly StoreManagerInterface $stores)
    {
    }

    /** @return list<array{value: string, label: mixed}> */
    public function toOptionArray(): array
    {
        $options = [['value' => 'all', 'label' => __('All stores')]];
        foreach ($this->stores->getWebsites() as $website) {
            $options[] = [
                'value' => 'website:' . $website->getCode(),
                'label' => __('Website %1 — %2', $website->getCode(), $website->getName()),
            ];
        }
        foreach ($this->stores->getStores() as $store) {
            $options[] = [
                'value' => 'store:' . $store->getCode(),
                'label' => __('Store %1 — %2', $store->getCode(), $store->getName()),
            ];
        }
        return $options;
    }
}
