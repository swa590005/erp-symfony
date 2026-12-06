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

    public function testChangeStatusWithoutStatus(): void
    {
        $client = static::createClient();
        $client->request('POST',
            '/api/purchase-orders/PO-101/status',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['other'=> 'value'])
        );
        self::assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('Status text cannot be empty', $data['error']);

    }
    public function testChangeStatusWithInvalidStatus(): void
    {
        $client = static::createClient();
        $client->request('POST',
        '/api/purchase-orders/PO-101/status',
        server: ['CONTENT_TYPE' => 'application/json'],
        content: json_encode(['status'=> 'delivered'])
        );
        self::assertResponseStatusCodeSame(422);
        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('Purchase order status not valid', $data['error']);
    }

    public function testApprovedOrder(): void
    {
        $client = static::createClient();
        $client->request('POST',
        '/api/purchase-orders/PO-101/status',
        server: ['CONTENT_TYPE' => 'application/json'],
        content: json_encode(['status'=> 'approved'])
        );
        self::assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('PO-101', $data['orderNumber']);
        self::assertSame('approved', $data['status']);
    }

    public function testChangeStatusOrderNotFound(): void
    {
        $client = static::createClient();
        $client->request('POST',
        '/api/purchase-orders/PO-999/status',
        server: ['CONTENT_TYPE' => 'application/json'],
        content: json_encode(['status'=> 'approved'])
        );
        self::assertResponseStatusCodeSame(404);
        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('Purchase order not found', $data['error']);
    }

    public function testChangeStatusNotAllowed(): void
    {
        $client = static::createClient();
        $client->request('POST',
        '/api/purchase-orders/PO-101/status',
        server: ['CONTENT_TYPE' => 'application/json'],
        content: json_encode(['status'=> 'shipped'])
        );
        self::assertResponseStatusCodeSame(409);
        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('Cannot transition from pending to shipped', $data['error']);
    }
}
