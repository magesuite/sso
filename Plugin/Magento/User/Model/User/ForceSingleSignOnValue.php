<?php

declare(strict_types=1);

namespace MageSuite\Sso\Plugin\Magento\User\Model\User;

class ForceSingleSignOnValue
{
    public function __construct(
        protected \MageSuite\Sso\Helper\Configuration $configuration
    ) {}

    public function beforeSave(\Magento\User\Model\User $subject)
    {
        if (!$this->configuration->isEnabled() || !$subject->getEmail()) {
            return;
        }

        foreach ($this->configuration->getWhitelistedEmailDomains() as $whitelistedEmailDomain) {
            if (!str_ends_with($subject->getEmail(), $whitelistedEmailDomain)) {
                continue;
            }

            $subject->setData('allow_single_sign_on', 1);
        }
    }
}
