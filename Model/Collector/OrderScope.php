<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Model\Collector;

use Magento\Framework\DB\Select;
use RunAsRoot\BusinessMetricsReport\Api\MetricCollectorInterface;
use RunAsRoot\BusinessMetricsReport\Model\ReportScope;

trait OrderScope
{
    private ?ReportScope $scope = null;
    private ?string $currency = null;

    public function forScope(ReportScope $scope, string $currency): MetricCollectorInterface
    {
        $collector = clone $this;
        $collector->scope = $scope;
        $collector->currency = $currency;
        return $collector;
    }

    private function scopeLabel(string $label): string
    {
        if ($this->scope === null) {
            return $label;
        }
        return $label . ' · ' . $this->scope->label . ' · ' . ($this->currency ?: 'Unknown currency');
    }

    private function applyScope(Select $select): void
    {
        $this->scope?->restrict($select);
        if ($this->currency === '') {
            $select->where("base_currency_code IS NULL OR base_currency_code = ''");
        } elseif ($this->currency !== null) {
            $select->where('base_currency_code = ?', $this->currency);
        }
    }
}
