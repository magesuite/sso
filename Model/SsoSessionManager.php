<?php

declare(strict_types=1);

namespace MageSuite\Sso\Model;

class SsoSessionManager
{
    public function __construct(
        protected \Magento\Backend\Model\Auth\Session $authSession,
        protected \MageSuite\Sso\Service\SsoUserProvider $ssoUserProvider,
        protected \MageSuite\Sso\Service\Authentication $authentication,
        protected \MageSuite\Sso\Helper\Configuration $configuration
    ) {
    }

    public function isLoggedBySso(): bool
    {
       return !empty($this->getSsoToken());
    }

    public function getSsoToken(): ?string
    {
        return $this->authSession->getData(\MageSuite\Sso\Service\Authentication::SSO_TOKEN);
    }

    public function loginUser(): void
    {
        if (!$this->configuration->isEnabled() || $this->authSession->isLoggedIn()) {
            return;
        }

        $user = $this->ssoUserProvider->get();
        $this->authentication->authorize($user);
    }

    public function getAuthUrl(): string
    {
        return $this->ssoUserProvider->getClient()->createAuthUrl();
    }
}
