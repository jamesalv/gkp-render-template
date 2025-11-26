@extends('layouts.app')

{{-- Set the page title --}}
@section('content_header_title', 'Absensi Ibadah')

{{-- Main content body --}}
@section('content_body')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><strong>Ibadah:</strong> {{ $sermon->title }} ({{ $sermon->date->format('d F Y') }})</h3>
        </div>
        <div class="card-body">
            <div class="row">
                {{-- Column 1: QR Input Field --}}
                <div class="col-md-6">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Pindai Kode QR Absensi</h3>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label for="qr-input">Pindai Kode di Sini:</label>
                                <input type="text" id="qr-input" class="form-control form-control-lg"
                                    placeholder="Menunggu pemindaian..." autofocus>
                                <small class="form-text text-muted"></small>
                            </div>
                            <div id="scan-feedback" style="margin-top: 1rem; font-size: 1.2rem; font-weight: bold;"></div>
                        </div>
                    </div>

                    {{-- NEW: Manual Attendance by Name --}}
                    <div class="card card-success card-outline mt-3">
                        <div class="card-header">
                            <h3 class="card-title">Absensi Manual (Cari Nama)</h3>
                        </div>
                        <div class="card-body">
                            <div class="form-group mb-2">
                                <label for="member-search">Cari Jemaat:</label>
                                <input type="text" id="member-search" class="form-control"
                                    placeholder="Ketik minimal 2 huruf nama jemaat...">
                                <small class="form-text text-muted">Klik salah satu hasil untuk memilih.</small>
                            </div>

                            <div id="member-results" class="list-group mb-3" style="max-height: 220px; overflow-y: auto;">
                            </div>

                            <div id="manual-selected" class="mb-3" style="display:none;">
                                <div class="alert alert-info py-2 px-3 mb-2">
                                    <strong>Terpilih:</strong> <span id="selected-member-name"></span>
                                </div>
                                <button class="btn btn-success" id="manual-checkin-btn">
                                    <i class="fas fa-sign-in-alt"></i> Check-in Manual
                                </button>
                            </div>

                            <div id="manual-feedback" class="mt-2" style="font-weight: 600;"></div>
                        </div>
                    </div>
                </div>


                {{-- Column 2: Attendance List --}}
                <div class="col-md-6">
                    <div class="card card-info card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Log Kehadiran (<span
                                    id="attendance-count">{{ $sermon->attendanceRecords->count() }}</span>)</h3>
                        </div>
                        <div class="card-body table-responsive p-0" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-head-fixed table-hover" id="attendance-table">
                                <thead>
                                    <tr>
                                        <th>Nama Jemaat</th>
                                        <th>Waktu Check-in</th>
                                        <th style="width: 80px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($sermon->attendanceRecords->sortByDesc('checkin_time') as $record)
                                        <tr data-record-id="{{ $record->id }}">
                                            <td>{{ $record->member->name ?? 'Jemaat Tidak Dikenal' }}</td>
                                            <td>{{ $record->checkin_time->format('H:i:s') }}</td>
                                            <td>
                                                <button class="btn btn-danger btn-sm delete-attendance-btn" 
                                                        data-record-id="{{ $record->id }}"
                                                        data-member-name="{{ $record->member->name ?? 'Jemaat Tidak Dikenal' }}"
                                                        title="Hapus record">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr id="no-attendees-row">
                                            <td colspan="3" class="text-center">Belum ada yang check-in.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Welcome Modal -->
    <div class="modal fade" id="welcomeModal" tabindex="-1" aria-labelledby="welcomeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-center">
                <div class="modal-body" style="padding: 3rem;">
                    <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                    <h3 id="welcomeModalLabel" class="mb-2">Berhasil!</h3>
                    <p id="welcomeMessage" style="font-size: 1.5rem;"></p>
                </div>
            </div>
        </div>
    </div>
@stop

{{-- Add custom JavaScript --}}
@section('js')
    <script>
        // --- State and Configuration ---
        let isProcessing = false;
        const cooldownTime = 2500; // Cooldown period in milliseconds

        // --- Get references to our HTML elements ---
        const qrInput = document.getElementById('qr-input');
        const feedbackEl = document.getElementById('scan-feedback');
        const welcomeModalElement = document.getElementById('welcomeModal');
        const welcomeModal = new bootstrap.Modal(welcomeModalElement);
        const welcomeMessageEl = document.getElementById('welcomeMessage');
        const welcomeModalLabel = document.getElementById('welcomeModalLabel');


        // --- Main Event Listener ---
        qrInput.addEventListener('keydown', function(event) {
            if (event.key === 'Enter' || event.keyCode === 13) {
                event.preventDefault();
                const memberId = qrInput.value.trim();
                if (!memberId || isProcessing) {
                    return;
                }
                isProcessing = true;
                feedbackEl.textContent = 'Memproses...';
                feedbackEl.style.color = 'orange';
                submitAttendance(memberId);
                qrInput.value = '';
            }
        });

        function submitAttendance(memberId) {
            const sermonId = "{{ $sermon->id }}";

            fetch("{{ route('admin.attendance.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        member_id: memberId,
                        sermon_id: sermonId
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        // Handle non-2xx responses by parsing them as JSON
                        return response.json().then(errorData => Promise.reject(errorData));
                    }
                    return response.json();
                })
                .then(data => {
                    // This block only runs for successful (2xx) responses
                    addAttendeeToTable(data.data);
                    showWelcomeModal(`Selamat Beribadah, ${data.data.member_name}!`, 'success');
                })
                .catch(errorData => {
                    // This block catches fetch errors and non-2xx responses
                    console.error('Error:', errorData);
                    if (errorData && errorData.message) {
                        // Check if the error is "Member has already checked in."
                        if (errorData.message.includes('already checked in')) {
                            // We need the member's name for the modal
                            const memberName = errorData.data ? errorData.data.member_name : 'Jemaat';
                            showWelcomeModal(`${memberName} sudah check-in sebelumnya.`, 'warning');
                        } else {
                            showFeedback(`❌ ${errorData.message}`, 'error');
                        }
                    } else {
                        showFeedback('❌ Terjadi kesalahan tak terduga.', 'error');
                    }
                })
                .finally(() => {
                    setTimeout(() => {
                        isProcessing = false;
                        feedbackEl.textContent = ''; // Clear the processing/error message
                        qrInput.focus();
                    }, cooldownTime);
                });
        }

        function showWelcomeModal(message, type = 'success') {
            const icon = welcomeModalElement.querySelector('i');
            welcomeMessageEl.textContent = message;

            // Change modal style based on type
            if (type === 'success') {
                welcomeModalLabel.textContent = 'Berhasil!';
                icon.className = 'fas fa-check-circle fa-4x text-success mb-3';
            } else if (type === 'warning') {
                welcomeModalLabel.textContent = 'Informasi';
                icon.className = 'fas fa-info-circle fa-4x text-warning mb-3';
            }

            welcomeModal.show();

            // Automatically hide the modal after the cooldown time
            setTimeout(() => {
                welcomeModal.hide();
            }, cooldownTime - 500); // Hide slightly before cooldown ends
        }

        function showFeedback(message, type = 'error') {
            feedbackEl.textContent = message;
            feedbackEl.style.color = type === 'error' ? 'red' : 'orange';
        }

        function addAttendeeToTable(attendee) {
            const tableBody = document.querySelector("#attendance-table tbody");
            const noAttendeesRow = document.getElementById('no-attendees-row');
            const attendanceCountEl = document.getElementById('attendance-count');

            if (noAttendeesRow) {
                noAttendeesRow.remove();
            }

            const newRow = tableBody.insertRow(0);
            newRow.setAttribute('data-record-id', attendee.attendance_record_id);
            newRow.innerHTML = `
                <td>${attendee.member_name}</td>
                <td>${attendee.checkin_time}</td>
                <td>
                    <button class="btn btn-danger btn-sm delete-attendance-btn" 
                            data-record-id="${attendee.attendance_record_id}"
                            data-member-name="${attendee.member_name}"
                            title="Hapus record">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            attendanceCountEl.textContent = parseInt(attendanceCountEl.textContent) + 1;
        }

        // ===== Manual Attendance (Search by Name) =====
        const memberSearchInput = document.getElementById('member-search');
        const memberResultsEl = document.getElementById('member-results');
        const manualSelectedWrap = document.getElementById('manual-selected');
        const selectedMemberNameEl = document.getElementById('selected-member-name');
        const manualCheckinBtn = document.getElementById('manual-checkin-btn');
        const manualFeedbackEl = document.getElementById('manual-feedback');

        let selectedMember = null;
        let manualIsSearching = false;
        let searchAbortController = null;

        function debounce(fn, delay = 250) {
            let t;
            return (...args) => {
                clearTimeout(t);
                t = setTimeout(() => fn.apply(this, args), delay);
            };
        }

        function clearManualUI() {
            memberResultsEl.innerHTML = '';
            manualSelectedWrap.style.display = 'none';
            selectedMember = null;
            manualFeedbackEl.textContent = '';
        }

        function renderResults(members) {
            memberResultsEl.innerHTML = '';
            if (!members || members.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'list-group-item text-muted';
                empty.textContent = 'Tidak ada hasil.';
                memberResultsEl.appendChild(empty);
                return;
            }

            members.forEach(m => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'list-group-item list-group-item-action';
                item.innerHTML =
                    `<strong>${m.name}</strong>${m.phone ? ` <small class="text-muted">(${m.phone})</small>` : ''}`;
                item.addEventListener('click', () => {
                    selectedMember = m;
                    selectedMemberNameEl.textContent = m.name + (m.phone ? ` (${m.phone})` : '');
                    manualSelectedWrap.style.display = 'block';
                    memberResultsEl.innerHTML = '';
                    manualFeedbackEl.textContent = '';
                });
                memberResultsEl.appendChild(item);
            });
        }

        const doSearch = debounce(async function() {
            const q = memberSearchInput.value.trim();
            if (q.length < 2) {
                clearManualUI();
                return;
            }

            try {
                manualIsSearching = true;
                manualFeedbackEl.style.color = 'orange';
                manualFeedbackEl.textContent = 'Mencari...';

                // cancel previous request if still running
                if (searchAbortController) searchAbortController.abort();
                searchAbortController = new AbortController();

                const url = new URL("{{ route('admin.members.search') }}", window.location.origin);
                url.searchParams.set('q', q);

                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    },
                    signal: searchAbortController.signal
                });

                if (!res.ok) {
                    manualFeedbackEl.style.color = 'red';
                    manualFeedbackEl.textContent = 'Gagal mencari. Coba lagi.';
                    return;
                }

                const data = await res.json();
                renderResults(data.data || []);
                manualFeedbackEl.textContent = '';
            } catch (err) {
                if (err.name !== 'AbortError') {
                    manualFeedbackEl.style.color = 'red';
                    manualFeedbackEl.textContent = 'Terjadi kesalahan saat mencari.';
                }
            } finally {
                manualIsSearching = false;
            }
        }, 300);

        memberSearchInput.addEventListener('input', doSearch);

        manualCheckinBtn.addEventListener('click', async function() {
            if (!selectedMember || isProcessing) return;

            // Reuse the same attendance submit flow used by QR
            isProcessing = true;
            feedbackEl.textContent = 'Memproses...';
            feedbackEl.style.color = 'orange';

            submitAttendance(String(selectedMember
            .id)); // IMPORTANT: your backend expects `member_id` (string/number ok)

            // Reset manual UI after attempt (let the existing submitAttendance handle success/error UI)
            setTimeout(() => {
                memberSearchInput.value = '';
                clearManualUI();
            }, 300);
        });

        // ===== Delete Attendance Record =====
        document.addEventListener('click', function(e) {
            if (e.target.closest('.delete-attendance-btn')) {
                const btn = e.target.closest('.delete-attendance-btn');
                const recordId = btn.dataset.recordId;
                const memberName = btn.dataset.memberName;

                if (!confirm(`Apakah Anda yakin ingin menghapus record kehadiran untuk ${memberName}?`)) {
                    return;
                }

                // Disable button during deletion
                btn.disabled = true;

                fetch(`{{ route('admin.attendance.destroy', ':id') }}`.replace(':id', recordId), {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            // Remove row from table
                            const row = document.querySelector(`tr[data-record-id="${recordId}"]`);
                            if (row) {
                                row.remove();
                            }

                            // Update attendance count
                            const attendanceCountEl = document.getElementById('attendance-count');
                            const newCount = parseInt(attendanceCountEl.textContent) - 1;
                            attendanceCountEl.textContent = newCount;

                            // Show "no attendees" row if count is 0
                            if (newCount === 0) {
                                const tableBody = document.querySelector("#attendance-table tbody");
                                const noAttendeesRow = document.createElement('tr');
                                noAttendeesRow.id = 'no-attendees-row';
                                noAttendeesRow.innerHTML = '<td colspan="3" class="text-center">Belum ada yang check-in.</td>';
                                tableBody.appendChild(noAttendeesRow);
                            }

                            // Show success feedback
                            feedbackEl.style.color = 'green';
                            feedbackEl.textContent = 'Record berhasil dihapus!';
                            setTimeout(() => {
                                feedbackEl.textContent = '';
                            }, 3000);
                        } else {
                            alert('Gagal menghapus record: ' + (data.message || 'Unknown error'));
                            btn.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Terjadi kesalahan saat menghapus record.');
                        btn.disabled = false;
                    });
            }
        });
    </script>
@endsection
