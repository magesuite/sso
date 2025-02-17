<?php

namespace MageSuite\Sso\Service;

class ReplacePasswordWithGoogleAuthNotice
{
    public function __construct(
        protected \Magento\Framework\View\LayoutInterface $layout
    ) {
    }

    public function execute(\Magento\Framework\Data\Form $form)
    {
        $currentUserVerificationFieldset = $form->getElement('current_user_verification_fieldset');
        $currentUserVerificationFieldset->removeField('current_password');

        $currentUserVerificationFieldset->addField(
            'current_password',
            'hidden',
            [
                'name' => 'current_password',
                'id' => 'current_password',
                'title' => __('Your Password'),
                'value' => '1'
            ]
        );

        $currentUserVerificationFieldset->addField(
            'google_sso',
            'note',
            [
                'text' => $this->layout
                    ->createBlock(\Magento\Framework\View\Element\Template::class)
                    ->setTemplate('MageSuite_Sso::auth_notice.phtml')->toHtml()
            ]
        );
    }
}
