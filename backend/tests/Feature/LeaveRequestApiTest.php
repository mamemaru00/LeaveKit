<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\LeaveRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;
use Tests\TestCase;

class LeaveRequestApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_get_own_leave_requests()
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $otherEmployee = User::factory()->create(['role' => 'employee']);
        
        // 自分の申請
        $ownRequest = LeaveRequest::factory()->create(['user_id' => $employee->id]);
        
        // 他人の申請
        $otherRequest = LeaveRequest::factory()->create(['user_id' => $otherEmployee->id]);

        $response = $this->actingAs($employee, 'sanctum')
            ->getJson('/api/leave-requests');

        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['id' => $ownRequest->id])
            ->assertJsonMissing(['id' => $otherRequest->id]);
    }

    public function test_admin_can_get_all_leave_requests()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee1 = User::factory()->create(['role' => 'employee']);
        $employee2 = User::factory()->create(['role' => 'employee']);

        $request1 = LeaveRequest::factory()->create(['user_id' => $employee1->id]);
        $request2 = LeaveRequest::factory()->create(['user_id' => $employee2->id]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/leave-requests');

        $response->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_admin_can_filter_leave_requests_by_status()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);

        LeaveRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending'
        ]);
        LeaveRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'approved'
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/leave-requests?status=pending');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_employee_can_create_leave_request()
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'annual_leave_days' => 20,
            'carryover_days' => 0
        ]);

        $requestData = [
            'start_date' => Carbon::tomorrow()->format('Y-m-d'),
            'end_date' => Carbon::tomorrow()->addDays(2)->format('Y-m-d'),
            'reason' => 'Personal leave'
        ];

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/leave-requests', $requestData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'user_id',
                'start_date',
                'end_date',
                'days',
                'reason',
                'status',
                'created_at'
            ])
            ->assertJson([
                'user_id' => $employee->id,
                'status' => 'pending',
                'reason' => 'Personal leave'
            ]);

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $employee->id,
            'start_date' => $requestData['start_date'],
            'end_date' => $requestData['end_date'],
            'status' => 'pending'
        ]);
    }

    public function test_leave_request_validates_required_fields()
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/leave-requests', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['start_date', 'end_date']);
    }

    public function test_leave_request_validates_date_order()
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $requestData = [
            'start_date' => Carbon::tomorrow()->addDays(5)->format('Y-m-d'),
            'end_date' => Carbon::tomorrow()->format('Y-m-d'),
        ];

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/leave-requests', $requestData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['end_date']);
    }

    public function test_leave_request_validates_future_dates()
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $requestData = [
            'start_date' => Carbon::yesterday()->format('Y-m-d'),
            'end_date' => Carbon::today()->format('Y-m-d'),
        ];

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/leave-requests', $requestData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['start_date']);
    }

    public function test_leave_request_validates_sufficient_remaining_days()
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'annual_leave_days' => 2,
            'carryover_days' => 0
        ]);

        // 既に承認済みの申請で残日数を消費
        LeaveRequest::factory()->create([
            'user_id' => $employee->id,
            'start_date' => Carbon::today()->addWeek()->format('Y-m-d'),
            'end_date' => Carbon::today()->addWeek()->format('Y-m-d'),
            'days' => 1,
            'status' => 'approved'
        ]);

        // 残り1日しかないのに3日申請しようとする
        $requestData = [
            'start_date' => Carbon::today()->addWeeks(2)->format('Y-m-d'),
            'end_date' => Carbon::today()->addWeeks(2)->addDays(2)->format('Y-m-d'),
        ];

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/leave-requests', $requestData);

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => 'Insufficient remaining leave days']);
    }

    public function test_admin_can_approve_leave_request()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        
        $request = LeaveRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending',
            'days' => 3
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/leave-requests/{$request->id}/approve");

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'approved',
                'approved_by' => [
                    'id' => $admin->id
                ]
            ]);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'status' => 'approved',
            'approved_by' => $admin->id
        ]);
    }

    public function test_employee_cannot_approve_leave_request()
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $otherEmployee = User::factory()->create(['role' => 'employee']);
        
        $request = LeaveRequest::factory()->create([
            'user_id' => $otherEmployee->id,
            'status' => 'pending'
        ]);

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson("/api/leave-requests/{$request->id}/approve");

        $response->assertStatus(403);
    }

    public function test_admin_can_reject_leave_request()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        
        $request = LeaveRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending'
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/leave-requests/{$request->id}/reject");

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'rejected'
            ]);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'status' => 'rejected'
        ]);
    }

    public function test_employee_can_cancel_own_pending_request()
    {
        $employee = User::factory()->create(['role' => 'employee']);
        
        $request = LeaveRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'pending'
        ]);

        $response = $this->actingAs($employee, 'sanctum')
            ->putJson("/api/leave-requests/{$request->id}", [
                'status' => 'cancelled'
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'cancelled'
            ]);
    }

    public function test_employee_cannot_modify_approved_request()
    {
        $employee = User::factory()->create(['role' => 'employee']);
        
        $request = LeaveRequest::factory()->create([
            'user_id' => $employee->id,
            'status' => 'approved'
        ]);

        $response = $this->actingAs($employee, 'sanctum')
            ->putJson("/api/leave-requests/{$request->id}", [
                'status' => 'cancelled'
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => '承認済みの申請は変更できません']);
    }

    public function test_admin_can_export_leave_requests()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        
        LeaveRequest::factory()->create(['user_id' => $employee->id]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/leave-requests-export');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_employee_cannot_export_leave_requests()
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $response = $this->actingAs($employee, 'sanctum')
            ->getJson('/api/leave-requests-export');

        $response->assertStatus(403);
    }

    public function test_overlapping_leave_requests_are_rejected()
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'annual_leave_days' => 20,
            'carryover_days' => 0
        ]);

        // 既存の申請
        LeaveRequest::factory()->create([
            'user_id' => $employee->id,
            'start_date' => '2025-12-20',
            'end_date' => '2025-12-22',
            'status' => 'approved'
        ]);

        // 重複する申請
        $requestData = [
            'start_date' => '2025-12-21',
            'end_date' => '2025-12-23',
        ];

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/leave-requests', $requestData);

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => 'The requested period overlaps with an existing leave request']);
    }

    public function test_single_day_leave_request()
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'annual_leave_days' => 20,
            'carryover_days' => 0
        ]);

        $requestData = [
            'start_date' => Carbon::tomorrow()->format('Y-m-d'),
            'end_date' => Carbon::tomorrow()->format('Y-m-d'),
            'reason' => 'Single day off'
        ];

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/leave-requests', $requestData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id', 'user_id', 'start_date', 'end_date', 'days', 'reason', 'status', 'created_at'
            ])
            ->assertJson([
                'days' => 1,
                'reason' => 'Single day off'
            ]);
    }
}