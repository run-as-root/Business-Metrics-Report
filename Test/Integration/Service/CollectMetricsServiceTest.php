<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Test\Integration\Service;

use DateTimeImmutable;
use DateTimeZone;
use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use RunAsRoot\BusinessMetricsReport\Api\Data\DateRange;
use RunAsRoot\BusinessMetricsReport\Api\Data\DateRangeSet;
use RunAsRoot\BusinessMetricsReport\Service\CollectMetricsService;
use RunAsRoot\BusinessMetricsReport\Service\DateRangeService;
use RunAsRoot\BusinessMetricsReport\Service\ReportPreview;
use RunAsRoot\BusinessMetricsReport\Model\ReportScope;
use RunAsRoot\BusinessMetricsReport\Api\ReportType;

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
            $values = $this->periodValues($metrics);
            self::assertSame([19.75, 10.0, 0.0, 0.0], $values['revenue']);
            self::assertSame([2, 1, 0, 0], $values['order_count']);
        } finally {
            $connection->rollBack();
        }
    }

    public function testCurrencyGroupsAndAlertsUseTheSameStoresAndLocalDays(): void
    {
        $objects = Bootstrap::getObjectManager();
        $resource = $objects->get(ResourceConnection::class);
        $db = $resource->getConnection();
        $table = $resource->getTableName('sales_order');
        $zone = new DateTimeZone('Europe/Berlin');
        $scope = new ReportScope('Store default', [1], $zone, 'EUR');
        $dates = $objects->get(DateRangeService::class)->forDay(new DateTimeImmutable('2026-03-30', $zone));
        $collector = $objects->get(CollectMetricsService::class);
        $preview = $objects->get(ReportPreview::class);
        $db->beginTransaction();
        try {
            $db->insertArray($table, ['store_id', 'created_at', 'state', 'base_currency_code', 'base_grand_total'], [
                [1, '2026-03-29 22:00:00', 'processing', 'EUR', 100],
                [1, '2026-03-30 21:59:59', 'processing', 'USD', 50],
                [0, '2026-03-30 06:00:00', 'processing', 'USD', 999],
                [1, '2026-03-30 22:00:00', 'processing', 'GBP', 999],
                [1, '2026-03-22 22:30:00', 'processing', 'EUR', 999],
                [1, '2026-03-23 22:59:59', 'processing', 'EUR', 100],
            ]);
            $metrics = $collector->collectAllMetrics($dates, $scope);
            $byLabel = [];
            foreach ($metrics as $metric) {
                $byLabel[$metric->getMetricLabel()] = [
                    $metric->getCurrent()->getValue(),
                    $metric->getComparisons()->getWeekAgo()->getValue(),
                ];
            }
            self::assertSame([
                'Revenue · Store default · EUR' => [100.0, 100.0],
                'Revenue · Store default · USD' => [50.0, 0.0],
                'Order Count · Store default · EUR' => [1, 1],
                'Order Count · Store default · USD' => [1, 0],
            ], $byLabel);

            $output = $preview->render(ReportType::DAILY, $metrics);
            self::assertFalse($output['fluctuation']);
            foreach (['email', 'slack'] as $channel) {
                $content = json_encode($output[$channel], JSON_THROW_ON_ERROR);
                self::assertStringNotContainsString('1 orders', $content);
                foreach (['Store default', 'EUR 100.00', 'USD 50.00', '1 order', 'March 30, 2026'] as $expected) {
                    self::assertStringContainsString($expected, $content);
                }
            }

            $db->insert($table, [
                'store_id' => 1,
                'created_at' => '2026-03-23 12:00:00',
                'state' => 'processing',
                'base_currency_code' => 'GBP',
                'base_grand_total' => 20,
            ]);
            $output = $preview->render(ReportType::DAILY, $collector->collectAllMetrics($dates, $scope));
            self::assertTrue($output['fluctuation'], 'A prior-only currency must still trigger a decline.');
        } finally {
            $db->rollBack();
        }
    }

    public function testFirstAndLastOrdersInEveryLocalDayAcrossClockChanges(): void
    {
        $this->assertPeriodBoundaries(false, [
            ['2026-03-29', '2026-03-22', '2026-03-01', '2025-03-29'],
            ['2026-10-25', '2026-10-18', '2026-09-27', '2025-10-25'],
        ]);
    }

    public function testFirstAndLastOrdersInEveryLocalWeekAcrossClockChanges(): void
    {
        $this->assertPeriodBoundaries(true, [
            ['2026-03-29', '2026-03-22', '2026-03-01', '2025-03-30'],
            ['2026-10-25', '2026-10-18', '2026-09-27', '2025-10-26'],
        ]);
    }

    /** @param string[][] $periodEnds Local end dates of the current period and all three comparisons. */
    private function assertPeriodBoundaries(bool $weekly, array $periodEnds): void
    {
        $objects = Bootstrap::getObjectManager();
        $resource = $objects->get(ResourceConnection::class);
        $db = $resource->getConnection();
        $dates = $objects->get(DateRangeService::class);
        $collector = $objects->get(CollectMetricsService::class);
        $zone = new DateTimeZone('Europe/Berlin');
        $utc = new DateTimeZone('UTC');
        $scope = new ReportScope('Store default', [1], $zone, 'EUR');

        $db->beginTransaction();
        try {
            foreach ($periodEnds as $ends) {
                $day = new DateTimeImmutable($ends[0], $zone);
                $ranges = $weekly ? $dates->forWeek($day) : $dates->forDay($day);
                $rows = [];
                foreach ($ends as $index => $end) {
                    $midnight = new DateTimeImmutable($end, $zone);
                    $first = $weekly ? $midnight->modify('-6 days') : $midnight;
                    $last = $midnight->setTime(23, 59, 59);
                    foreach ([$first, $last] as $at) {
                        $rows[] = [1, $at->setTimezone($utc)->format('Y-m-d H:i:s'), 'processing', 'EUR', $index + 1];
                    }
                }

                $db->insertArray(
                    $resource->getTableName('sales_order'),
                    ['store_id', 'created_at', 'state', 'base_currency_code', 'base_grand_total'],
                    $rows
                );
                $values = $this->periodValues($collector->collectAllMetrics($ranges, $scope));
                self::assertSame([2.0, 4.0, 6.0, 8.0], $values['revenue']);
                self::assertSame([2, 2, 2, 2], $values['order_count']);
            }
        } finally {
            $db->rollBack();
        }
    }

    /** @param \RunAsRoot\BusinessMetricsReport\Api\Data\MetricWithComparisonsInterface[] $metrics */
    private function periodValues(array $metrics): array
    {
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
        return $values;
    }

    private function day(string $date): DateRange
    {
        $start = new DateTimeImmutable($date . ' 00:00:00 UTC');
        return new DateRange($start, $start->setTime(23, 59, 59));
    }
}
