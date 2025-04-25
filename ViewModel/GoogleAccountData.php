<?php

declare(strict_types=1);

namespace MageSuite\Sso\ViewModel;

class GoogleAccountData implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(
        protected \MageSuite\Sso\Model\SsoSessionManager $ssoSessionManager,
    ) {
    }

    public function getGoogleLoginUrl(): string
    {
        return $this->ssoSessionManager->getAuthUrl();
    }
}
