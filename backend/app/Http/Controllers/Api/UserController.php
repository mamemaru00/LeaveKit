<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Models\User;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!$request->user()->isAdmin()) {
                return response()->json(['message' => '管理者権限が必要です'], 403);
            }
            return $next($request);
        })->except(['show', 'update']);
    }

    /**
     * ユーザー一覧取得
     */
    public function index(): JsonResponse
    {
        $users = User::select([
            'id', 'name', 'email', 'role', 
            'annual_leave_days', 'carryover_days', 'created_at'
        ])->get();

        $usersWithRemainingDays = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'annual_leave_days' => $user->annual_leave_days,
                'carryover_days' => $user->carryover_days,
                'remaining_days' => $user->remaining_leave_days,
                'created_at' => $user->created_at,
            ];
        });

        return response()->json($usersWithRemainingDays);
    }

    /**
     * ユーザー新規作成
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:employee,admin',
            'annual_leave_days' => 'integer|min:0|max:40',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'annual_leave_days' => $request->annual_leave_days ?? 20,
            'carryover_days' => 0,
        ]);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'annual_leave_days' => $user->annual_leave_days,
            'carryover_days' => $user->carryover_days,
        ], 201);
    }

    /**
     * ユーザー詳細取得
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        
        // 従業員は自分の情報のみ取得可能
        if (!$request->user()->isAdmin() && $request->user()->id != $user->id) {
            return response()->json(['message' => 'アクセス権限がありません'], 403);
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'annual_leave_days' => $user->annual_leave_days,
            'carryover_days' => $user->carryover_days,
            'remaining_days' => $user->remaining_leave_days,
            'created_at' => $user->created_at,
        ]);
    }

    /**
     * ユーザー情報更新
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        
        // 従業員は自分の情報の限定的な更新のみ可能
        if (!$request->user()->isAdmin() && $request->user()->id != $user->id) {
            return response()->json(['message' => 'アクセス権限がありません'], 403);
        }

        if ($request->user()->isAdmin()) {
            // 管理者は全ての項目を更新可能
            $request->validate([
                'name' => 'string|max:100',
                'email' => ['email', Rule::unique('users')->ignore($user->id)],
                'password' => 'string|min:8',
                'role' => 'in:employee,admin',
                'annual_leave_days' => 'integer|min:0|max:40',
                'carryover_days' => 'integer|min:0|max:20',
            ]);

            $updateData = [];
            if ($request->has('name')) $updateData['name'] = $request->name;
            if ($request->has('email')) $updateData['email'] = $request->email;
            if ($request->has('password')) $updateData['password'] = Hash::make($request->password);
            if ($request->has('role')) $updateData['role'] = $request->role;
            if ($request->has('annual_leave_days')) $updateData['annual_leave_days'] = $request->annual_leave_days;
            if ($request->has('carryover_days')) $updateData['carryover_days'] = $request->carryover_days;
        } else {
            // 従業員は名前とパスワードのみ更新可能
            $request->validate([
                'name' => 'string|max:100',
                'password' => 'string|min:8',
            ]);

            $updateData = [];
            if ($request->has('name')) $updateData['name'] = $request->name;
            if ($request->has('password')) $updateData['password'] = Hash::make($request->password);
        }

        $user->update($updateData);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'annual_leave_days' => $user->annual_leave_days,
            'carryover_days' => $user->carryover_days,
            'remaining_days' => $user->remaining_leave_days,
        ]);
    }

    /**
     * ユーザー削除
     */
    public function destroy(string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        
        // 自分自身は削除できない
        if (auth()->id() == $user->id) {
            return response()->json(['message' => '自分自身を削除することはできません'], 400);
        }

        $user->delete();

        return response()->json(null, 204);
    }
}
