@extends('layouts.app')

{{-- Set the page title --}}
@section('content_header_title', 'Manajemen Jemaat')
{{-- Define the header action --}}
@section('header_action')
    <div class="col-sm-6 d-flex justify-content-end gap-2">
        <form method="POST" action="{{ route('admin.followups.run') }}" class="me-2">
            @csrf
            {{-- optional toggle to notify --}}
            <input type="hidden" name="notify" value="0">
            <button type="submit" class="btn btn-info">
                <i class="fas fa-heart"></i> Cek Anjangsana
            </button>
        </form>

        {{-- Example: Run & Notify (optional second button) --}}
        <form method="POST" action="{{ route('admin.followups.run') }}" class="me-2">
            @csrf
            <input type="hidden" name="notify" value="1">
            <input type="text" name="to" value="whatsapp:+62xxxx">
            <button type="submit" class="btn btn-warning">
                <i class="fas fa-bell"></i> Cek & Kirim Ringkasan
            </button>
        </form>

        <a href="{{ route('admin.members.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Jemaat
        </a>
    </div>
@endsection

{{-- Main content body --}}
@section('content_body')
    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            {{ session('warning') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-times-circle mr-2"></i>
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-tabs">
                <div class="card-header p-0 pt-1">
                    {{-- Tab Navigation --}}
                    <ul class="nav nav-tabs" id="member-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="active-members-tab" data-toggle="pill" href="#active-members"
                                role="tab" aria-controls="active-members" aria-selected="true">Daftar Jemaat</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="dummy-data-tab" data-toggle="pill" href="#dummy-data" role="tab"
                                aria-controls="dummy-data" aria-selected="false">Daftar Anjangsana</a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    {{-- Search Bar --}}
                    <div class="mb-4">
                        <form method="GET" class="form-inline">
                            <div class="input-group" style="width: 450px;">
                                <input type="text" name="search" class="form-control" placeholder="Cari nama anggota..."
                                    value="{{ request('search') }}">
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-default">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    {{-- Tab Content --}}
                    <div class="tab-content" id="member-tabs-content">
                        {{-- Tab 1: Active Members List --}}
                        <div class="tab-pane fade show active" id="active-members" role="tabpanel"
                            aria-labelledby="active-members-tab">
                            @if ($members->isEmpty())
                                <div class="empty-state text-center py-5">
                                    <div class="mb-4">
                                        <i class="fas fa-users fa-4x text-muted"></i>
                                    </div>
                                    <h4 class="text-muted mb-3">Belum Ada Data Jemaat</h4>
                                    <p class="text-muted mb-4">Mulai tambahkan anggota jemaat untuk melihat daftar
                                        kehadiran mereka.
                                    </p>
                                    <a href="{{ route('admin.members.create') }}" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Tambah Jemaat Baru
                                    </a>
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Nama</th>
                                                <th>Nama Panggilan</th>
                                                <th>Tipe</th>
                                                <th>Nomor Telepon</th>
                                                <th>Kehadiran Terakhir</th>
                                                <th width="150">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($members as $member)
                                                <tr>
                                                    <td>
                                                        <strong>{{ $member->name }}</strong>
                                                    </td>
                                                    <td>
                                                        @if ($member->nickname)
                                                            {{ $member->nickname }}
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="badge bg-{{ $member->type === 'member' ? 'primary' : 'success' }}">
                                                            {{ ucfirst($member->type) }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @if ($member->phone)
                                                            <a href="tel:{{ $member->phone }}" class="text-decoration-none">
                                                                <i class="fas fa-phone me-1"></i>{{ $member->phone }}
                                                            </a>
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($member->last_attendance)
                                                            <span class="text-success">
                                                                <i class="fas fa-calendar-check me-1"></i>
                                                                {{ $member->last_attendance->format('d M Y') }}
                                                            </span>
                                                        @else
                                                            <span class="text-warning">
                                                                <i class="fas fa-calendar-times me-1"></i>
                                                                Belum pernah hadir
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <a href="{{ route('admin.members.show', $member) }}"
                                                                class="btn btn-info btn-sm" title="Lihat Detail">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="{{ route('admin.members.edit', $member) }}"
                                                                class="btn btn-warning btn-sm" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <button class="btn btn-danger btn-sm" title="Hapus"
                                                                onclick="confirmDelete('{{ $member->id }}', '{{ $member->name }}')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                        <form id="delete-form-{{ $member->id }}"
                                                            action="{{ route('admin.members.destroy', $member) }}"
                                                            method="POST" style="display: none;">
                                                            @csrf
                                                            @method('DELETE')
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-center mt-4">
                                    {{ $members->links() }}
                                </div>
                            @endif
                        </div>

                        {{-- Tab 2: Follow-Up List --}}
                        <div class="tab-pane fade" id="dummy-data" role="tabpanel" aria-labelledby="dummy-data-tab">
                            @forelse ($followUpRecords as $record)
                                @if ($loop->first)
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped table-hover">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th>Nama</th>
                                                    <th>Nomor Telepon</th>
                                                    <th>Ditambahkan Sejak</th>
                                                    <th>Kehadiran Terakhir</th>
                                                    <th>Catatan</th>
                                                    <th width="150">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                @endif
                                <tr>
                                    <td>
                                        <strong>{{ $record->member->name ?? 'Nama tidak ditemukan' }}</strong>
                                    </td>
                                    <td>
                                        @if ($record->member->phone)
                                            <a href="tel:{{ $record->member->phone }}" class="text-decoration-none">
                                                <i class="fas fa-phone me-1"></i>{{ $record->member->phone }}
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $record->created_at->diffForHumans() }}</td>
                                    <td>
                                        @if ($record->member && $record->member->last_attendance)
                                            <span class="text-danger">
                                                <i class="fas fa-calendar-check me-1"></i>
                                                {{ $record->member->last_attendance->format('d M Y') }}
                                            </span>
                                        @else
                                            <span class="text-warning">
                                                <i class="fas fa-calendar-times me-1"></i>
                                                Belum pernah hadir
                                            </span>
                                        @endif
                                    <td><small>{{ $record->notes }}</small></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('admin.members.show', $record->member) }}"
                                                class="btn btn-info btn-sm" title="Lihat Detail Jemaat">
                                                <i class="fas fa-user"></i>
                                            </a>
                                            {{-- You can add a manual delete/close button here if needed --}}
                                        </div>
                                    </td>
                                </tr>
                                @if ($loop->last)
                                    </tbody>
                                    </table>
                        </div>
                        @endif
                    @empty
                        <div class="empty-state text-center py-5">
                            <div class="mb-4">
                                <i class="fas fa-check-circle fa-4x text-success"></i>
                            </div>
                            <h4 class="text-muted mb-3">Tidak Ada Jemaat yang Perlu Di-follow Up</h4>
                            <p class="text-muted mb-4">Semua jemaat telah hadir dalam satu bulan terakhir. Kerja bagus!</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        </div>
    </section>

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Hapus
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <i class="fas fa-user-times fa-3x text-danger mb-3"></i>
                        <h6>Apakah Anda yakin ingin menghapus jemaat ini?</h6>
                        <p class="text-muted mb-0">
                            <strong id="memberName"></strong>
                        </p>
                        <small class="text-danger">Tindakan ini tidak dapat dibatalkan!</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Batal
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                        <i class="fas fa-trash me-1"></i>Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>
@stop

{{-- Add custom styles --}}
@section('css')
    <style>
        .empty-state {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            margin: 20px 0;
            padding: 40px 20px;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.03);
        }

        .btn-group .btn {
            margin-right: 2px;
        }

        .btn-group .btn:last-child {
            margin-right: 0;
        }

        .badge {
            font-size: 0.75em;
        }

        .modal-content {
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .modal-header.bg-danger {
            border-bottom: none;
        }

        .modal-footer {
            border-top: 1px solid #dee2e6;
            background-color: #f8f9fa;
        }

        /* Ensure tabs are clickable */
        .nav-tabs .nav-link {
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .btn-group {
                flex-direction: column;
            }

            .btn-group .btn {
                margin-bottom: 2px;
                margin-right: 0;
            }

            .table-responsive {
                font-size: 0.875rem;
            }
        }
    </style>
@endsection

{{-- Add custom JavaScript --}}
@section('js')
    <script>
        let memberIdToDelete = null;

        function confirmDelete(memberId, memberName) {
            memberIdToDelete = memberId;
            document.getElementById('memberName').textContent = memberName;

            // Show modal using Bootstrap 5
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
            deleteModal.show();
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (memberIdToDelete) {
                // Submit the hidden form
                document.getElementById('delete-form-' + memberIdToDelete).submit();
            }
        });

        // Reset member ID when modal is closed
        document.getElementById('deleteModal').addEventListener('hidden.bs.modal', function() {
            memberIdToDelete = null;
        });
    </script>
@endsection
