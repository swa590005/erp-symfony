<?php
declare(strict_types=1);
namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PurchaseOrderControllerTest extends WebTestCase
{
    public function testApproveOrder(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/purchase-order/show/PO-101');

        $form = $crawler->selectButton('Approve')->form();
        $client->submit($form);

        self::assertResponseRedirects('/purchase-order/show/PO-101');
        $client->followRedirect();

        self::assertSelectorTextContains('body', 'Status changed successfully');
        self::assertSelectorTextContains('body', 'Order Status : approved');
    }

    public function testShipPendingOrder(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/purchase-order/show/PO-101');
        $form = $crawler->selectButton('Ship')->form();
        $client->submit($form);
        self::assertResponseRedirects('/purchase-order/show/PO-101');
        $client->followRedirect();

        self::assertSelectorTextContains('body', 'Cannot transition from pending to shipped');
        self::assertSelectorTextContains('body', 'Order Status : pending');
    }

    public function testCreateInvoice(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/purchase-order/show/PO-101');

        $form = $crawler->selectButton('Approve')->form();
        $client->submit($form);
        self::assertResponseRedirects('/purchase-order/show/PO-101');
        $crawler = $client->followRedirect();


        $form = $crawler->selectButton('Ship')->form();
        $client->submit($form);
        self::assertResponseRedirects('/purchase-order/show/PO-101');
        $crawler = $client->followRedirect();


        $form = $crawler->selectButton('Create Invoice')->form();
        $client->submit($form);
        self::assertResponseRedirects('/purchase-order/show/PO-101');
        $client->followRedirect();

        self::assertSelectorTextContains('body', 'Invoice Created successfully');
        self::assertSelectorTextContains('body', 'Order Invoice : INV-PO-101');
    }
    public function testOrderAlreadyInvoiced(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/purchase-order/show/PO-101');
        $form = $crawler->selectButton('Approve')->form();
        $client->submit($form);
        self::assertResponseRedirects('/purchase-order/show/PO-101');
        $crawler = $client->followRedirect();

        $form = $crawler->selectButton('Ship')->form();
        $client->submit($form);
        self::assertResponseRedirects('/purchase-order/show/PO-101');
        $crawler = $client->followRedirect();

        $form = $crawler->selectButton('Create Invoice')->form();
        $client->submit($form);
        self::assertResponseRedirects('/purchase-order/show/PO-101');
        $crawler = $client->followRedirect();

        $form = $crawler->selectButton('Create Invoice')->form();
        $client->submit($form);
        self::assertResponseRedirects('/purchase-order/show/PO-101');
        $client->followRedirect();

        self::assertSelectorTextContains('body', 'Order PO-101 is already invoiced');
        self::assertSelectorTextContains('body', 'Order Invoice : INV-PO-101');
    }
}
