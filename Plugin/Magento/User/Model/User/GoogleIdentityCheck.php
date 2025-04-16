<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\User\Model\User;

class GoogleIdentityCheck
{
    public function __construct(
        protected \MageSuite\Sso\Model\SsoSessionManager $ssoSessionManager,
    ) {
    }

    public function aroundPerformIdentityCheck(\Magento\User\Model\User $subject, callable $proceed, $passwordString)
    {
        if (!$this->ssoSessionManager->isLoggedBySso()) {
            return $proceed($passwordString);
        }

        if ($passwordString !== $this->ssoSessionManager->getSsoToken()) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Unable to authenticate user.'));
        }

        return $subject;
    }
}
