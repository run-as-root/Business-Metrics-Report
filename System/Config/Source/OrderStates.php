<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\System\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Sales\Model\Order\Config;

class OrderStates implements OptionSourceInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    /** @return list<array{value: string, label: mixed}> */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->config->getStates() as $code => $label) {
            $options[] = ['value' => (string) $code, 'label' => $label];
        }
        return $options;
    }
}
