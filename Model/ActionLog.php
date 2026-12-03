<?php
declare(strict_types=1);

namespace Mconnect\PromoMassActions\Model;

use Psr\Log\LoggerInterface;

class ActionLog
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(Config $config, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->logger = $logger;
    }

    /**
     * @param int[] $ruleIds
     */
    public function write(string $username, string $ruleType, string $action, array $ruleIds, ActionResult $result): void
    {
        if (!$this->config->isLogEnabled()) {
            return;
        }
        try {
            $this->logger->info(sprintf(
                'admin=%s rules=%s action=%s ids=%s done=%d skipped=%d errors=%d%s',
                $username !== '' ? $username : '-',
                $ruleType,
                $action,
                implode(',', $ruleIds),
                $result->getDone(),
                $result->getSkipped(),
                count($result->getErrors()),
                $result->getNewIds() ? ' new_ids=' . implode(',', $result->getNewIds()) : ''
            ));
            foreach ($result->getErrors() as $error) {
                $this->logger->warning($error);
            }
        } catch (\Throwable $e) {
            return;
        }
    }
}
