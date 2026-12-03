<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Controller\Adminhtml\Catalog;

use Mconnect\PromoMassActions\Controller\Adminhtml\AbstractCatalog;
use Mconnect\PromoMassActions\Model\ActionResult;

class MassDisable extends AbstractCatalog
{
    public const ADMIN_RESOURCE = 'Mconnect_PromoMassActions::catalog_status';

    protected const ACTION_CODE = 'disable';

    protected function runAction(array $ruleIds): ActionResult
    {
        return $this->ruleActions->setStatus($ruleIds, false);
    }

    protected function getDoneMessage(int $count): string
    {
        return (string)__('%1 rule(s) disabled.', $count);
    }

    protected function getSkippedMessage(int $count): string
    {
        return (string)__('%1 rule(s) were already inactive.', $count);
    }
}
