<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Test\Integration\Service;

use DateTimeImmutable;
use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use RunAsRoot\BusinessMetricsReport\Api\Data\DateRange;
use RunAsRoot\BusinessMetricsReport\Api\Data\DateRangeSet;
use RunAsRoot\BusinessMetricsReport\Service\CollectMetricsService;

class CollectMetricsServiceTest extends TestCase
{
    public function testReportIncludesOnlyPositiveProcessingOrdersInEachPeriod(): void
    {
        $objects = Bootstrap::getObjectManager();
        $resource = $objects->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $ranges = new DateRangeSet(
            $this->day('2030-01-15'),
            $this->day('2030-01-08'),
            $this->day('2029-12-18'),
            $this->day('2029-01-15')
        );

        $connection->beginTransaction();
        try {
            $connection->insertArray(
                $resource->getTableName('sales_order'),
                ['created_at', 'state', 'base_grand_total'],
                [
                    ['2030-01-14 23:59:59', Order::STATE_PROCESSING, 200],
                    ['2030-01-15 00:00:00', Order::STATE_PROCESSING, 12.50],
                    ['2030-01-15 10:00:00', Order::STATE_CANCELED, 100],
                    ['2030-01-15 11:00:00', Order::STATE_PROCESSING, 0],
                    ['2030-01-15 23:59:59', Order::STATE_PROCESSING, 7.25],
                    ['2030-01-16 00:00:00', Order::STATE_PROCESSING, 300],
                    ['2030-01-08 12:00:00', Order::STATE_PROCESSING, 10],
                ]
            );

            $metrics = $objects->get(CollectMetricsService::class)->collectAllMetrics($ranges);
            $values = [];
            foreach ($metrics as $metric) {
                $comparisons = $metric->getComparisons();
                $values[$metric->getMetricCode()] = [
                    $metric->getCurrent()->getValue(),
                    $comparisons->getWeekAgo()->getValue(),
                    $comparisons->getMonthAgo()->getValue(),
                    $comparisons->getYearAgo()->getValue(),
                ];
            }
            self::assertSame([19.75, 10.0, 0.0, 0.0], $values['revenue']);
            self::assertSame([2, 1, 0, 0], $values['order_count']);
        } finally {
            $connection->rollBack();
        }
    }

    private function day(string $date): DateRange
    {
        $start = new DateTimeImmutable($date . ' 00:00:00 UTC');
        return new DateRange($start, $start->setTime(23, 59, 59));
    }
}
