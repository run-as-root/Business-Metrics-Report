<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Service;

use Magento\Framework\DataObject;
use RunAsRoot\BusinessMetricsReport\Api\Channel\Email\EmailReportFormatterInterface;
use RunAsRoot\BusinessMetricsReport\Api\Channel\Slack\SlackReportFormatterInterface;
use RunAsRoot\BusinessMetricsReport\Api\Data\MetricWithComparisonsInterface;
use RunAsRoot\BusinessMetricsReport\Channel\Slack\SummaryMessageBuilder;
use RunAsRoot\BusinessMetricsReport\System\Config\Config;

class ReportPreview
{
    /**
     * @param array<string, EmailReportFormatterInterface> $emailFormatters
     * @param array<string, SlackReportFormatterInterface> $slackFormatters
     */
    public function __construct(
        private readonly FluctuationDetector $detector,
        private readonly Config $config,
        private readonly SummaryMessageBuilder $summary,
        private readonly array $emailFormatters,
        private readonly array $slackFormatters,
    ) {
    }

    /**
     * @param MetricWithComparisonsInterface[] $metrics
     * @return array<string, mixed>
     */
    public function render(string $type, array $metrics): array
    {
        $alert = $this->detector->hasFluctuation($metrics);
        $email = $this->emailFormatters[$type]->format($metrics);
        $cards = $email->getMetrics();
        array_walk_recursive($cards, static function (&$value): void {
            if ($value instanceof DataObject) {
                $value = $value->getData();
            }
        });

        return [
            'fluctuation' => $alert,
            'passes_fluctuation_filter' => !$this->config->isOnlyOnFluctuationEnabled() || $alert,
            'email' => ['subject' => $email->getSubject(), 'metrics' => $cards],
            'slack' => [
                'summary' => $this->summary->build($type, $alert),
                'thread' => $this->slackFormatters[$type]->format($metrics),
            ],
        ];
    }
}
