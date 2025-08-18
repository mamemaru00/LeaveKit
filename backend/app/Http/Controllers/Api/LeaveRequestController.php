<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use App\Models\LeaveRequest;
use App\Models\User;
class LeaveRequestController extends Controller
{

    /**
     * 有給申請一覧取得
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = LeaveRequest::with(['user:id,name,email', 'approver:id,name']);

        // フィルタリング
        if (!$user->isAdmin()) {
            // 従業員は自分の申請のみ
            $query->where('user_id', $user->id);
        } else {
            // 管理者は全体を参照可能
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }
            if ($request->has('user_id')) {
                $query->where('user_id', $request->user_id);
            }
            if ($request->has('year')) {
                $year = $request->year;
                $query->whereYear('start_date', $year);
            }
        }

        $leaveRequests = $query->orderBy('created_at', 'desc')->get();

        return response()->json($leaveRequests->map(function ($request) {
            return [
                'id' => $request->id,
                'user_id' => $request->user_id,
                'user' => [
                    'id' => $request->user->id,
                    'name' => $request->user->name,
                    'email' => $request->user->email,
                ],
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'days' => $request->days,
                'reason' => $request->reason,
                'status' => $request->status,
                'approved_by' => $request->approver ? [
                    'id' => $request->approver->id,
                    'name' => $request->approver->name,
                ] : null,
                'approved_at' => $request->approved_at?->format('Y-m-d H:i:s'),
                'created_at' => $request->created_at->format('Y-m-d H:i:s'),
            ];
        }));
    }


    /**
     * 有給申請作成
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:255',
        ]);

        $user = $request->user();
        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);
        
        // 日数計算（平日のみ）
        $days = $this->calculateBusinessDays($startDate, $endDate);
        
        // 有給残日数チェック
        $usedDays = $user->leaveRequests()
            ->where('status', 'approved')
            ->sum('days');
        $remainingDays = $user->annual_leave_days + $user->carryover_days - $usedDays;
        
        if ($days > $remainingDays) {
            return response()->json([
                'message' => 'Insufficient remaining leave days',
                'errors' => ['general' => ['Insufficient remaining leave days']]
            ], 422);
        }
        
        // 重複チェック
        $overlapping = LeaveRequest::where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->where('status', '!=', 'rejected')
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate])
                    ->orWhere(function ($q) use ($startDate, $endDate) {
                        $q->where('start_date', '<=', $startDate)
                          ->where('end_date', '>=', $endDate);
                    });
            })
            ->exists();
            
        if ($overlapping) {
            return response()->json([
                'message' => 'The requested period overlaps with an existing leave request',
                'errors' => ['general' => ['The requested period overlaps with an existing leave request']]
            ], 422);
        }
        
        $leaveRequest = LeaveRequest::create([
            'user_id' => $user->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => $days,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return response()->json([
            'id' => $leaveRequest->id,
            'user_id' => $leaveRequest->user_id,
            'start_date' => $leaveRequest->start_date,
            'end_date' => $leaveRequest->end_date,
            'days' => $leaveRequest->days,
            'reason' => $leaveRequest->reason,
            'status' => $leaveRequest->status,
            'created_at' => $leaveRequest->created_at,
        ], 201);
    }

    /**
     * 有給申請詳細取得
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $leaveRequest = LeaveRequest::with(['user:id,name,email', 'approver:id,name'])
            ->findOrFail($id);

        $user = $request->user();

        // 従業員は自分の申請のみ参照可能
        if (!$user->isAdmin() && $leaveRequest->user_id !== $user->id) {
            return response()->json(['message' => 'アクセス権限がありません'], 403);
        }

        return response()->json([
            'id' => $leaveRequest->id,
            'user_id' => $leaveRequest->user_id,
            'user' => [
                'id' => $leaveRequest->user->id,
                'name' => $leaveRequest->user->name,
                'email' => $leaveRequest->user->email,
            ],
            'start_date' => $leaveRequest->start_date->format('Y-m-d'),
            'end_date' => $leaveRequest->end_date->format('Y-m-d'),
            'days' => $leaveRequest->days,
            'reason' => $leaveRequest->reason,
            'status' => $leaveRequest->status,
            'approved_by' => $leaveRequest->approver ? [
                'id' => $leaveRequest->approver->id,
                'name' => $leaveRequest->approver->name,
            ] : null,
            'approved_at' => $leaveRequest->approved_at?->format('Y-m-d H:i:s'),
            'created_at' => $leaveRequest->created_at->format('Y-m-d H:i:s'),
        ]);
    }


    /**
     * 有給申請更新（キャンセルなど）
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        $user = $request->user();

        // 従業員は自分の申請のみ更新可能
        if (!$user->isAdmin() && $leaveRequest->user_id !== $user->id) {
            return response()->json(['message' => 'アクセス権限がありません'], 403);
        }

        // 承認済みの申請は更新不可
        if ($leaveRequest->status === 'approved') {
            return response()->json(['message' => '承認済みの申請は変更できません'], 422);
        }

        // 従業員はキャンセルのみ可能
        if (!$user->isAdmin()) {
            $request->validate([
                'status' => 'required|in:cancelled',
            ]);

            $leaveRequest->update(['status' => 'cancelled']);
        } else {
            // 管理者の場合は日付変更等も可能
            $request->validate([
                'start_date' => 'date|after_or_equal:today',
                'end_date' => 'date|after_or_equal:start_date',
                'reason' => 'nullable|string|max:255',
                'status' => 'in:pending,cancelled',
            ]);

            $updateData = [];
            if ($request->has('start_date') && $request->has('end_date')) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                $days = LeaveRequest::calculateWorkdays($startDate, $endDate);

                // 重複チェック（自分の申請は除外）
                if (LeaveRequest::hasOverlappingRequest($leaveRequest->user_id, $startDate, $endDate, $leaveRequest->id)) {
                    return response()->json([
                        'message' => '同じ期間で既に申請または承認済みの有給があります'
                    ], 422);
                }

                $updateData['start_date'] = $startDate;
                $updateData['end_date'] = $endDate;
                $updateData['days'] = $days;
            }

            if ($request->has('reason')) $updateData['reason'] = $request->reason;
            if ($request->has('status')) $updateData['status'] = $request->status;

            $leaveRequest->update($updateData);
        }

        $leaveRequest->load(['user:id,name,email', 'approver:id,name']);

        return response()->json([
            'id' => $leaveRequest->id,
            'user_id' => $leaveRequest->user_id,
            'start_date' => $leaveRequest->start_date->format('Y-m-d'),
            'end_date' => $leaveRequest->end_date->format('Y-m-d'),
            'days' => $leaveRequest->days,
            'reason' => $leaveRequest->reason,
            'status' => $leaveRequest->status,
            'approved_by' => $leaveRequest->approver ? [
                'id' => $leaveRequest->approver->id,
                'name' => $leaveRequest->approver->name,
            ] : null,
            'approved_at' => $leaveRequest->approved_at?->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 有給申請承認
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        if (!$user->isAdmin()) {
            return response()->json(['message' => '管理者権限が必要です'], 403);
        }

        $leaveRequest = LeaveRequest::with('user')->findOrFail($id);

        if ($leaveRequest->status !== 'pending') {
            return response()->json(['message' => '承認待ち状態の申請のみ承認できます'], 422);
        }

        // 有給残日数の再チェック
        if ($leaveRequest->user->remaining_leave_days < $leaveRequest->days) {
            return response()->json([
                'message' => '申請者の有給残日数が不足しています'
            ], 422);
        }

        $leaveRequest->update([
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        $leaveRequest->load(['user:id,name,email', 'approver:id,name']);

        return response()->json([
            'id' => $leaveRequest->id,
            'user_id' => $leaveRequest->user_id,
            'start_date' => $leaveRequest->start_date->format('Y-m-d'),
            'end_date' => $leaveRequest->end_date->format('Y-m-d'),
            'days' => $leaveRequest->days,
            'reason' => $leaveRequest->reason,
            'status' => $leaveRequest->status,
            'approved_by' => [
                'id' => $leaveRequest->approver->id,
                'name' => $leaveRequest->approver->name,
            ],
            'approved_at' => $leaveRequest->approved_at->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 有給申請却下
     */
    public function reject(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        if (!$user->isAdmin()) {
            return response()->json(['message' => '管理者権限が必要です'], 403);
        }

        $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $leaveRequest = LeaveRequest::findOrFail($id);

        if ($leaveRequest->status !== 'pending') {
            return response()->json(['message' => '承認待ち状態の申請のみ却下できます'], 422);
        }

        $updateData = [
            'status' => 'rejected',
        ];

        if ($request->has('reason')) {
            $updateData['reason'] = $request->reason;
        }

        $leaveRequest->update($updateData);

        $leaveRequest->load(['user:id,name,email']);

        return response()->json([
            'id' => $leaveRequest->id,
            'user_id' => $leaveRequest->user_id,
            'start_date' => $leaveRequest->start_date->format('Y-m-d'),
            'end_date' => $leaveRequest->end_date->format('Y-m-d'),
            'days' => $leaveRequest->days,
            'reason' => $leaveRequest->reason,
            'status' => $leaveRequest->status,
        ]);
    }

    /**
     * CSVエクスポート
     */
    public function export(Request $request)
    {
        $user = $request->user();

        if (!$user->isAdmin()) {
            return response()->json(['message' => '管理者権限が必要です'], 403);
        }

        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'year' => 'nullable|integer|min:2020|max:2030',
            'status' => 'nullable|in:pending,approved,rejected,cancelled',
        ]);

        $query = LeaveRequest::with(['user:id,name,email', 'approver:id,name']);

        // フィルタリング
        if ($request->has('from') && $request->has('to')) {
            $query->whereBetween('start_date', [$request->from, $request->to]);
        } elseif ($request->has('year')) {
            $query->whereYear('start_date', $request->year);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $leaveRequests = $query->orderBy('start_date', 'desc')->get();

        // CSV データの生成
        $csvData = [];
        $csvData[] = [
            '社員ID',
            '社員名',
            'メールアドレス',
            '申請開始日',
            '申請終了日',
            '日数',
            '理由',
            '承認状況',
            '承認者',
            '承認日',
            '申請日',
        ];

        foreach ($leaveRequests as $request) {
            $csvData[] = [
                $request->user->id,
                $request->user->name,
                $request->user->email,
                $request->start_date->format('Y/m/d'),
                $request->end_date->format('Y/m/d'),
                $request->days,
                $request->reason ?? '',
                $this->getStatusLabel($request->status),
                $request->approver ? $request->approver->name : '',
                $request->approved_at ? $request->approved_at->format('Y/m/d H:i') : '',
                $request->created_at->format('Y/m/d H:i'),
            ];
        }

        $filename = 'leave_requests_' . date('Ymd') . '.csv';

        return response()->streamDownload(function () use ($csvData) {
            $handle = fopen('php://output', 'w');
            
            // BOM付きUTF-8で出力
            fwrite($handle, "\xEF\xBB\xBF");
            
            foreach ($csvData as $row) {
                fputcsv($handle, $row);
            }
            
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * ステータスラベルを取得
     */
    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => '承認待ち',
            'approved' => '承認済み',
            'rejected' => '却下',
            'cancelled' => 'キャンセル',
            default => $status,
        };
    }
    
    /**
     * 平日の日数を計算
     */
    private function calculateBusinessDays(Carbon $start, Carbon $end): int
    {
        $days = 0;
        $current = $start->copy();
        
        while ($current <= $end) {
            if ($current->isWeekday()) {
                $days++;
            }
            $current->addDay();
        }
        
        return $days;
    }
}
