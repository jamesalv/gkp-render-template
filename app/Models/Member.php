<?php

namespace App\Models;

use App\Services\QrCodeService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasUuids;

    // Table name in Supabase
    protected $table = 'members';

    // Fields you can fill
    protected $fillable = ['name', 'nickname', 'phone', 'address', 'birth_date', 'last_attendance', 'qr_code_path', 'type', 'description'];

    // Attributes to cast
    protected $casts = [
        'birth_date' => 'date',
        'last_attendance' => 'date',
    ];

    // Primary Key Settings
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;

    // Relationships
    public function attendanceRecords()
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function followUpRecords()
    {
        return $this->hasMany(FollowUpRecord::class);
    }

    // QRCode relate codes
    public function generateQrCode()
    {
        $qrCodeService = new QrCodeService();
        $qrCodeUrl = $qrCodeService->generateAndStore($this->id, $this->name);

        if ($qrCodeUrl) {
            $this->update(['qr_code_path' => $qrCodeUrl]);
            return true;
        }

        return false;
    }

    public function deleteQrCode()
    {
        $qrCodeService = new QrCodeService();

        if ($qrCodeService->deleteQrCode($this->qr_code_path)) {
            $this->update(['qr_code_path' => null]);
            return true;
        }
        return false;
    }

    public function hasQrCode(): bool
    {
        return !empty($this->qr_code_path);
    }

    public function getQrCodeDisplayAttribute(): string
    {
        $qrCodeService = new QrCodeService();
        return $qrCodeService->generateForDisplay($this->id);
    }
}
