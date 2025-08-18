<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\User;
class AuthController extends Controller
{

    /**
     * ユーザーログイン
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    /**
     * ユーザーログアウト
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'ログアウトしました'], 200);
    }

    /**
     * ユーザー情報取得
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // 使用済み有給日数を計算
        $usedDays = $user->leaveRequests()
            ->where('status', 'approved')
            ->sum('days');
        
        $remainingDays = $user->annual_leave_days + $user->carryover_days - $usedDays;
        
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'annual_leave_days' => $user->annual_leave_days,
            'carryover_days' => $user->carryover_days,
            'remaining_days' => $remainingDays,
        ]);
    }
}
