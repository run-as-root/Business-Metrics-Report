<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Console\Command;

use DateTimeImmutable;
use InvalidArgumentException;
use RunAsRoot\BusinessMetricsReport\Model\ReportScope;
use RunAsRoot\BusinessMetricsReport\Service\ReportPreview;
use RunAsRoot\BusinessMetricsReport\Api\ReportType;
use RunAsRoot\BusinessMetricsReport\Service\CollectMetricsService;
use RunAsRoot\BusinessMetricsReport\Service\DateRangeService;
use RunAsRoot\BusinessMetricsReport\Service\ReportScopeResolver;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class PreviewCommand extends Command
{
    public function __construct(
        private readonly ReportScopeResolver $scopes,
        private readonly DateRangeService $dates,
        private readonly CollectMetricsService $metrics,
        private readonly ReportPreview $preview,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('metrics:preview')
            ->setDescription('Preview a business report as JSON without dispatching notifications')
            ->addOption('date', null, InputOption::VALUE_REQUIRED, 'Reported local day (YYYY-MM-DD)')
            ->addOption('period', null, InputOption::VALUE_REQUIRED, 'daily or weekly', ReportType::DAILY)
            ->addOption('store', null, InputOption::VALUE_REQUIRED, 'Store view code or ID')
            ->addOption('website', null, InputOption::VALUE_REQUIRED, 'Website code or ID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $type = $input->getOption('period');
        if (!in_array($type, [ReportType::DAILY, ReportType::WEEKLY], true)) {
            throw new InvalidArgumentException('Choose --period=daily or --period=weekly.');
        }
        $scope = $this->resolveScope($input);
        $date = (string) $input->getOption('date');
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $scope->timezone);
        if (!$day || $day->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Specify --date as a valid YYYY-MM-DD date.');
        }
        $ranges = $type === ReportType::DAILY ? $this->dates->forDay($day) : $this->dates->forWeek($day);
        $windows = [];
        foreach (get_object_vars($ranges) as $period => $range) {
            $windows[$period] = [
                'from' => $range->startDate->setTimezone($scope->timezone)->format(DATE_ATOM),
                'to' => $range->endDate->setTimezone($scope->timezone)->format(DATE_ATOM),
            ];
        }

        $metrics = $this->metrics->collectAllMetrics($ranges, $scope);
        $report = [
            'scope' => $scope->label,
            'timezone' => $scope->timezone->getName(),
            'windows' => $windows,
        ] + $this->preview->render($type, $metrics);
        $output->writeln(
            json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            OutputInterface::OUTPUT_RAW
        );

        return Command::SUCCESS;
    }

    private function resolveScope(InputInterface $input): ReportScope
    {
        $store = $input->getOption('store');
        $website = $input->getOption('website');
        if ($store !== null && $website !== null) {
            throw new InvalidArgumentException('Choose either --store or --website.');
        }
        $selection = $website !== null ? 'website:' . $website : null;
        return $this->scopes->resolve($store !== null ? 'store:' . $store : $selection);
    }
}
