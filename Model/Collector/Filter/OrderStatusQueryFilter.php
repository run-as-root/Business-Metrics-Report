<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Model\Collector\Filter;

use Magento\Framework\DB\Select;
use RunAsRoot\BusinessMetricsReport\System\Config\Config;
use Magento\Sales\Model\Order;
use RunAsRoot\BusinessMetricsReport\Api\MetricQueryFilterInterface;

class OrderStatusQueryFilter implements MetricQueryFilterInterface
{
    public function __construct(private readonly ?Config $config = null)
    {
    }

    public function apply(Select $select, string $metricCode): Select
    {
        $states = $this->config?->getOrderStates() ?: [Order::STATE_PROCESSING];
        if (count($states) === 1) {
            return $select->where('state = ?', $states[0])->where('base_grand_total > 0');
        }
        return $select->where('state IN (?)', $states)->where('base_grand_total > 0');
    }
}
