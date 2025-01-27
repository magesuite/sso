<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\User\Model\User;

class PreventStandardLogin
{
    public function __construct(
        protected \Magento\User\Model\ResourceModel\User $userResource,
        protected \MageSuite\Sso\Helper\Configuration $configuration
    ) {}

    public function beforeAuthenticate(\Magento\User\Model\User $subject, string $username, string $password): void
    {
        if (!$this->configuration->isEnabled()) {
            return;
        }

        $user = $this->userResource->loadByUsername($username);

        if (!empty($user['allow_single_sign_on'])) {
            throw new \Magento\Framework\Exception\AuthenticationException(
                __('Login is restricted to Single Sign-On.')
            );
        }
    }
}
