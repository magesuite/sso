<?php

namespace MageSuite\Sso\Plugin\Magento\User\Model\User;

class GoogleIdentityCheck
{
    public function __construct(
        protected \MageSuite\Sso\Service\LoginManagement $loginManagement
    ) {
    }

    public function aroundPerformIdentityCheck(\Magento\User\Model\User $subject, callable $proceed, $passwordString)
    {
        if ($subject->getData('allow_single_sign_on')) {
            return true;
        }

        return $proceed($passwordString);
    }
}
