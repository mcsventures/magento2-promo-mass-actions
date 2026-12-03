<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Controller\Adminhtml\Cart;

use Mconnect\PromoMassActions\Controller\Adminhtml\AbstractCart;
use Mconnect\PromoMassActions\Model\ActionResult;

class MassEnable extends AbstractCart
{
    public const ADMIN_RESOURCE = 'Mconnect_PromoMassActions::cart_status';

    protected const ACTION_CODE = 'enable';

    protected function runAction(array $ruleIds): ActionResult
    {
        return $this->ruleActions->setStatus($ruleIds, true);
    }

    protected function getDoneMessage(int $count): string
    {
        return (string)__('%1 rule(s) enabled.', $count);
    }

    protected function getSkippedMessage(int $count): string
    {
        return (string)__('%1 rule(s) were already active.', $count);
    }
}
