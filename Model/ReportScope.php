<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Model;

use DateTimeZone;
use Magento\Framework\DB\Select;

class ReportScope
{
    /** @param int[] $storeIds Empty for the global report, including orders from deleted stores. */
    public function __construct(
        public readonly string $label,
        public readonly array $storeIds,
        public readonly DateTimeZone $timezone,
        public readonly string $baseCurrency,
    ) {
    }

    public function restrict(Select $select): void
    {
        if ($this->storeIds !== []) {
            $select->where('store_id IN (?)', $this->storeIds);
        }
    }
}
