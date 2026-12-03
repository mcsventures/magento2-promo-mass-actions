<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Controller\Adminhtml\Catalog;

use Mconnect\PromoMassActions\Controller\Adminhtml\AbstractCatalog;
use Mconnect\PromoMassActions\Model\ActionResult;

class MassDelete extends AbstractCatalog
{
    public const ADMIN_RESOURCE = 'Mconnect_PromoMassActions::catalog_delete';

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
