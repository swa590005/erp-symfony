<?php
declare(strict_types=1);
namespace App\Tests\Controller\Api;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PurchaseOrderApiControllerTest extends WebTestCase
{
    public function testShowOrder(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/purchase-orders/PO-101');

        self::assertResponseStatusCodeSame(200);
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('PO-101', $data['orderNumber']);
        self::assertSame('S-101', $data['supplierNumber']);
    }

    public function testShowOrderNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/purchase-orders/PO-999');
        self::assertResponseStatusCodeSame(404);

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('Purchase order not found', $data['error']);
    }
}
