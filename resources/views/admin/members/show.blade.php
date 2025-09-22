@extends('adminlte::page')

@section('title', 'Detail Anggota')

@section('content_header')
    <h1>Detail Anggota</h1>
@stop

@section('content')
    <div class="container-fluid">

        {{-- TOP: QR kiri + Nama besar kanan --}}
        <div class="card mb-4">
            <div class="card-body">
                <div class="row align-items-center">
                    {{-- QR + tombol unduh --}}
                    <div class="col-md-3 d-flex flex-column align-items-center mb-3 mb-md-0">
                        @if ($member->qr_code_path)
                            <img src="{{ $member->qr_code_path }}" alt="QR {{ $member->name }}"
                                class="img-fluid border rounded" style="max-width:220px;">

                            <a href="{{ $member->qr_code_path }}" class="btn btn-primary btn-sm mt-2"
                                download="{{ \Illuminate\Support\Str::slug($member->name) }}.svg">
                                Unduh QR
                            </a>
                        @else
                            <div class="alert alert-warning">QR Code belum tersedia.</div>
                        @endif
                    </div>


                    {{-- Nama besar --}}
                    <div class="col-md-9">
                        <h2 class="display-5 mb-0" style="font-weight: 600;">
                            {{ $member->name }}
                        </h2>
                        <h3 class="h4 text-muted mt-1">
                            @if ($member->nickname)
                                {{ $member->nickname }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        {{-- INFO ANGGOTA --}}
        <div class="card mb-4">
            <div class="card-header"><strong>Informasi Anggota</strong></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Nomor HP</small>
                        <div class="h5 mb-0">{{ $member->phone ?? '-' }}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Alamat</small>
                        <div class="h5 mb-0">{{ $member->address ?? '-' }}</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Tanggal Lahir</small>
                        <div class="h5 mb-0">
                            @if ($member->birth_date)
                                {{ \Carbon\Carbon::parse($member->birth_date)->translatedFormat('d F Y') }}
                            @else
                                -
                            @endif
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <small class="text-muted d-block">Tipe</small>
                        <span class="badge badge-{{ $member->type === 'pelayan' ? 'primary' : 'secondary' }} h5 mb-0">
                            {{ ucfirst($member->type) }}
                        </span>
                    </div>
                    <div class="col-md-12">
                        <small class="text-muted d-block">Keterangan</small>
                        <div class="h5 mb-0">{{ $member->description ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- RINGKASAN KEHADIRAN --}}
        <div class="card mb-4">
            <div class="card-header"><strong>Ringkasan Kehadiran</strong></div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-4 mb-3">
                        <div class="text-muted">Kehadiran Terakhir</div>
                        <div class="h5 mb-0">
                            @if ($lastAttendance)
                                <span class="badge badge-success">
                                    {{ \Carbon\Carbon::parse($lastAttendance)->translatedFormat('d F Y') }}
                                </span>
                            @else
                                <span class="badge badge-secondary">Belum pernah hadir</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="text-muted">Tingkat Kehadiran (10 Ibadah Terakhir)</div>
                        <div class="h4 mb-0">{{ $attendanceRateLast10 }}%</div>
                        {{-- Indikator sederhana --}}
                        <div class="progress mt-2" style="height: 8px;">
                            <div class="progress-bar bg-info" role="progressbar"
                                style="width: {{ $attendanceRateLast10 }}%;" aria-valuenow="{{ $attendanceRateLast10 }}"
                                aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="text-muted">Total Kehadiran</div>
                        <div class="h4 mb-0">{{ $member->attendanceRecords()->count() }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- RIWAYAT IBADAH (PAGINASI) --}}
        <div class="card">
            <div class="card-header"><strong>Riwayat Ibadah</strong></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 140px;">Tanggal</th>
                                <th>Judul Ibadah</th>
                                <th style="width: 140px;" class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sermons as $sermon)
                                @php
                                    $attended = in_array($sermon->id, $attendedSermonIds);
                                    $isLast =
                                        $lastAttendance &&
                                        \Carbon\Carbon::parse($sermon->date)->isSameDay($lastAttendance);
                                @endphp
                                <tr class="{{ $isLast ? 'table-success' : '' }}">
                                    <td>{{ \Carbon\Carbon::parse($sermon->date)->translatedFormat('d F Y') }}</td>
                                    <td>{{ $sermon->title }}</td>
                                    <td class="text-center">
                                        @if ($attended)
                                            <span class="badge badge-success">Hadir</span>
                                        @else
                                            <span class="badge badge-danger">Tidak Hadir</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Belum ada riwayat ibadah.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-3">
                    {{ $sermons->links() }}
                </div>
            </div>
        </div>

    </div>
@stop
