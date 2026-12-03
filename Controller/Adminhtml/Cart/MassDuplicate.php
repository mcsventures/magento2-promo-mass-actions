<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Controller\Adminhtml\Cart;

use Mconnect\PromoMassActions\Controller\Adminhtml\AbstractCart;
use Mconnect\PromoMassActions\Model\ActionResult;

class MassDuplicate extends AbstractCart
{
    public const ADMIN_RESOURCE = 'Mconnect_PromoMassActions::cart_duplicate';

    protected const ACTION_CODE = 'duplicate';

    protected function runAction(array $ruleIds): ActionResult
    {
        return $this->ruleActions->duplicate($ruleIds);
    }

    protected function getDoneMessage(int $count): string
    {
        return (string)__('%1 inactive copy(ies) created. Their names end with (copy).', $count);
    }
}
