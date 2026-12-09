<?php
declare(strict_types=1);
namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ArticleControllerTest extends WebTestCase
{
    public function testFoundArticle():void
    {
        $client = static::createClient();
        $client->request('GET', '/article/show/A-101BOL999');
        self::assertResponseIsSuccessful();

        self::assertSelectorTextContains('body', 'Bolts A-101BOL999 € 0,50');
    }

    public function testNotFoundArticle():void
    {
        $client = static::createClient();
        $client->request('GET', '/article/show/A-101BOL000');
        self::assertResponseStatusCodeSame(404);
    }
}
