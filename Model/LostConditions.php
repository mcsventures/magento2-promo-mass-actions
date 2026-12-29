<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Model;

use Magento\Framework\Serialize\Serializer\Json;
use Magento\Rule\Model\AbstractModel;

/**
 * Magento skips a rule condition it cannot load, for example when the extension that added it was removed.
 * Saving such a rule would erase the condition, and the rule would then match without it.
 */
class LostConditions
{
    private const FIELDS = ['conditions_serialized', 'actions_serialized'];

    /**
     * @var Json
     */
    private $serializer;

    public function __construct(Json $serializer)
    {
        $this->serializer = $serializer;
    }

    /**
     * Stored condition fields that a save would write back incomplete.
     *
     * @return string[] field name => stored value
     */
    public function find(AbstractModel $rule): array
    {
        $loaded = [
            'conditions_serialized' => $rule->getConditions()->asArray(),
            'actions_serialized' => $rule->getActions()->asArray(),
        ];
        $lost = [];
        foreach (self::FIELDS as $field) {
            $stored = $rule->getOrigData($field);
            if (!is_string($stored) || $stored === '') {
                continue;
            }
            $tree = $this->serializer->unserialize($stored);
            if (is_array($tree) && $this->count($tree) > $this->count($loaded[$field])) {
                $lost[$field] = $stored;
            }
        }
        return $lost;
    }

    /**
     * Save the rule and put the given stored fields back in the same transaction.
     *
     * @param string[] $fields
     */
    public function saveAndRestore(AbstractModel $rule, array $fields, callable $save): void
    {
        if (!$fields) {
            $save();
            return;
        }
        $resource = $rule->getResource();
        $idField = $rule->hasData('row_id') ? 'row_id' : 'rule_id';
        $id = (int)$rule->getData($idField);
        $resource->beginTransaction();
        try {
            $save();
            $resource->getConnection()->update($resource->getMainTable(), $fields, [$idField . ' = ?' => $id]);
        } catch (\Throwable $e) {
            $resource->rollBack();
            throw $e;
        }
        $resource->commit();
    }

    private function count(array $node): int
    {
        $total = 0;
        foreach (['conditions', 'actions'] as $key) {
            if (empty($node[$key]) || !is_array($node[$key])) {
                continue;
            }
            foreach ($node[$key] as $child) {
                $total += 1 + (is_array($child) ? $this->count($child) : 0);
            }
        }
        return $total;
    }
}
