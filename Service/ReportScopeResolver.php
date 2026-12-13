<?php

declare(strict_types=1);

namespace RunAsRoot\BusinessMetricsReport\Service;

use DateTimeZone;
use InvalidArgumentException;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use RunAsRoot\BusinessMetricsReport\Model\ReportScope;

class ReportScopeResolver
{
    public function __construct(
        private readonly StoreManagerInterface $stores,
        private readonly ScopeConfigInterface $config,
    ) {
    }

    public function resolve(?string $selection = null): ReportScope
    {
        $selection ??= (string) $this->config->getValue('run_as_root_business_metrics_report/general/report_scope');
        $scope = ScopeConfigInterface::SCOPE_TYPE_DEFAULT;
        $id = null;
        $ids = [];
        $label = 'All stores';
        if (!in_array($selection, ['', 'all'], true)) {
            [$kind, $code] = array_pad(explode(':', $selection, 2), 2, '');
            if ($kind === 'store' && $code !== '') {
                $store = $this->stores->getStore($code);
                $id = (int) $store->getId();
                $scope = ScopeInterface::SCOPE_STORE;
                $ids = [$id];
                $label = 'Store ' . $store->getCode();
            } elseif ($kind === 'website' && $code !== '') {
                $website = $this->stores->getWebsite($code);
                $id = (int) $website->getId();
                $scope = ScopeInterface::SCOPE_WEBSITE;
                $label = 'Website ' . $website->getCode();
                $ids = $this->websiteStoreIds($id);
            }
            if (!$id || $ids === []) {
                throw new InvalidArgumentException('Choose a storefront or a website with at least one store view.');
            }
        }

        return new ReportScope(
            $label,
            $ids,
            new DateTimeZone((string) $this->config->getValue('general/locale/timezone', $scope, $id)),
            (string) $this->config->getValue('currency/options/base', $scope, $id),
        );
    }

    /** @return int[] */
    private function websiteStoreIds(int $websiteId): array
    {
        $ids = [];
        foreach ($this->stores->getStores() as $store) {
            if ((int) $store->getWebsiteId() === $websiteId) {
                $ids[] = (int) $store->getId();
            }
        }
        return $ids;
    }
}
