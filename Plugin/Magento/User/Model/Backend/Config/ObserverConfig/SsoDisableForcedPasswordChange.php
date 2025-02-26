<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\User\Model\Backend\Config\ObserverConfig;

class SsoDisableForcedPasswordChange
{
    public function __construct(
        protected \Magento\Backend\Model\Auth\Session $authSession,
    ) {
    }

    public function afterIsPasswordChangeForced(\Magento\User\Model\Backend\Config\ObserverConfig $subject, bool $result): bool
    {
        if ($this->authSession->getUser() && (bool)$this->authSession->getUser()->getData('allow_single_sign_on')) {
            return false;
        }

        return $result;
    }
}
