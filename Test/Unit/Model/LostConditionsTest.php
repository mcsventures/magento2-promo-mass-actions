<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Test\Unit\Model;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Rule\Model\Action\Collection;
use Magento\Rule\Model\Condition\Combine;
use Magento\SalesRule\Model\ResourceModel\Rule as RuleResource;
use Magento\SalesRule\Model\Rule;
use Mconnect\PromoMassActions\Model\LostConditions;
use PHPUnit\Framework\TestCase;

class LostConditionsTest extends TestCase
{
    private const TREE = ['type' => 'Combine', 'conditions' => [
        ['type' => 'Address'],
        ['type' => 'Combine', 'conditions' => [['type' => 'Removed']]],
    ]];

    public function testCompleteRuleHasNothingLost(): void
    {
        $this->assertSame([], $this->model()->find($this->rule(json_encode(self::TREE), self::TREE)));
    }

    public function testNestedLostConditionIsFound(): void
    {
        $loaded = self::TREE;
        unset($loaded['conditions'][1]['conditions']);
        $stored = json_encode(self::TREE);
        $this->assertSame(
            ['conditions_serialized' => $stored],
            $this->model()->find($this->rule($stored, $loaded))
        );
    }

    public function testRuleWithoutStoredConditions(): void
    {
        $this->assertSame([], $this->model()->find($this->rule(null, ['type' => 'Combine'])));
    }

    public function testFailedSaveIsRolledBack(): void
    {
        $resource = $this->createMock(RuleResource::class);
        $resource->expects($this->once())->method('beginTransaction');
        $resource->expects($this->once())->method('rollBack');
        $resource->expects($this->never())->method('commit');
        $rule = $this->rule(null, []);
        $rule->method('getResource')->willReturn($resource);
        $this->expectException(\RuntimeException::class);
        $this->model()->saveAndRestore($rule, ['conditions_serialized' => '{}'], function () {
            throw new \RuntimeException('save failed');
        });
    }

    public function testStoredFieldIsWrittenBack(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->once())->method('update')
            ->with('salesrule', ['conditions_serialized' => '{}'], ['rule_id = ?' => 7]);
        $resource = $this->createMock(RuleResource::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getMainTable')->willReturn('salesrule');
        $resource->expects($this->once())->method('commit');
        $rule = $this->rule(null, []);
        $rule->method('getResource')->willReturn($resource);
        $rule->method('getData')->with('rule_id')->willReturn('7');
        $this->model()->saveAndRestore($rule, ['conditions_serialized' => '{}'], function () {
        });
    }

    private function model(): LostConditions
    {
        return new LostConditions(new Json());
    }

    private function rule(?string $stored, array $loaded)
    {
        $conditions = $this->createMock(Combine::class);
        $conditions->method('asArray')->willReturn($loaded);
        $actions = $this->createMock(Collection::class);
        $actions->method('asArray')->willReturn([]);
        $rule = $this->createMock(Rule::class);
        $rule->method('getConditions')->willReturn($conditions);
        $rule->method('getActions')->willReturn($actions);
        $rule->method('getOrigData')->willReturnMap([
            ['conditions_serialized', $stored],
            ['actions_serialized', null],
        ]);
        return $rule;
    }
}
