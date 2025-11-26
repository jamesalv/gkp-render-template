<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AttendanceRecordController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'uuid', 'exists:members,id'],
            'sermon_id' => ['required', 'uuid', 'exists:sermons,id'],
        ]);

        try {
            return DB::transaction(function () use ($data) {
                // Idempotency gate in DB via unique index (member_id, sermon_id).
                if (AttendanceRecord::hasAttended($data['member_id'], $data['sermon_id'])) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Member has already checked in.'
                    ], 422);
                }

                $record = AttendanceRecord::create([
                    'member_id' => $data['member_id'],
                    'sermon_id' => $data['sermon_id'],
                ]);

                $record->member->update(['last_attendance' => now()]);

                // Optional: close any open follow-ups for this member here.

                $record->load('member');

                return response()->json([
                    'status' => 'success',
                    'message' => 'Check-in successful!',
                    'data' => [
                        'attendance_record_id' => $record->id,
                        'member_id' => $record->member_id,
                        'member_name' => $record->member->name ?? 'N/A',
                        'sermon_id' => $record->sermon_id,
                        'checkin_time' => $record->checkin_time->format('H:i:s'),
                    ]
                ], 201);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            // Likely unique constraint violation from race condition
            return response()->json([
                'status' => 'error',
                'message' => 'Member has already checked in.'
            ], 422);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AttendanceRecord $attendanceRecord): JsonResponse
    {
        try {
            $attendanceRecord->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Attendance record deleted successfully.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete attendance record.'
            ], 500);
        }
    }
}
