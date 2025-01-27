<?php

declare(strict_types=1);

namespace MageSuite\Sso\Controller\Adminhtml\Sso;

class Index implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \MageSuite\Sso\Service\LoginManagement $loginManagement,
        protected \Magento\Framework\ObjectManagerInterface $objectManager,
        protected \Magento\Framework\Module\Manager $moduleManager
    ) {
    }

    public function execute()
    {
        $resultRedirect = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT);

        try {
            $this->loginManagement->execute();

            if ($this->moduleManager->isEnabled('Magento_TwoFactorAuth')) {
                $tfaSession = $this->objectManager->get(\Magento\TwoFactorAuth\Api\TfaSessionInterface::class);
                $tfaSession->grantAccess();
            }
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $resultRedirect->setPath('admin/dashboard/index');
    }
}
