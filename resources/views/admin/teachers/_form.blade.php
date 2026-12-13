@php($teacher ??= null)
@foreach ([
    ['name', 'Nama', 'text', 'Nama lengkap dan gelar'], ['email', 'Email (untuk masuk)', 'email', 'nama@sekolah.sch.id'],
    ['position', 'Jabatan', 'text', 'Guru Kelas'], ['employment_status', 'Status kepegawaian', 'text', 'Tetap / Honorer'],
    ['base_salary', 'Gaji pokok (Rp)', 'number', '0'], ['allowance', 'Tunjangan (Rp)', 'number', '0'], ['bonus', 'Bonus bulanan (Rp)', 'number', '0'],
] as [$field, $label, $type, $hint])
    <div class="col-md-6 col-xl-3">
        <label class="form-label" for="{{ $field }}">{{ $label }}</label>
        <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" class="form-control" placeholder="{{ $hint }}" value="{{ old($field, $teacher?->$field) }}" @if ($type === 'number') min="0" @endif @required(in_array($field, ['name', 'email']))>
    </div>
@endforeach
<div class="col-md-6 col-xl-3">
    <label class="form-label" for="password">{{ $teacher ? 'Password baru' : 'Password' }}</label>
    <input type="password" id="password" name="password" class="form-control" placeholder="{{ $teacher ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter' }}" autocomplete="new-password" @required(! $teacher)>
</div>
