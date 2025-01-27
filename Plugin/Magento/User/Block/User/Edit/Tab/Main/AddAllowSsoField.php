<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\User\Block\User\Edit\Tab\Main;

class AddAllowSsoField
{
    public function __construct(
        protected \Magento\Framework\Registry $registry
    ) {}

    public function beforeGetFormHtml(\Magento\User\Block\User\Edit\Tab\Main $subject)
    {
        $form = $subject->getForm();

        if (!is_object($form)) {
            return;
        }

        $fieldset = $form->addFieldset('sso_fieldset', ['legend' => __('Single Sign On')]);
        $fieldset->addField(
            'allow_single_sign_on',
            'select',
            [
                'name' => 'allow_single_sign_on',
                'label' => __('Is enabled?'),
                'title' => __('Is enabled?'),
                'disabled' => true,
                'values' => [['value' => 0, 'label' => __('No')], ['value' => 1, 'label' => __('Yes')]],
            ]
        );

        $form->addValues(
            [
                'allow_single_sign_on' => $this->registry->registry('permissions_user')->getData('allow_single_sign_on'),
            ]
        );

        $subject->setForm($form);
    }
}
