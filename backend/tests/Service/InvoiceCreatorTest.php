<?php
declare(strict_types=1);
namespace App\Tests\Service;

use App\Entity\Invoice;
use App\Entity\PurchaseOrder;
use App\Entity\Supplier;
use App\Enum\PurchaseOrderStatus;
use App\Service\EmailNotifier;
use App\Service\InvoiceCreator;
use App\Service\PurchaseOrderCalculator;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class InvoiceCreatorTest extends TestCase
{
    private PurchaseOrderCalculator $purchaseOrderCalculator;
    private InvoiceCreator $creator;
    private EntityManagerInterface&MockObject $entityManager;
    private EmailNotifier $emailNotifier;
    protected function setUp(): void
    {
        $this->purchaseOrderCalculator = $this->createStub(PurchaseOrderCalculator::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->emailNotifier = $this->createMock(EmailNotifier::class);

        $this->creator = new InvoiceCreator($this->purchaseOrderCalculator, $this->entityManager, $this->emailNotifier);
    }
    public function testPurchaseOrderNotShipped(): void
    {

       $order = new PurchaseOrder();
       $order->setOrderNumber('PO-101');
       $this->entityManager->expects($this->never())->method('persist');
       $this->emailNotifier->expects($this->never())->method('sendEmail');
       $this->expectException(\DomainException::class);
       $this->expectExceptionMessage(sprintf('Order %s is not shipped', $order->getOrderNumber()));
       $this->creator->createFromOrder($order);

    }
    public function testOrderAlreadyInvoiced(): void
    {
        $order = new PurchaseOrder();
        $order->setOrderNumber('PO-101');
        $order->setStatus(PurchaseOrderStatus::Approved);
        $order->setStatus(PurchaseOrderStatus::Shipped);
        $order->setInvoice(new Invoice());
        $this->entityManager->expects($this->never())->method('persist');
        $this->emailNotifier->expects($this->never())->method('sendEmail');
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage(sprintf('Order %s is already invoiced', $order->getOrderNumber()));
        $this->creator->createFromOrder($order);

    }
    public function testCreateInvoice(): void
    {
        // 1. Arrange: a valid order (shipped, with a supplier)
        $supplier = new Supplier();
        $supplier = $supplier->setEmailAddress('sup@123.com');

        $order = new PurchaseOrder();
        $order->setOrderNumber('PO-101');
        $order->setSupplier($supplier);
        $order->setStatus(PurchaseOrderStatus::Approved);
        $order->setStatus(PurchaseOrderStatus::Shipped);

        // 2. Arrange: the stub's answer (same shape the service reads)
        $this->purchaseOrderCalculator->method('calculateOrderTotal')->willReturn(
            [
                'invoiceTotals' => [
                    'netTotal' => 20.50,
                    'discountAmount' => 1.02,
                    'vatAmount' => 3.70,
                    'grossTotal'=>23.18
                ]
            ]
        );

        // 3. Arrange: what MUST happen (checked when the test ends)
        $this->entityManager->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(Invoice::class));
        $this->entityManager->expects($this->once())
            ->method('flush');
        $this->emailNotifier->expects($this->once())->method('sendEmail')
            ->with('sup@123.com', 23.18, 'INV-PO-101');

        //Act
        $invoice = $this->creator->createFromOrder($order);

        // Assert : check the result
        $this->assertSame('INV-PO-101', $invoice->getInvoiceNumber());
        $this->assertSame('23.18', $invoice->getGrossTotal());
        $this->assertSame('19.00', $invoice->getVatRate());
        $this->assertSame('20.5', $invoice->getNetTotal());
        $this->assertSame('3.7', $invoice->getVatAmount());
        $this->assertSame('1.02', $invoice->getDiscountAmount());
        $this->assertSame($order, $invoice->getPurchaseOrder());
        $this->assertSame(
            (new \DateTimeImmutable())->format('Y-m-d'),
            $invoice->getInvoiceDate()->format('Y-m-d')
        );
    }

}
