<?php

declare(strict_types=1);

namespace MageSuite\Sso\Controller\Adminhtml\Sso;

class Index implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \MageSuite\Sso\Model\SsoSessionManager $ssoSessionManagement,
    ) {
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $resultRedirect = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT);

        try {
            $this->ssoSessionManagement->loginUser();
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $resultRedirect->setPath('admin/dashboard/index');
    }
}
