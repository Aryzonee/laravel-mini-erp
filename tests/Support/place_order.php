<?php

// Processo-trabalhador do ConcurrentOrdersTest: faz UM POST /api/orders por processo PHP,
// com conexão própria ao banco, e imprime o status HTTP.
// Uso: php place_order.php <token> <customer_id> <product_id> <quantidade> <instante_de_largada>

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../../vendor/autoload.php';

[, $token, $customerId, $productId, $quantity, $start] = $argv;

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);

// Todos os processos já subiram; esperam a mesma largada para disputar o estoque ao mesmo tempo.
while (microtime(true) < (float) $start) {
    usleep(500);
}

$request = Request::create('/api/orders', 'POST', [], [], [], [
    'CONTENT_TYPE' => 'application/json',
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => "Bearer {$token}",
], json_encode([
    'customer_id' => (int) $customerId,
    'items' => [['product_id' => (int) $productId, 'quantity' => (int) $quantity]],
]));

echo $kernel->handle($request)->getStatusCode();
