@php
    $flashStyles = [
        'success' => 'color: #166534; background: #f0fdf4; border-color: #86efac;',
        'warning' => 'color: #92400e; background: #fffbeb; border-color: #fcd34d;',
        'error' => 'color: #991b1b; background: #fef2f2; border-color: #fca5a5;',
    ];
@endphp

@foreach ($flashStyles as $type => $style)
    @if (session($type))
        <div role="{{ $type === 'error' ? 'alert' : 'status' }}"
            style="margin-bottom: 1rem; padding: 0.85rem 1rem; border: 1px solid; border-radius: 0.65rem; font-size: 0.875rem; font-weight: 600; {{ $style }}">
            {{ session($type) }}
        </div>
    @endif
@endforeach
