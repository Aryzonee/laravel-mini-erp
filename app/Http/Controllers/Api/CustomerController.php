<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function index()
    {
        return CustomerResource::collection(Customer::paginate(max(1, min(request()->integer('per_page', 15), 100))));
    }

    public function store(StoreCustomerRequest $request)
    {
        return new CustomerResource(Customer::create($request->validated()));
    }

    public function show(Customer $customer)
    {
        return new CustomerResource($customer);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());

        return new CustomerResource($customer);
    }

    public function destroy(Customer $customer)
    {
        Gate::authorize('delete', $customer);

        if ($customer->orders()->exists()) {
            return response()->json(['message' => 'Cliente possui pedidos e não pode ser excluído.'], 409);
        }

        $customer->delete();

        return response()->noContent();
    }
}
