<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Service;

use DateTimeImmutable;
use DateTimeZone;
use RunAsRoot\BusinessMetricsReport\Api\Data\DateRangeSet;
use RunAsRoot\BusinessMetricsReport\Api\DateRangeServiceInterface;
use RunAsRoot\BusinessMetricsReport\Api\Data\DateRange;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

class DateRangeService implements DateRangeServiceInterface
{
    public function __construct(
        private readonly TimezoneInterface $timezone,
        private readonly ?ReportScopeResolver $scopeResolver = null,
    ) {
    }

    public function getDailySet(): DateRangeSet
    {
        return $this->forDay($this->storeNow()->modify('-1 day'));
    }

    public function getWeeklySet(): DateRangeSet
    {
        return $this->forWeek($this->storeNow()->modify('-1 week'));
    }

    public function forDay(DateTimeImmutable $day): DateRangeSet
    {
        return new DateRangeSet(
            $this->period($day),
            $this->period($day->modify('-7 days')),
            $this->period($day->modify('-28 days')),
            $this->period($day->modify('-1 year')),
        );
    }

    public function forWeek(DateTimeImmutable $day): DateRangeSet
    {
        $monday = $day->modify('monday this week');
        return new DateRangeSet(
            $this->period($monday, 7),
            $this->period($monday->modify('-1 week'), 7),
            $this->period($monday->modify('-4 weeks'), 7),
            $this->period($monday->modify('-52 weeks'), 7),
        );
    }

    private function period(DateTimeImmutable $day, int $days = 1): DateRange
    {
        // Shift calendar dates locally. A day containing a clock change can span 23 or 25 hours.
        $utc = new DateTimeZone('UTC');
        $start = $day->setTime(0, 0)->setTimezone($utc);
        $next = $day->modify('+' . $days . ' days')->setTime(0, 0)->setTimezone($utc);
        return new DateRange($start, $next->modify('-1 second'));
    }

    private function storeNow(): DateTimeImmutable
    {
        $now = DateTimeImmutable::createFromMutable($this->timezone->date());
        $scope = $this->scopeResolver?->resolve();
        return $scope ? $now->setTimezone($scope->timezone) : $now;
    }
}
