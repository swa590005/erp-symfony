<?php
declare(strict_types=1);
namespace App\Controller;

use App\Enum\PurchaseOrderStatus;
use App\Repository\PurchaseOrderRepository;
use App\Service\InvoiceCreator;
use App\Service\PurchaseOrderCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class PurchaseOrderController extends AbstractController
{
    #[Route('/purchase/order', name: 'app_purchase_order')]
    public function index(): Response
    {
        return $this->render('purchase_order/index.html.twig', [
            'controller_name' => 'PurchaseOrderController',
        ]);
    }

    /**
     * Shows one purchase order with its lines, line totals and gross total.
     *
     * Totals are calculated by PurchaseOrderCalculator, not stored.
     *
     * @throws NotFoundHttpException if no purchase order has this order number
     */
    #[Route('/purchase-order/show/{orderNumber}', name: 'app_purchase_order_show')]
    public function show(
        string $orderNumber,
        PurchaseOrderRepository $purchaseOrderRepository,
        PurchaseOrderCalculator $purchaseOrderCalculator): Response
    {
        $purchaseOrder = $purchaseOrderRepository->findOneByOrderNumber($orderNumber);
        if ($purchaseOrder === null) {
            throw $this->createNotFoundException('Purchase order not found');
        }
        $orderLines = $purchaseOrderCalculator->calculateOrderTotal($purchaseOrder);
        return $this->render('purchase_order/show.html.twig', [
            'controller_name' => 'PurchaseOrderController',
            'purchaseOrder' => $purchaseOrder,
            'totals' => $orderLines
        ]);
    }


    /**
     * Shows a budget estimate for order lines, with each line total
     * rounded up to whole euros.
     *
     * Uses #[Autowire] to get RoundedLineTotalCalculator instead of the default calculator
     * from services.yaml.
     * Totals are calculated by PurchaseOrderCalculator, not stored.
     *
     * @throws NotFoundHttpException if no purchase order has this order number
     */
    #[Route('/purchase-order/budget/{orderNumber}', name: 'app_purchase_order_budget')]
    public function orderBudget(
        string $orderNumber,
        #[Autowire(service: 'app.purchase_order_calculator.budget')]
        PurchaseOrderCalculator $purchaseOrderCalculator,
        PurchaseOrderRepository $purchaseOrderRepository): Response
    {
        $purchaseOrder = $purchaseOrderRepository->findOneByOrderNumber($orderNumber);
        if ($purchaseOrder === null) {
            throw $this->createNotFoundException('Purchase order not found');
        }
        $orderLines = $purchaseOrderCalculator->calculateOrderTotal($purchaseOrder);
        return $this->render('purchase_order/budget.html.twig', [
            'controller_name' => 'Budget estimate',
            'purchaseOrder' => $purchaseOrder,
            'totals' => $orderLines
        ]);
    }

    /**
     * Handles the "Approve", "ship", "cancel" button on the purchase order page.
     *
     * Checks the CSRF token first, so forged requests from other websites are
     * rejected before the order is even loaded.
     * then changes the order status.
     * PurchaseOrder::setStatus() checks whether the transition is allowed.
     * Shows a success or error flash message and redirects back to the order page.
     *
     * @throws AccessDeniedHttpException if the CSRF token is invalid
     * @throws NotFoundHttpException if no purchase order has this order number
     */
    #[Route('/purchase-order/{orderNumber}/status/{status}', name: 'app_purchase_order_status', methods: ['POST'])]
    public function changeStatus(
        string $orderNumber,
        PurchaseOrderRepository $purchaseOrderRepository,
        PurchaseOrderStatus $status,
        EntityManagerInterface $entityManager,
        Request $request,
    ): Response {
        $token = $request->getPayload()->getString('_token');
        if(!$this->isCsrfTokenValid('change-order-status', $token)) {
            throw new AccessDeniedHttpException('CSRF token invalid');
        }
        $purchaseOrder = $purchaseOrderRepository->findOneByOrderNumber($orderNumber);
        if ($purchaseOrder === null) {
            throw $this->createNotFoundException('Purchase order not found');
        }
        try {
            $purchaseOrder->setStatus($status);
            $entityManager->flush();
            $this->addFlash('success', 'Status changed successfully');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('app_purchase_order_show', ['orderNumber' => $orderNumber]);
    }

    /**
     * Handles the "Create Invoice" button on the purchase order page.
     *
     * Checks the CSRF token first. It has its own id ('create-invoice'), so a
     * token from the status buttons cannot be used to create an invoice.
     * Delegates the work to InvoiceCreator. Shows a success or error flash
     * message and redirects back to the order page.
     *
     * @throws AccessDeniedHttpException if the CSRF token is invalid
     * @throws NotFoundHttpException if no purchase order has this order number
     */
    #[Route('/purchase-order/{orderNumber}/invoice', name: 'app_purchase_order_invoice', methods: ['POST'])]
    public function createInvoice(
        string $orderNumber,
        InvoiceCreator $invoiceCreator,
        PurchaseOrderRepository $purchaseOrderRepository, Request $request): Response
    {
        $token = $request->getPayload()->getString('_token');
        if(!$this->isCsrfTokenValid('create-invoice', $token)) {
            throw new AccessDeniedHttpException('CSRF token invalid');
        }
        $purchaseOrder = $purchaseOrderRepository->findOneByOrderNumber($orderNumber);
        if ($purchaseOrder === null) {
            throw $this->createNotFoundException('Purchase order not found');
        }
        try {
            $invoiceCreator->createFromOrder($purchaseOrder);
            $this->addFlash('success', 'Invoice Created successfully');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_purchase_order_show', ['orderNumber' => $orderNumber]);
    }
}
