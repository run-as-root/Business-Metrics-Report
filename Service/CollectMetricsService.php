<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Service;

use LogicException;
use RunAsRoot\BusinessMetricsReport\Api\Data\DateRangeSet;
use RunAsRoot\BusinessMetricsReport\Api\Data\MetricWithComparisonsInterface;
use RunAsRoot\BusinessMetricsReport\Api\MetricCollectorInterface;
use RunAsRoot\BusinessMetricsReport\Api\MetricsCollectionStrategyInterface;
use RunAsRoot\BusinessMetricsReport\Api\ScopedMetricCollectorInterface;
use RunAsRoot\BusinessMetricsReport\Model\Collector\CurrencyGroups;
use RunAsRoot\BusinessMetricsReport\Model\ReportScope;

class CollectMetricsService
{
    /**
     * @param MetricCollectorInterface[] $collectors
     */
    public function __construct(
        private readonly array $collectors,
        private readonly MetricsCollectionStrategyInterface $metricsCollectionStrategy,
        private readonly ?ReportScopeResolver $scopeResolver = null,
        private readonly ?CurrencyGroups $currencyGroups = null,
    ) {
    }

    /**
     * @return MetricWithComparisonsInterface[]
     */
    public function collectAllMetrics(DateRangeSet $dateRangeSet, ?ReportScope $scope = null): array
    {
        $results = [];
        $sortedCollectors = $this->metricsCollectionStrategy->sortCollectors($this->collectors);

        $scope ??= $this->scopeResolver?->resolve();
        $currencies = null;
        $collectors = [];
        foreach ($sortedCollectors as $collector) {
            if (!$collector instanceof ScopedMetricCollectorInterface || $scope === null) {
                $collectors[] = $collector;
                continue;
            }
            if ($this->currencyGroups === null) {
                throw new LogicException('Currency groups are required for scoped metrics.');
            }
            $currencies ??= $this->currencyGroups->forReport($scope, $dateRangeSet);
            foreach ($currencies as $currency) {
                $collectors[] = $collector->forScope($scope, $currency);
            }
        }

        foreach ($collectors as $collector) {
            $results[] = $this->metricsCollectionStrategy->collectWithComparisons(
                collector: $collector,
                currentRange: $dateRangeSet->currentRange,
                weekAgoRange: $dateRangeSet->weekAgoRange,
                monthAgoRange: $dateRangeSet->monthAgoRange,
                yearAgoRange: $dateRangeSet->yearAgoRange,
            );
        }

        return $results;
    }
}
