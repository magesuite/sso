<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\User\Model\User;

class PreventStandardLogin
{
    public function __construct(
        protected \MageSuite\Sso\Model\Validator\SsoUserValidator $ssoUserValidator,
    ) {
    }

    public function beforeVerifyIdentity(\Magento\User\Model\User $subject): void
    {
        if ($this->ssoUserValidator->validate($subject)) {
            throw new \Magento\Framework\Exception\AuthenticationException(
                __('Login is restricted to Single Sign-On.')
            );
        }
    }
}
