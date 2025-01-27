<?php

declare(strict_types=1);

namespace MageSuite\Sso\ViewModel;

class GoogleAccountData implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(
        protected \MageSuite\Sso\Service\LoginManagement $loginManagement
    ) {
    }

    public function getGoogleLoginUrl(): string
    {
        return $this->loginManagement->getClient()->createAuthUrl();
    }
}
