@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <div class="mb-4">
        <a href="{{ route('plans.index') }}" class="text-secondary small text-decoration-none d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Kembali ke daftar paket
        </a>
        <h1 class="fw-bold text-midnight fs-3 mb-1">Checkout</h1>
        <p class="text-secondary mb-0">Pilih metode pembayaran, lalu selesaikan pembayaran.</p>
    </div>

    <form method="POST" action="{{ route('subscriptions.store', $plan) }}" id="checkoutForm">
        @csrf

        <div class="row g-4">
            <div class="col-12 col-lg-7">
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
                        <div class="d-flex justify-content-between mb-3 small">
                            <span class="text-secondary">Cakupan</span>
                            <span class="fw-semibold text-dark">1 kelas (bebas jumlah siswa)</span>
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
</script>
@endpush
