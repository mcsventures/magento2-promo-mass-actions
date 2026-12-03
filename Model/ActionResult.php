<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Model;

class ActionResult
{
    /**
     * @var int
     */
    private $done = 0;

    /**
     * @var int
     */
    private $skipped = 0;

    /**
     * @var string[]
     */
    private $errors = [];

    /**
     * @var int[]
     */
    private $newIds = [];

    public function addDone(?int $newId = null): void
    {
        $this->done++;
        if ($newId !== null) {
            $this->newIds[] = $newId;
        }
    }

    public function addSkipped(): void
    {
        $this->skipped++;
    }

    public function addError(int $ruleId, string $message): void
    {
        $this->errors[] = sprintf('Rule %d: %s', $ruleId, $message);
    }

    public function getDone(): int
    {
        return $this->done;
    }

    public function getSkipped(): int
    {
        return $this->skipped;
    }

    /**
     * @return string[]
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * @return int[]
     */
    public function getNewIds(): array
    {
        return $this->newIds;
    }
}
