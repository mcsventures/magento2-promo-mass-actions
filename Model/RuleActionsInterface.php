<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Model;

interface RuleActionsInterface
{
    /**
     * @param int[] $ruleIds
     */
    public function setStatus(array $ruleIds, bool $active): ActionResult;

    /**
     * @param int[] $ruleIds
     */
    public function delete(array $ruleIds): ActionResult;

    /**
     * @param int[] $ruleIds
     */
    public function duplicate(array $ruleIds): ActionResult;
}
