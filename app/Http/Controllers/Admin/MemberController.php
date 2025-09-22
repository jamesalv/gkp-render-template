<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;
use App\Models\FollowUpRecord;
use Carbon\Carbon;
use App\Models\Sermon;
use App\Models\AttendanceRecord;
use PhpOption\None;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    private function validateMember()
    {
        return [
            'name' => 'required|string|max:255',
            "nickname" => 'nullable|string|max:100',
            'phone' => 'required|string|max:15',
            'type' => 'required|in:jemaat,pelayan',
            'address' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date|before_or_equal:today',
            'description' => 'nullable|string|max:500',
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $search = request('search');

        $members = Member::when($search, function ($query, $search) {
            // Use trigram similarity search instead of basic LIKE
            $searchTerm = trim($search);
            
            return $query->whereRaw(
                'similarity(immutable_unaccent(lower(name)), immutable_unaccent(lower(?))) > 0.3 
                 OR similarity(immutable_unaccent(lower(nickname)), immutable_unaccent(lower(?))) > 0.3
                 OR immutable_unaccent(lower(name)) ILIKE immutable_unaccent(lower(?))
                 OR immutable_unaccent(lower(nickname)) ILIKE immutable_unaccent(lower(?))',
                [$searchTerm, $searchTerm, "%{$searchTerm}%", "%{$searchTerm}%"]
            )->orderByRaw(
                'GREATEST(
                    similarity(immutable_unaccent(lower(name)), immutable_unaccent(lower(?))),
                    similarity(immutable_unaccent(lower(nickname)), immutable_unaccent(lower(?)))
                ) DESC',
                [$searchTerm, $searchTerm]
            );
        })
            ->when(!$search, function ($query) {
                // Only apply default ordering when not searching
                return $query->latest('created_at');
            })
            ->paginate(10);

        // Add this query to get the follow-up records
        $followUpRecords = FollowUpRecord::with('member')
            ->where('status', false)
            ->latest('created_at')
            ->get();

        return view('admin.members.index', [
            'members' => $members,
            'followUpRecords' => $followUpRecords,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.members.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate($this->validateMember());
        $member = Member::create($request->all());

        // Generate QR code
        $qrCodeGenerated = $member->generateQrCode();

        if ($qrCodeGenerated) {
            return redirect()->route('admin.members.index')
                ->with('success', 'Anggota berhasil ditambahkan dan QR Code telah dibuat.');
        } else {
            return redirect()->route('admin.members.index')
                ->with('warning', 'Anggota berhasil ditambahkan namun QR Code gagal dibuat. Silakan coba generate ulang.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Member $member)
    {
        Carbon::setLocale('id');

        // Last attendance
        $lastAttendance = $member->last_attendance ?: null;

        // Last 10 sermons attendance rate
        $last10Sermons = Sermon::whereDate('date', '<=', now('Asia/Jakarta')->toDateString())
            ->orderBy('date', 'desc')
            ->take(10)
            ->get();

        $last10Ids = $last10Sermons->pluck('id');
        $attendedInLast10 = AttendanceRecord::where('member_id', $member->id)
            ->whereIn('sermon_id', $last10Ids)
            ->count();

        $attendanceRateLast10 = $last10Sermons->count() > 0
            ? round(($attendedInLast10 / $last10Sermons->count()) * 100)
            : 0;

        // 3) Tabel semua ibadah (hanya yang sudah terjadi), 10 per halaman
        $sermons = Sermon::whereDate('date', '<=', now('Asia/Jakarta')->toDateString())
            ->orderBy('date', 'desc')
            ->paginate(10);

        // Untuk menandai hadir/tidak di tabel, kirim set ID ibadah yang pernah dihadiri member
        $attendedSermonIds = AttendanceRecord::where('member_id', $member->id)
            ->pluck('sermon_id')
            ->toArray();

        return view('admin.members.show', [
            'member' => $member,
            'lastAttendance' => $lastAttendance,
            'attendanceRateLast10' => $attendanceRateLast10,
            'sermons' => $sermons,
            'attendedSermonIds' => $attendedSermonIds,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Member $member)
    {
        return view('admin.members.edit', compact('member'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Member $member)
    {
        $request->validate($this->validateMember());
        $member->update($request->all());
        return redirect()->route('admin.members.index')->with('success', 'Member updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Member $member)
    {
        // Delete QR code first
        $member->deleteQrCode();

        // Then delete member
        $member->delete();

        return redirect()->route('admin.members.index')
            ->with('success', 'Anggota berhasil dihapus.');
    }

    // Testing
    public function generateQr(Member $member)
    {
        $generated = $member->generateQrCode();

        if ($generated) {
            return back()->with('success', 'QR Code berhasil dibuat.');
        }

        return back()->with('error', 'Gagal membuat QR Code.');
    }

    public function deleteQr(Member $member)
    {
        $deleted = $member->deleteQrCode();

        if ($deleted) {
            return back()->with('success', 'QR Code berhasil dihapus.');
        }

        return back()->with('error', 'Gagal menghapus QR Code.');
    }

    /**
     * AJAX: search members by name/phone (for manual attendance).
     * Returns a small JSON payload suitable for the Blade search UI.
     */
    public function search(Request $request)
    {
        $q = trim($request->get('q', ''));
        $sermonId = $request->get('sermon_id'); // optional: to hide already checked-in members

        if (mb_strlen($q) < 2) {
            return response()->json(['data' => []]);
        }

        $query = Member::query();

        // Use trigram search with fuzzy matching
        $query->whereRaw(
            'similarity(immutable_unaccent(lower(name)), immutable_unaccent(lower(?))) > 0.3 
             OR similarity(immutable_unaccent(lower(nickname)), immutable_unaccent(lower(?))) > 0.3
             OR immutable_unaccent(lower(name)) ILIKE immutable_unaccent(lower(?))
             OR immutable_unaccent(lower(nickname)) ILIKE immutable_unaccent(lower(?))',
            [$q, $q, "%{$q}%", "%{$q}%"]
        );

        // Optional: exclude those who already checked-in for this sermon
        if (!empty($sermonId)) {
            $query->whereDoesntHave('attendanceRecords', function ($att) use ($sermonId) {
                $att->where('sermon_id', $sermonId);
            });
        }

        $members = $query
            ->orderByRaw(
                'GREATEST(
                    similarity(immutable_unaccent(lower(name)), immutable_unaccent(lower(?))),
                    similarity(immutable_unaccent(lower(nickname)), immutable_unaccent(lower(?)))
                ) DESC',
                [$q, $q]
            )
            ->limit(15)
            ->get(['id', 'name', 'nickname']);

        return response()->json([
            'data' => $members->map(fn($m) => [
                'id'    => $m->id,
                'name'  => $m->name,
                'nickname' => $m->nickname,
            ]),
        ]);
    }
}