<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\Framework\Session\SaveHandler\Redis\Config;

class LimitSsoSession
{
    protected const SESSION_LIFETIME = 3600;

    public function __construct(
        protected \Magento\Backend\Model\Auth\Session $authSession,
        protected \MageSuite\Sso\Helper\Configuration $configuration
    ) {}

    public function afterGetLifetime(\Magento\Framework\Session\SaveHandler\Redis\Config $subject, int $result): int
    {
        if (!$this->configuration->isEnabled()) {
            return $result;
        }

        $user = $this->authSession->getUser();

        if ($user && (bool)$user->getData('allow_single_sign_on')) {
            return self::SESSION_LIFETIME;
        }

        return $result;
    }
}
