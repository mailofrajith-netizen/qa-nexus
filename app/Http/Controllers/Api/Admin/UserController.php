<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\AuthController;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends ApiController
{
    /** GET /admin/users?role=customer&status=active&search=john&page=1 */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->latest('id');
        foreach (['role', 'status', 'kyc_status'] as $filter) {
            if ($value = $request->query($filter)) {
                $query->where($filter, $value);
            }
        }
        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%"));
        }

        return $this->paginated($query->paginate($this->perPage()), fn (User $u) => $u->toPublicArray());
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['user' => $user->toPublicArray()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['required', AuthController::passwordRule()],
        ]);

        $user = User::create($data + ['status' => 'active']);
        AuditLog::record('admin.user_created', $user, ['role' => $user->role]);

        return response()->json(['message' => 'User created successfully.', 'user' => $user->toPublicArray()], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:3', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'regex:/^[6-9]\d{9}$/'],
            'role' => ['sometimes', Rule::in(User::ROLES)],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        if ($user->id === $request->user()->id && (isset($data['role']) || isset($data['status']))) {
            throw new BusinessException('You cannot change your own role or status.', 'SELF_MODIFICATION_NOT_ALLOWED');
        }

        $user->update($data);
        if (($data['status'] ?? null) === 'inactive') {
            $user->tokens()->delete(); // force logout of API sessions
        }
        AuditLog::record('admin.user_updated', $user, $data);

        return response()->json(['message' => 'User updated successfully.', 'user' => $user->toPublicArray()]);
    }
}
