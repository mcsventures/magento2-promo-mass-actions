<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

class Config
{
    public const TYPE_CART = 'cart';
    public const TYPE_CATALOG = 'catalog';

    private const XML_CART_ENABLED = 'mconnect_promo_mass_actions/cart_rules/enabled';
    private const XML_CATALOG_ENABLED = 'mconnect_promo_mass_actions/catalog_rules/enabled';
    private const XML_MAX_ITEMS = 'mconnect_promo_mass_actions/general/max_items';
    private const XML_LOG_ACTIONS = 'mconnect_promo_mass_actions/general/log_actions';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(string $ruleType): bool
    {
        if ($ruleType === self::TYPE_CART) {
            return $this->scopeConfig->isSetFlag(self::XML_CART_ENABLED);
        }
        if ($ruleType === self::TYPE_CATALOG) {
            return $this->scopeConfig->isSetFlag(self::XML_CATALOG_ENABLED);
        }
        return false;
    }

    public function getMaxItems(): int
    {
        $value = (int)$this->scopeConfig->getValue(self::XML_MAX_ITEMS);
        return $value > 0 ? $value : 200;
    }

    public function isLogEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_LOG_ACTIONS);
    }
}
