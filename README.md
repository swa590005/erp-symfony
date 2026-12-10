# ERP Purchasing & Invoicing

A small ERP module for purchasing and invoicing, built with Symfony 7.4.

## Features

- **Articles:** browse the articles and look up a single article by its article number
- **Suppliers:** browse the suppliers and add a new supplier via the API
- **Purchase orders:** view an order and change status by allowed steps (Pending → Approved → Shipped)
- **Budget estimate:** view an order's costs with line totals rounded up to whole euros
- **Invoices:** create an invoice only when the order is shipped (only once per order), with discount and 19% VAT, then email the supplier
- **CSV export:** download all invoices in CSV format
- **REST API:** view orders, change status, create invoices and create suppliers via JSON

## Tech stack

- Symfony 7.4
- PHP 8.3
- MySQL 8.0
- Doctrine
- Twig
- PHPUnit 12
- Docker (PHP, nginx, MySQL)

## Database tables

```
supplier 1 ──── * purchase_order 1 ──── * purchase_order_line * ──── 1 article
                        │
                        1
                        │
                      0..1
                     invoice
```

`1` = one, `*` = many, `0..1` = none or one.

- A supplier has many purchase orders.
- A purchase order has many order lines, and each line points to one article.
- A purchase order has at most one invoice.

## Getting started

You need Docker with Docker Compose.

```bash
git clone https://github.com/swa590005/erp-symfony.git
cd erp-symfony
docker-compose up -d
docker-compose exec php composer install
docker-compose exec php php bin/console doctrine:migrations:migrate --no-interaction
docker-compose exec php php bin/console doctrine:fixtures:load --no-interaction
```

Open http://localhost:8080/article in the browser.

## Running tests

The tests use a separate database, `erp_test`. Set it up once:

```bash
docker-compose exec db mysql -uroot -proot -e "GRANT ALL PRIVILEGES ON \`erp_test\`.* TO 'erp'@'%';"
docker-compose exec php php bin/console doctrine:database:create --env=test
docker-compose exec php php bin/console doctrine:migrations:migrate --env=test --no-interaction
docker-compose exec php php bin/console doctrine:fixtures:load --env=test --no-interaction
```

Run the tests:

```bash
docker-compose exec php bin/phpunit
```

## Pages and API

| Method | URL | What it does |
|---|---|---|
| GET | `/article` | List all articles |
| GET | `/article/show/{articleNumber}` | Show one article |
| GET | `/supplier` | List all suppliers |
| GET | `/purchase-order/show/{orderNumber}` | Show an order with buttons to change status and create an invoice |
| GET | `/purchase-order/budget/{orderNumber}` | Budget estimate for an order |
| GET | `/invoice/download` | Download all invoices as CSV |
| GET | `/api/purchase-orders` | List orders (JSON) |
| GET | `/api/purchase-orders/{orderNumber}` | Show one order with its lines (JSON) |
| POST | `/api/purchase-orders/{orderNumber}/status` | Change status, body `{"status": "approved"}` |
| POST | `/api/purchase-orders/{orderNumber}/invoice` | Create an invoice (201, or 409 if not allowed) |
| POST | `/api/suppliers` | Create a supplier (201, or 422 with validation errors) |

## Design decisions

- **Price snapshot:** each order line keeps its own unit price, so the old order total does not change when the article price changes later.
- **Status rules in the entity:** the allowed steps live in the `PurchaseOrderStatus` enum, and `PurchaseOrder::setStatus()` checks them. The HTML page and the API both use the same rule, and nobody can skip it.
- **Invoice rules in one service:** `InvoiceCreator` checks that the order is shipped and not invoiced yet, so the HTML page and the API both use it. The HTML page shows the error as a message, the API returns it as JSON with status 409.
- **API JSON built by hand:** the API returns only the fields I chose, not the whole entity. This avoids a circular loop (order → lines → order), and renaming a PHP property does not break API clients.
- **Separate test database:** functional tests run on `erp_test`, and each test is rolled back at the end. Every test starts with the same data, so the tests do not depend on each other.

## Not included

- Login and user roles
- Payments
- Cancelling a wrong invoice (Stornorechnung)
- Exact money maths: totals use `float` with `round()`. A real ERP would use a money library.
