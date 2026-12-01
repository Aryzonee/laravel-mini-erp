<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Só roda em MySQL (no SQLite o lockForUpdate não faz nada):
 * DB_CONNECTION=mysql DB_DATABASE=mini_erp_test php artisan test --filter=StockLockTest
 */
class StockLockTest extends TestCase
{
    use DatabaseMigrations; // commit real: a 2ª conexão precisa enxergar os dados

    public function test_lock_for_update_bloqueia_segunda_conexao(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Requer MySQL.');
        }

        $product = Product::factory()->create(['stock' => 1]);

        config(['database.connections.segunda' => config('database.connections.mysql')]);
        $segunda = DB::connection('segunda');
        $segunda->statement('SET SESSION innodb_lock_wait_timeout = 1');

        DB::beginTransaction();
        Product::lockForUpdate()->findOrFail($product->id); // conexão A trava a linha

        try {
            $segunda->table('products')->where('id', $product->id)->lockForUpdate()->first();
            $this->fail('A segunda conexão deveria esperar o lock e estourar o timeout.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
        } finally {
            DB::rollBack();
        }

        // Liberado o lock, a segunda conexão consegue ler a linha.
        $this->assertNotNull($segunda->table('products')->where('id', $product->id)->lockForUpdate()->first());
    }
}
