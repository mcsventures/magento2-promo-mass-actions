<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Model;

use Magento\Framework\Serialize\Serializer\Json;
use Magento\SalesRule\Model\ResourceModel\Coupon as CouponResource;
use Magento\SalesRule\Model\ResourceModel\Rule as RuleResource;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\RuleFactory;
use Psr\Log\LoggerInterface;

class CartRuleActions implements RuleActionsInterface
{
    private const MAX_CODE_TRIES = 50;

    private const LOST_MESSAGE = 'the rule has a condition that Magento cannot load (its extension was probably '
        . 'removed). Nothing was changed, because the rule would apply without that condition.';

    /**
     * Fields that belong to the source rule only and must not be copied.
     */
    private const SKIP_FIELDS = [
        'rule_id', 'row_id', 'created_in', 'updated_in', 'times_used',
        'coupon_code', 'conditions_serialized', 'actions_serialized', 'store_labels',
    ];

    /**
     * @var RuleFactory
     */
    private $ruleFactory;

    /**
     * @var RuleResource
     */
    private $ruleResource;

    /**
     * @var CouponResource
     */
    private $couponResource;

    /**
     * @var Json
     */
    private $serializer;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var LostConditions
     */
    private $lostConditions;

    public function __construct(
        RuleFactory $ruleFactory,
        RuleResource $ruleResource,
        CouponResource $couponResource,
        Json $serializer,
        LoggerInterface $logger,
        LostConditions $lostConditions
    ) {
        $this->ruleFactory = $ruleFactory;
        $this->ruleResource = $ruleResource;
        $this->couponResource = $couponResource;
        $this->serializer = $serializer;
        $this->logger = $logger;
        $this->lostConditions = $lostConditions;
    }

    public function setStatus(array $ruleIds, bool $active): ActionResult
    {
        $result = new ActionResult();
        foreach ($ruleIds as $ruleId) {
            try {
                $rule = $this->load($ruleId);
                if ($rule === null) {
                    $result->addError($ruleId, 'rule not found');
                    continue;
                }
                if ((bool)$rule->getIsActive() === $active) {
                    $result->addSkipped();
                    continue;
                }
                $lost = $this->lostConditions->find($rule);
                if ($lost && $active) {
                    $result->addError($ruleId, (string)__(self::LOST_MESSAGE));
                    continue;
                }
                $rule->setIsActive($active ? 1 : 0);
                $this->lostConditions->saveAndRestore($rule, $lost, function () use ($rule) {
                    $rule->save();
                });
                $result->addDone();
            } catch (\Throwable $e) {
                $this->logger->error($e->getMessage(), ['rule_id' => $ruleId]);
                $result->addError($ruleId, $e->getMessage());
            }
        }
        return $result;
    }

    public function delete(array $ruleIds): ActionResult
    {
        $result = new ActionResult();
        foreach ($ruleIds as $ruleId) {
            try {
                $rule = $this->load($ruleId);
                if ($rule === null) {
                    $result->addError($ruleId, 'rule not found');
                    continue;
                }
                $rule->delete();
                $result->addDone();
            } catch (\Throwable $e) {
                $this->logger->error($e->getMessage(), ['rule_id' => $ruleId]);
                $result->addError($ruleId, $e->getMessage());
            }
        }
        return $result;
    }

    public function duplicate(array $ruleIds): ActionResult
    {
        $result = new ActionResult();
        foreach ($ruleIds as $ruleId) {
            try {
                $source = $this->load($ruleId);
                if ($source === null) {
                    $result->addError($ruleId, 'rule not found');
                    continue;
                }
                if ($this->lostConditions->find($source)) {
                    $result->addError($ruleId, (string)__(self::LOST_MESSAGE));
                    continue;
                }
                $copy = $this->buildCopy($source);
                $copy->save();
                $result->addDone((int)$copy->getId());
            } catch (\Throwable $e) {
                $this->logger->error($e->getMessage(), ['rule_id' => $ruleId]);
                $result->addError($ruleId, $e->getMessage());
            }
        }
        return $result;
    }

    private function load(int $ruleId): ?Rule
    {
        $rule = $this->ruleFactory->create();
        $rule->load($ruleId);
        return $rule->getId() ? $rule : null;
    }

    private function buildCopy(Rule $source): Rule
    {
        $websiteIds = (array)$source->getWebsiteIds();
        $groupIds = (array)$source->getCustomerGroupIds();
        $conditions = $this->serializer->serialize($source->getConditions()->asArray());
        $actions = $this->serializer->serialize($source->getActions()->asArray());
        $labels = $this->ruleResource->getStoreLabels($source->getData($this->ruleResource->getLinkField()));

        $data = $source->getData();
        foreach (self::SKIP_FIELDS as $field) {
            unset($data[$field]);
        }
        unset($data['extension_attributes']);

        $copy = $this->ruleFactory->create();
        $copy->setData($data);
        $copy->setName($this->copyName((string)$source->getName()));
        $copy->setIsActive(0);
        $copy->setTimesUsed(0);
        $copy->setWebsiteIds($websiteIds);
        $copy->setCustomerGroupIds($groupIds);
        $copy->setConditionsSerialized($conditions);
        $copy->setActionsSerialized($actions);
        if (!empty($labels)) {
            $copy->setStoreLabels($labels);
        }

        $code = is_string($source->getCouponCode()) ? trim($source->getCouponCode()) : '';
        if ((int)$source->getCouponType() === Rule::COUPON_TYPE_SPECIFIC
            && !$source->getUseAutoGeneration()
            && $code !== ''
        ) {
            $copy->setCouponCode($this->uniqueCode($code));
        }

        return $copy;
    }

    private function copyName(string $name): string
    {
        $suffix = ' (copy)';
        if (function_exists('mb_substr')) {
            return mb_substr($name, 0, 255 - strlen($suffix)) . $suffix;
        }
        return substr($name, 0, 255 - strlen($suffix)) . $suffix;
    }

    private function uniqueCode(string $code): string
    {
        for ($i = 1; $i <= self::MAX_CODE_TRIES; $i++) {
            $candidate = $code . '-COPY' . ($i > 1 ? (string)$i : '');
            if (!$this->couponResource->exists($candidate)) {
                return $candidate;
            }
        }
        throw new \RuntimeException('could not find a free coupon code for the copy');
    }
}
