{{-- Hanya muncul kalau kunci Google sudah diisi, supaya tidak ada tombol yang mengarah ke halaman rusak. --}}
@if (config('services.google.client_id'))
    <div class="mt-4 flex items-center gap-3.5 text-redup before:h-px before:flex-1 before:bg-garis-halus after:h-px after:flex-1 after:bg-garis-halus">atau</div>
    <a href="{{ route('google') }}" class="mt-4 flex min-h-12 items-center justify-center rounded-full border border-garis px-6 font-medium hover:bg-krem/50">{{ $slot }}</a>
@endif
