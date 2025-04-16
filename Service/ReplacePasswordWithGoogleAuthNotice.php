<?php

declare(strict_types=1);

namespace MageSuite\Sso\Service;

class ReplacePasswordWithGoogleAuthNotice
{
    public const CURRENT_USER_VERIFICATION_FIELDSET_ID = 'current_user_verification_fieldset';
    public const CURRENT_PASSWORD_ELEMENT_ID = 'current_password';

    public function __construct(
        protected \Magento\Framework\View\LayoutInterface $layout,
        protected \MageSuite\Sso\Model\SsoSessionManager $ssoSessionManager,
    ) {
    }

    public function execute(\Magento\Framework\Data\Form $form): void
    {
        if (!$this->ssoSessionManager->isLoggedBySso()) {
            return;
        }

        $fieldset = $form->getElement(self::CURRENT_USER_VERIFICATION_FIELDSET_ID);

        if (!$fieldset) {
            return;
        }

        $fieldset->getForm()->getElement(self::CURRENT_PASSWORD_ELEMENT_ID)
            ->setType(\Magento\Ui\Component\Form\Element\Hidden::NAME)
            ->setValue($this->ssoSessionManager->getSsoToken());

        $fieldset->addField(
            'sso_auth_notice',
            'note',
            [
                'text' => $this->layout
                    ->createBlock(\MageSuite\Sso\Block\Adminhtml\Sso\AuthNotice::class)
                    ->toHtml()
            ]
        );
    }
}
