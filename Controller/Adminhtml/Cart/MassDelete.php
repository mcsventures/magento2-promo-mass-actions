<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Controller\Adminhtml\Cart;

use Mconnect\PromoMassActions\Controller\Adminhtml\AbstractCart;
use Mconnect\PromoMassActions\Model\ActionResult;

class MassDelete extends AbstractCart
{
    public const ADMIN_RESOURCE = 'Mconnect_PromoMassActions::cart_delete';

    protected const ACTION_CODE = 'delete';

    protected function runAction(array $ruleIds): ActionResult
    {
        return $this->ruleActions->delete($ruleIds);
    }

    protected function getDoneMessage(int $count): string
    {
        return (string)__('%1 rule(s) deleted.', $count);
    }
}
