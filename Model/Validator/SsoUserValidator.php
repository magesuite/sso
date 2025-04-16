<?php
declare(strict_types=1);

namespace MageSuite\Sso\Model\Validator;

class SsoUserValidator
{
    public function __construct(
        protected \MageSuite\Sso\Helper\Configuration $configuration
    ) {
    }

    public function validate(\Magento\User\Api\Data\UserInterface $user): bool
    {
        if (!$this->configuration->isEnabled()) {
            return false;
        }

        $userEmail = (string)$user->getEmail();

        if (empty($userEmail)) {
            return false;
        }

        [$emailUser, $emailDomain] = explode('@', $userEmail, 2);


        return in_array($emailDomain, $this->configuration->getWhitelistedEmailDomains());
    }
}
