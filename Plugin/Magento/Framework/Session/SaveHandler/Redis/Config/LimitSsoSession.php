<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\Framework\Session\SaveHandler\Redis\Config;

class LimitSsoSession
{
    protected const SESSION_LIFETIME = 3600;

    public function __construct(
        protected \MageSuite\Sso\Model\SsoSessionManager $ssoSessionManager
    ) {}

    public function afterGetLifetime(\Magento\Framework\Session\SaveHandler\Redis\Config $subject, int $result): int
    {
        if (!$this->ssoSessionManager->isLoggedBySso()) {
            return $result;
        }

        return self::SESSION_LIFETIME;
    }
}
