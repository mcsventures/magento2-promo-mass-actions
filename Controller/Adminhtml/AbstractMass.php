<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Mconnect\PromoMassActions\Model\ActionLog;
use Mconnect\PromoMassActions\Model\ActionResult;
use Mconnect\PromoMassActions\Model\Config;
use Mconnect\PromoMassActions\Model\RuleActionsInterface;

abstract class AbstractMass extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Backend::admin';

    /**
     * Core resource that guards the rule grid this action belongs to.
     */
    protected const PARENT_RESOURCE = 'Magento_Backend::admin';

    protected const RULE_TYPE = Config::TYPE_CART;

    protected const ACTION_CODE = '';

    protected const INDEX_PATH = 'sales_rule/promo_quote/index';

    protected const FIELD_NAME = 'rule_ids';

    /**
     * @var Config
     */
    protected $config;

    /**
     * @var ActionLog
     */
    protected $actionLog;

    /**
     * @var RuleActionsInterface
     */
    protected $ruleActions;

    public function __construct(
        Context $context,
        Config $config,
        ActionLog $actionLog,
        RuleActionsInterface $ruleActions
    ) {
        $this->config = $config;
        $this->actionLog = $actionLog;
        $this->ruleActions = $ruleActions;
        parent::__construct($context);
    }

    /**
     * Run the action on the given rule IDs.
     *
     * @param int[] $ruleIds
     */
    abstract protected function runAction(array $ruleIds): ActionResult;

    /**
     * Success message for the number of changed rules.
     */
    abstract protected function getDoneMessage(int $count): string;

    /**
     * Message for rules that did not need a change.
     */
    protected function getSkippedMessage(int $count): string
    {
        return (string)__('%1 rule(s) were skipped because nothing had to change.', $count);
    }

    public function execute()
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $redirect->setPath(static::INDEX_PATH);

        if (!$this->config->isEnabled(static::RULE_TYPE)) {
            $this->messageManager->addErrorMessage(
                __('Mass actions for these price rules are turned off in Stores > Configuration > M-Connect Media > Promo Mass Actions.')
            );
            return $redirect;
        }

        $ruleIds = $this->getRuleIds();
        if (!$ruleIds) {
            $this->messageManager->addErrorMessage(__('Select at least one rule.'));
            return $redirect;
        }

        $max = $this->config->getMaxItems();
        if (count($ruleIds) > $max) {
            $this->messageManager->addErrorMessage(__(
                'You selected %1 rules. The limit is %2 per action (Stores > Configuration > M-Connect Media > Promo Mass Actions > Maximum Rules Per Action). Nothing was changed.',
                count($ruleIds),
                $max
            ));
            return $redirect;
        }

        $result = $this->runAction($ruleIds);

        if ($result->getDone() > 0) {
            $this->messageManager->addSuccessMessage($this->getDoneMessage($result->getDone()));
        }
        if ($result->getSkipped() > 0) {
            $this->messageManager->addNoticeMessage($this->getSkippedMessage($result->getSkipped()));
        }
        foreach ($result->getErrors() as $error) {
            $this->messageManager->addErrorMessage($error);
        }

        $this->actionLog->write($this->getAdminUsername(), static::RULE_TYPE, static::ACTION_CODE, $ruleIds, $result);

        return $redirect;
    }

    /**
     * @return int[]
     */
    private function getRuleIds(): array
    {
        $raw = $this->getRequest()->getParam(static::FIELD_NAME);
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $value = trim((string)$value);
            if ($value !== '' && ctype_digit($value) && (int)$value > 0) {
                $ids[(int)$value] = (int)$value;
            }
        }
        return array_values($ids);
    }

    private function getAdminUsername(): string
    {
        $user = $this->_auth->getUser();
        return $user ? (string)$user->getUserName() : '';
    }

    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed(static::PARENT_RESOURCE)
            && $this->_authorization->isAllowed(static::ADMIN_RESOURCE);
    }
}
