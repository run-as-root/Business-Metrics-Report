<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Api;

use RunAsRoot\BusinessMetricsReport\Model\ReportScope;

/** Return an independent collector for one store selection and base currency. */
interface ScopedMetricCollectorInterface extends MetricCollectorInterface
{
    public function forScope(ReportScope $scope, string $currency): MetricCollectorInterface;
}
