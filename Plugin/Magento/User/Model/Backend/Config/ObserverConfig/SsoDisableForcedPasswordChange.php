<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\User\Model\Backend\Config\ObserverConfig;

class SsoDisableForcedPasswordChange
{
    public function __construct(
        protected \MageSuite\Sso\Model\SsoSessionManager $ssoSessionManager,
    ) {
    }

    public function afterIsPasswordChangeForced(\Magento\User\Model\Backend\Config\ObserverConfig $subject, bool $result): bool
    {
        if ($this->ssoSessionManager->isLoggedBySso()) {
            return false;
        }

        return $result;
    }
}
