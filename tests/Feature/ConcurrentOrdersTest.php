<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Dispara pedidos simultâneos de verdade (um processo PHP por pedido) contra POST /api/orders.
 * Só roda em MySQL: DB_CONNECTION=mysql DB_DATABASE=mini_erp_test php artisan test --filter=ConcurrentOrdersTest
 */
class ConcurrentOrdersTest extends TestCase
{
    use DatabaseMigrations; // commit real: os outros processos precisam enxergar os dados

    public function test_pedidos_simultaneos_nunca_vendem_mais_que_o_estoque(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Requer MySQL.');
        }

        $estoque = 3;
        $pedidos = 8; // cada um pede 1 unidade
        $token = User::factory()->create()->createToken('teste')->plainTextToken;
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['stock' => $estoque]);

        $largada = microtime(true) + 6; // folga para todos os processos subirem
        $processos = [];
        for ($i = 0; $i < $pedidos; $i++) {
            $processos[] = $this->iniciarPedido($token, $customer->id, $product->id, $largada);
        }

        $status = array_map(fn ($p) => $this->aguardar($p), $processos);

        $this->assertCount($estoque, array_keys($status, '201'), 'Pedidos aceitos: '.json_encode($status));
        $this->assertCount($pedidos - $estoque, array_keys($status, '422'), 'Pedidos recusados: '.json_encode($status));
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame($estoque, (int) DB::table('order_items')->sum('quantity'));
        $this->assertSame($estoque, DB::table('orders')->count()); // recusados não deixam pedido pela metade
    }

    private function iniciarPedido(string $token, int $customerId, int $productId, float $largada): array
    {
        $cmd = [PHP_BINARY, base_path('tests/Support/place_order.php'), $token, $customerId, $productId, 1, (string) $largada];
        // Os trabalhadores usam o mesmo banco deste teste.
        $env = array_merge(getenv(), [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => config('database.default'),
            'DB_DATABASE' => config('database.connections.mysql.database'),
        ]);
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path(), $env);

        return [$proc, $pipes];
    }

    private function aguardar(array $p): string
    {
        [$proc, $pipes] = $p;
        $out = trim(stream_get_contents($pipes[1]));
        $err = trim(stream_get_contents($pipes[2]));
        proc_close($proc);

        return $out !== '' ? $out : 'erro: '.$err;
    }
}
