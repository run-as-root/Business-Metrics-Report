<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Formatter;

use DateTimeZone;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use RunAsRoot\BusinessMetricsReport\Api\Data\MetricResultInterface;
use RunAsRoot\BusinessMetricsReport\Model\Data\MetricResult;

trait ReportTimezone
{
    private function reportTimezone(MetricResultInterface $metric, TimezoneInterface $fallback): DateTimeZone
    {
        if ($metric instanceof MetricResult && $metric->reportTimezone !== null) {
            return $metric->reportTimezone;
        }
        return new DateTimeZone($fallback->getConfigTimezone());
    }
}
