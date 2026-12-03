<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Controller\Adminhtml;

use Magento\Backend\App\Action\Context;
use Mconnect\PromoMassActions\Model\ActionLog;
use Mconnect\PromoMassActions\Model\CartRuleActions;
use Mconnect\PromoMassActions\Model\Config;

abstract class AbstractCart extends AbstractMass
{
    protected const PARENT_RESOURCE = 'Magento_SalesRule::quote';

    protected const RULE_TYPE = Config::TYPE_CART;

    protected const INDEX_PATH = 'sales_rule/promo_quote/index';

    public function __construct(
        Context $context,
        Config $config,
        ActionLog $actionLog,
        CartRuleActions $ruleActions
    ) {
        parent::__construct($context, $config, $actionLog, $ruleActions);
    }
}
