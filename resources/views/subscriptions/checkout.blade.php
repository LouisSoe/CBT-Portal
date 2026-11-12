@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <div class="mb-4">
        <a href="{{ route('plans.index') }}" class="text-secondary small text-decoration-none d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Kembali ke daftar paket
        </a>
        <h1 class="fw-bold text-midnight fs-3 mb-1">Checkout Token Kelas</h1>
        <p class="text-secondary mb-0">Tentukan jadwal pelaksanaan ujian, pilih metode pembayaran, lalu selesaikan pembayaran.</p>
    </div>

    <form method="POST" action="{{ route('subscriptions.store', $plan) }}" id="checkoutForm">
        @csrf

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                {{-- Jadwal Pelaksanaan Ujian --}}
                <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="text-secondary fw-semibold small mb-0" style="letter-spacing: .5px;">
                                JADWAL PELAKSANAAN UJIAN
                            </h6>
                            <span class="badge rounded-pill text-primary" style="background-color: #e7edff;">
                                <i class="bi bi-clock me-1"></i>Durasi {{ $plan->duration_hours }} Jam
                            </span>
                        </div>

                        <p class="text-secondary small mb-3">
                            Tentukan tanggal dan jam mulai ujian. Jam selesai akan <strong>otomatis dihitung</strong> oleh sistem berdasarkan durasi paket.
                        </p>

                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label for="scheduled_date" class="form-label small fw-semibold text-dark">Tanggal Ujian <span class="text-danger">*</span></label>
                                <input type="date"
                                       name="scheduled_date"
                                       id="scheduled_date"
                                       class="form-control rounded-3 @error('scheduled_date') is-invalid @enderror"
                                       value="{{ old('scheduled_date', request('date', now()->format('Y-m-d'))) }}"
                                       min="{{ now()->format('Y-m-d') }}"
                                       required>
                                @error('scheduled_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="start_time" class="form-label small fw-semibold text-dark">Jam Mulai <span class="text-danger">*</span></label>
                                <input type="time"
                                       name="start_time"
                                       id="start_time"
                                       class="form-control rounded-3 @error('start_time') is-invalid @enderror"
                                       value="{{ old('start_time', now()->addMinutes(10)->format('H:i')) }}"
                                       required>
                                @error('start_time')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- Perhitungan Jam Selesai Otomatis --}}
                        <div class="mt-3 p-3 rounded-3" style="background-color: #f8faff; border: 1px dashed #c7d7ff;">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-hourglass-bottom text-primary fs-5"></i>
                                    <div>
                                        <div class="text-secondary small" style="font-size: .8rem;">Jam Selesai (Otomatis):</div>
                                        <div class="fw-bold text-dark fs-6" id="calculated_end_time">--:-- WIB</div>
                                    </div>
                                </div>
                                <span class="badge bg-light text-secondary border small">
                                    +{{ $plan->duration_hours }} Jam dari jam mulai
                                </span>
                            </div>
                            <div class="text-muted mt-2" style="font-size: .75rem;">
                                <i class="bi bi-info-circle me-1"></i>Siswa hanya dapat mengaktifkan token saat jam mulai tiba hingga jam selesai di atas.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Hubungkan Link Soal Ujian (Opsional) --}}
                <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="text-secondary fw-semibold small mb-0" style="letter-spacing: .5px;">
                                HUBUNGKAN LINK SOAL UJIAN
                            </h6>
                            <span class="badge bg-light text-secondary border small">Opsional</span>
                        </div>
                        <p class="text-secondary small mb-3">
                            Pilih soal ujian yang akan langsung terbuka saat siswa memasukkan token ini. Jika belum siap, Anda juga dapat menghubungkannya nanti di riwayat token.
                        </p>

                        <div>
                            <select name="exam_url_id" id="exam_url_id" class="form-select rounded-3 py-2">
                                <option value="">-- Hubungkan Nanti (Setelah Pembayaran) --</option>
                                @foreach ($examUrls as $eu)
                                    <option value="{{ $eu->id }}" {{ old('exam_url_id') == $eu->id ? 'selected' : '' }}>
                                        {{ $eu->exam_name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small text-secondary mt-1">
                                <i class="bi bi-info-circle me-1"></i>Siswa hanya dapat masuk ke ujian jika token sudah terhubung ke salah satu tautan soal.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Metode Pembayaran --}}
                <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
                    <div class="card-body p-4">
                        <h6 class="text-secondary fw-semibold small mb-3" style="letter-spacing: .5px;">
                            METODE PEMBAYARAN
                        </h6>

                        @error('payment_method')
                            <div class="alert alert-danger border-0 rounded-3 small">{{ $message }}</div>
                        @enderror

                        <div class="d-flex flex-column gap-3">
                            @foreach ($paymentMethods as $value => $method)
                                <label class="border rounded-3 p-3 d-flex align-items-center gap-3 cursor-pointer transition-all method-option {{ $loop->first ? 'selected' : '' }}"
                                       data-method="{{ $value }}">
                                    <input type="radio" name="payment_method" value="{{ $value }}"
                                           class="form-check-input mt-0 flex-shrink-0"
                                           {{ $loop->first ? 'checked' : '' }} required>

                                    <i class="bi {{ $method['icon'] }} fs-4 text-primary"></i>

                                    <div>
                                        <div class="fw-semibold text-dark">{{ $method['label'] }}</div>
                                        <div class="text-secondary small">{{ $method['description'] }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
                    <div class="card-body p-4">
                        <h6 class="text-secondary fw-semibold small mb-3" style="letter-spacing: .5px;">
                            RINGKASAN PESANAN
                        </h6>

                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-secondary">Paket</span>
                            <span class="fw-semibold text-dark">{{ $plan->name }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-secondary">Durasi akses</span>
                            <span class="fw-semibold text-dark">{{ $plan->duration_hours }} jam</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-secondary">Jadwal Ujian</span>
                            <span class="fw-semibold text-dark text-end" id="summary_schedule">--</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 small">
                            <span class="text-secondary">Kapasitas</span>
                            <span class="fw-semibold text-dark">{{ $plan->quotaLabel() }}</span>
                        </div>

                        <hr class="my-3">

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-bold text-dark">Total</span>
                            <span class="fw-bold text-primary" style="font-size: 1.35rem;">
                                Rp {{ number_format((float) $plan->price, 0, ',', '.') }}
                            </span>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 rounded-3 fw-semibold py-2">
                            Lanjut ke Pembayaran
                        </button>

                        <p class="text-center text-muted small mt-3 mb-0">
                            <i class="bi bi-shield-lock me-1"></i>Pembayaran diproses aman oleh Midtrans
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.method-option').forEach((option) => {
        option.addEventListener('click', () => {
            document.querySelectorAll('.method-option').forEach((o) => o.classList.remove('selected'));
            option.classList.add('selected');
            option.querySelector('input[type="radio"]').checked = true;
        });
    });

    const durationHours = {{ (int) $plan->duration_hours }};
    const dateInput = document.getElementById('scheduled_date');
    const timeInput = document.getElementById('start_time');
    const calculatedEndTimeEl = document.getElementById('calculated_end_time');
    const summaryScheduleEl = document.getElementById('summary_schedule');

    function updateCalculatedEndTime() {
        if (!timeInput.value) {
            calculatedEndTimeEl.textContent = '--:-- WIB';
            summaryScheduleEl.textContent = '--';
            return;
        }

        const [hours, minutes] = timeInput.value.split(':').map(Number);
        if (isNaN(hours) || isNaN(minutes)) return;

        let endHours = hours + durationHours;
        let dayOffset = Math.floor(endHours / 24);
        endHours = endHours % 24;

        const formattedEnd = String(endHours).padStart(2, '0') + ':' + String(minutes).padStart(2, '0');
        let displayText = formattedEnd + ' WIB';
        if (dayOffset > 0) {
            displayText += ' (+ ' + dayOffset + ' hari)';
        }
        calculatedEndTimeEl.textContent = displayText;

        if (dateInput.value) {
            const dateObj = new Date(dateInput.value + 'T00:00:00');
            const dateStr = dateObj.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
            summaryScheduleEl.textContent = dateStr + ' (' + timeInput.value + ' - ' + formattedEnd + ')';
        } else {
            summaryScheduleEl.textContent = timeInput.value + ' - ' + formattedEnd;
        }
    }

    dateInput.addEventListener('change', updateCalculatedEndTime);
    timeInput.addEventListener('input', updateCalculatedEndTime);
    updateCalculatedEndTime();
</script>
@endpush
