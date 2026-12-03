<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Model\Massaction;

use Magento\Backend\Block\Widget\Grid\Massaction\VisibilityCheckerInterface;
use Magento\Framework\AuthorizationInterface;
use Mconnect\PromoMassActions\Model\Config;

class Visibility implements VisibilityCheckerInterface
{
    private const PARENT_RESOURCES = [
        Config::TYPE_CART => 'Magento_SalesRule::quote',
        Config::TYPE_CATALOG => 'Magento_CatalogRule::promo_catalog',
    ];

    /**
     * @var AuthorizationInterface
     */
    private $authorization;

    /**
     * @var Config
     */
    private $config;

    /**
     * @var string
     */
    private $ruleType;

    /**
     * @var string
     */
    private $resource;

    public function __construct(
        AuthorizationInterface $authorization,
        Config $config,
        string $ruleType = Config::TYPE_CART,
        string $resource = ''
    ) {
        $this->authorization = $authorization;
        $this->config = $config;
        $this->ruleType = $ruleType;
        $this->resource = $resource;
    }

    public function isVisible()
    {
        if ($this->resource === '' || !isset(self::PARENT_RESOURCES[$this->ruleType])) {
            return false;
        }
        if (!$this->config->isEnabled($this->ruleType)) {
            return false;
        }
        return $this->authorization->isAllowed(self::PARENT_RESOURCES[$this->ruleType])
            && $this->authorization->isAllowed($this->resource);
    }
}
