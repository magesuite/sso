<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\Integration\Block\Adminhtml\Integration\Edit\Tab\Info;

class GoogleAuthVerifier
{
    public function __construct(
        protected \Magento\Backend\Model\Auth\Session $authSession,
        protected \MageSuite\Sso\Service\ReplacePasswordWithGoogleAuthNotice $replacePasswordWithGoogleAuthNotice
    ) {
    }

    public function beforeGetFormHtml(\Magento\Integration\Block\Adminhtml\Integration\Edit\Tab\Info $subject): void
    {
        if (!(bool)$this->authSession->getUser()->getData('allow_single_sign_on')) {
            return;
        }

        $this->replacePasswordWithGoogleAuthNotice->execute($subject->getForm());
    }
}
