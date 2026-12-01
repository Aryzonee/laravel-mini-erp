<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index()
    {
        return OrderResource::collection(Order::with('items')->latest()->paginate(max(1, min(request()->integer('per_page', 15), 100))));
    }

    public function show(Order $order)
    {
        return new OrderResource($order->load('items'));
    }

    public function store(StoreOrderRequest $request)
    {
        // Se qualquer exceção sair daqui, o Laravel desfaz tudo (rollback).
        $order = DB::transaction(function () use ($request) {
            $order = Order::create(['customer_id' => $request->customer_id]);
            $total = 0;

            foreach ($request->items as $item) {
                // lockForUpdate trava a linha: pedidos simultâneos esperam a vez.
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);

                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Estoque insuficiente para {$product->name} (disponível: {$product->stock}).",
                    ]);
                }

                $product->decrement('stock', $item['quantity']);
                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                ]);
                $total += $product->price * $item['quantity'];
            }

            $order->update(['total' => $total]);

            return $order;
        });

        return (new OrderResource($order->refresh()->load('items')))->response()->setStatusCode(201);
    }
}
