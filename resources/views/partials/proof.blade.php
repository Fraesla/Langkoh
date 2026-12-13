@php($lat = $record->{"check_{$type}_lat"})
@php($lng = $record->{"check_{$type}_lng"})
<div>
    {{ $label }}:
    @if (\Illuminate\Support\Facades\Storage::disk('local')->exists($record->proofPath($type)))
        <a href="{{ $url }}" target="_blank">Foto</a>
    @else
        tanpa foto
    @endif
    @if ($lat !== null)
        &middot; <a href="https://www.openstreetmap.org/?mlat={{ $lat }}&mlon={{ $lng }}#map=18/{{ $lat }}/{{ $lng }}" target="_blank" rel="noopener noreferrer">{{ round($lat, 5) }}, {{ round($lng, 5) }}</a>
    @endif
</div>
