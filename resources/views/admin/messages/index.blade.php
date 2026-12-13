@extends('admin.layouts.app')

@section('content')
<h2 class="mb-3">Pesan WhatsApp</h2>

@if (config('services.whatsapp.driver') !== 'fonnte')
    <div class="alert alert-warning">Mode simulasi: pesan hanya dicatat, <strong>tidak dikirim</strong>. Isi <code>WHATSAPP_DRIVER</code> dan <code>WHATSAPP_TOKEN</code> di .env untuk mengirim sungguhan.</div>
@endif

<form method="POST" action="{{ route('admin.messages.announce') }}" class="panel mb-4" style="max-width:640px"
      onsubmit="return confirm('Kirim pengumuman ke semua orang tua siswa aktif?')">
    @csrf
    <label class="form-label" for="body">Pengumuman ke semua orang tua (libur, rapat, dan lainnya)</label>
    <textarea id="body" name="body" rows="3" maxlength="1000" class="form-control mb-2" required></textarea>
    <button class="btn btn-success">Kirim pengumuman</button>
</form>

<form class="d-flex gap-2 mb-2" style="max-width:320px">
    <select name="status" class="form-select">
        <option value="">Semua status</option>
        @foreach (['antre', 'terkirim', 'simulasi', 'gagal'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach
    </select>
    <button class="btn btn-primary">Saring</button>
</form>

<div class="table-responsive">
<table class="table table-bordered table-sm bg-white align-middle">
    <thead><tr><th>Waktu</th><th>Tujuan</th><th>Jenis</th><th>Pesan</th><th>Status</th><th></th></tr></thead>
    <tbody>
        @forelse ($messages as $message)
            <tr>
                <td class="text-nowrap">{{ $message->created_at->format('d-m H:i') }}</td>
                <td>{{ $message->student?->name }}<div class="small text-muted">{{ $message->phone ?? '-' }}</div></td>
                <td>{{ str_replace('_', ' ', $message->type) }}</td>
                <td class="small">{{ $message->body }}</td>
                <td class="text-capitalize">{{ $message->status }}<div class="small text-danger">{{ $message->error }}</div></td>
                <td>
                    @if ($message->status !== 'terkirim')
                        <form method="POST" action="{{ route('admin.messages.resend', $message) }}">@csrf<button class="btn btn-sm btn-outline-primary">Kirim ulang</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-muted">Belum ada pesan.</td></tr>
        @endforelse
    </tbody>
</table>
</div>
{{ $messages->links() }}
@endsection
