<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Model;

use Magento\CatalogRule\Api\CatalogRuleRepositoryInterface;
use Magento\CatalogRule\Model\FlagFactory;
use Magento\CatalogRule\Model\Rule;
use Magento\CatalogRule\Model\RuleFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

class CatalogRuleActions implements RuleActionsInterface
{
    private const LOST_MESSAGE = 'the rule has a condition that Magento cannot load (its extension was probably '
        . 'removed). Nothing was changed, because the rule would apply without that condition.';

    /**
     * Fields that belong to the source rule only and must not be copied.
     */
    private const SKIP_FIELDS = [
        'rule_id', 'row_id', 'created_in', 'updated_in',
        'conditions_serialized', 'actions_serialized', 'extension_attributes',
    ];

    /**
     * @var CatalogRuleRepositoryInterface
     */
    private $ruleRepository;

    /**
     * @var RuleFactory
     */
    private $ruleFactory;

    /**
     * @var FlagFactory
     */
    private $flagFactory;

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
        CatalogRuleRepositoryInterface $ruleRepository,
        RuleFactory $ruleFactory,
        FlagFactory $flagFactory,
        Json $serializer,
        LoggerInterface $logger,
        LostConditions $lostConditions
    ) {
        $this->ruleRepository = $ruleRepository;
        $this->ruleFactory = $ruleFactory;
        $this->flagFactory = $flagFactory;
        $this->serializer = $serializer;
        $this->logger = $logger;
        $this->lostConditions = $lostConditions;
    }

    public function setStatus(array $ruleIds, bool $active): ActionResult
    {
        $result = new ActionResult();
        foreach ($ruleIds as $ruleId) {
            try {
                $rule = $this->ruleRepository->get($ruleId);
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
                    $this->ruleRepository->save($rule);
                });
                $result->addDone();
            } catch (NoSuchEntityException $e) {
                $result->addError($ruleId, 'rule not found');
            } catch (\Throwable $e) {
                $this->logger->error($e->getMessage(), ['rule_id' => $ruleId]);
                $result->addError($ruleId, $e->getMessage());
            }
        }
        $this->markDirty($result);
        return $result;
    }

    public function delete(array $ruleIds): ActionResult
    {
        $result = new ActionResult();
        foreach ($ruleIds as $ruleId) {
            try {
                $this->ruleRepository->deleteById($ruleId);
                $result->addDone();
            } catch (NoSuchEntityException $e) {
                $result->addError($ruleId, 'rule not found');
            } catch (\Throwable $e) {
                $this->logger->error($e->getMessage(), ['rule_id' => $ruleId]);
                $result->addError($ruleId, $e->getMessage());
            }
        }
        $this->markDirty($result);
        return $result;
    }

    public function duplicate(array $ruleIds): ActionResult
    {
        $result = new ActionResult();
        foreach ($ruleIds as $ruleId) {
            try {
                $source = $this->ruleFactory->create();
                $source->load($ruleId);
                if (!$source->getId()) {
                    $result->addError($ruleId, 'rule not found');
                    continue;
                }
                if ($this->lostConditions->find($source)) {
                    $result->addError($ruleId, (string)__(self::LOST_MESSAGE));
                    continue;
                }
                $copy = $this->buildCopy($source);
                $saved = $this->ruleRepository->save($copy);
                $result->addDone((int)$saved->getRuleId());
            } catch (\Throwable $e) {
                $this->logger->error($e->getMessage(), ['rule_id' => $ruleId]);
                $result->addError($ruleId, $e->getMessage());
            }
        }
        return $result;
    }

    private function buildCopy(Rule $source): Rule
    {
        $websiteIds = (array)$source->getWebsiteIds();
        $groupIds = (array)$source->getCustomerGroupIds();
        $conditions = $this->serializer->serialize($source->getConditions()->asArray());
        $actions = $this->serializer->serialize($source->getActions()->asArray());

        $data = $source->getData();
        foreach (self::SKIP_FIELDS as $field) {
            unset($data[$field]);
        }

        $copy = $this->ruleFactory->create();
        $copy->setData($data);
        $copy->setName($this->copyName((string)$source->getName()));
        $copy->setIsActive(0);
        $copy->setWebsiteIds($websiteIds);
        $copy->setCustomerGroupIds($groupIds);
        $copy->setConditionsSerialized($conditions);
        $copy->setActionsSerialized($actions);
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

    /**
     * Same flag core sets in Promo/Catalog/Save.php and Delete.php, so the grid shows the Apply Rules notice.
     */
    private function markDirty(ActionResult $result): void
    {
        if ($result->getDone() === 0) {
            return;
        }
        try {
            $this->flagFactory->create()->loadSelf()->setState(1)->save();
        } catch (\Throwable $e) {
            $this->logger->error('Could not set the catalog_rules_dirty flag: ' . $e->getMessage());
        }
    }
}
