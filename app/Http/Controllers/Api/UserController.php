<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', User::class);

        return UserResource::collection(User::paginate(max(1, min(request()->integer('per_page', 15), 100))));
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();

        $user = new User(collect($data)->except('role')->all()); // 'role' não é fillable
        $user->role = $data['role'];
        $user->save();

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(User $user)
    {
        Gate::authorize('view', $user);

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();

        if ($request->user()->is($user) && ($data['role'] ?? 'admin') !== 'admin') {
            return response()->json(['message' => 'Você não pode remover o próprio perfil de administrador.'], 409);
        }

        $user->fill(collect($data)->except('role')->all());
        if (isset($data['role'])) {
            $user->role = $data['role'];
        }
        $user->save();

        // Senha ou perfil mudou: os tokens antigos deixam de valer.
        if (isset($data['password']) || isset($data['role'])) {
            $user->tokens()->delete();
        }

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user)
    {
        Gate::authorize('delete', $user);

        if ($request->user()->is($user)) {
            return response()->json(['message' => 'Você não pode excluir o próprio usuário.'], 409);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}
