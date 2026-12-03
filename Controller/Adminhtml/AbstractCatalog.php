<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Controller\Adminhtml;

use Magento\Backend\App\Action\Context;
use Mconnect\PromoMassActions\Model\ActionLog;
use Mconnect\PromoMassActions\Model\CatalogRuleActions;
use Mconnect\PromoMassActions\Model\Config;

abstract class AbstractCatalog extends AbstractMass
{
    protected const PARENT_RESOURCE = 'Magento_CatalogRule::promo_catalog';

    protected const RULE_TYPE = Config::TYPE_CATALOG;

    protected const INDEX_PATH = 'catalog_rule/promo_catalog/index';

    public function __construct(
        Context $context,
        Config $config,
        ActionLog $actionLog,
        CatalogRuleActions $ruleActions
    ) {
        parent::__construct($context, $config, $actionLog, $ruleActions);
    }
}
