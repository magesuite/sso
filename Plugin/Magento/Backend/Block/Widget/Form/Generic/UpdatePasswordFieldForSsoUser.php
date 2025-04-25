<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\Backend\Block\Widget\Form\Generic;

class UpdatePasswordFieldForSsoUser
{
    public function __construct(
        protected \MageSuite\Sso\Service\ReplacePasswordWithGoogleAuthNotice $replacePasswordWithGoogleAuthNotice
    ) {
    }

    public function beforeGetFormHtml(\Magento\Backend\Block\Widget\Form\Generic $subject): void
    {
        $this->replacePasswordWithGoogleAuthNotice->execute($subject->getForm());
    }
}
