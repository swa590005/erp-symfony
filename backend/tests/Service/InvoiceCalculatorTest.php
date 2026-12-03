<?php
declare(strict_types=1);
namespace App\Tests\Service;

use App\Service\InvoiceCalculator;
use App\Service\StandardDiscount;
use PHPUnit\Framework\TestCase;

class InvoiceCalculatorTest extends TestCase
{

    private array $linesTotal = [
        ['lineTotal' => 5.00],
        ['lineTotal' => 2.00],
        ['lineTotal' => 13.50],
    ];
    private InvoiceCalculator $calculator;
    protected function setUp(): void
    {
        $this->calculator = new InvoiceCalculator(new StandardDiscount());
    }
    public function testInvoiceCalculatorTotals(): void
    {

        $result = $this->calculator->calculateInvoiceTotals($this->linesTotal);
        $this->assertSame(20.50, $result['netTotal']);
        $this->assertSame(1.02, $result['discountAmount']);
        $this->assertSame(3.70, $result['vatAmount']);
        $this->assertSame(23.18, $result['grossTotal']);
    }

    public function testInvoiceCalculatorWithEmptyArray(): void
    {

        $result = $this->calculator->calculateInvoiceTotals([]);
        $this->assertSame(0.0, $result['netTotal']);
        $this->assertSame(0.0, $result['discountAmount']);
        $this->assertSame(0.0, $result['vatAmount']);
        $this->assertSame(0.0, $result['grossTotal']);
    }

}
