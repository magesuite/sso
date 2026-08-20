<?php

declare(strict_types=1);

namespace MageSuite\Sso\Service;

class Authentication
{
    public const SSO_TOKEN = 'sso_token';

    public function __construct(
        protected \Magento\Backend\Model\Auth\Session $authSession,
        protected \Magento\Framework\Module\Manager $moduleManager,
        protected \MageSuite\Sso\Model\Validator\SsoUserValidator $ssoUserValidator,
        protected \Magento\TwoFactorAuth\Api\TfaSessionInterface $tfaSession,
        protected \Magento\User\Model\ResourceModel\User $userResource
    ) {
    }

    public function authorize(\Magento\User\Api\Data\UserInterface $user): void
    {
        if (!$this->ssoUserValidator->validate($user)) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('User is not allowed to login via SSO')
            );
        }

        $this->authSession->setUser($user);
        $this->authSession->setData(self::SSO_TOKEN, $user->getSsoToken());
        $this->authSession->processLogin();
        $this->userResource->recordLogin($user);
        $this->bypassTwoFactorAuth();
    }

    protected function bypassTwoFactorAuth(): void
    {
        if (!$this->moduleManager->isEnabled('Magento_TwoFactorAuth')) {
            return;
        }

        $this->tfaSession->grantAccess();
    }
}
