<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Model\Collector;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime;
use RunAsRoot\BusinessMetricsReport\Api\Data\DateRangeSet;
use RunAsRoot\BusinessMetricsReport\Model\Collector\Filter\OrderStatusQueryFilter;
use RunAsRoot\BusinessMetricsReport\Model\ReportScope;

class CurrencyGroups
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly OrderStatusQueryFilter $orderStatus,
    ) {
    }

    /** @return string[] Include currencies present only in a comparison period. */
    public function forReport(ReportScope $scope, DateRangeSet $dates): array
    {
        $db = $this->resource->getConnection();
        $select = $db->select()->distinct()
            ->from($this->resource->getTableName('sales_order'), ['base_currency_code'])
            ->order('base_currency_code');
        $windows = [];
        foreach ([$dates->currentRange, $dates->weekAgoRange, $dates->monthAgoRange, $dates->yearAgoRange] as $range) {
            $windows[] = $db->quoteInto('created_at >= ?', $range->startDate->format(DateTime::DATETIME_PHP_FORMAT))
                . $db->quoteInto(' AND created_at <= ?', $range->endDate->format(DateTime::DATETIME_PHP_FORMAT));
        }
        $select->where('(' . implode(') OR (', $windows) . ')');
        $scope->restrict($select);
        $this->orderStatus->apply($select, 'revenue');
        $currencies = array_unique(array_map('strval', $db->fetchCol($select)));
        return $currencies ?: [$scope->baseCurrency];
    }
}
