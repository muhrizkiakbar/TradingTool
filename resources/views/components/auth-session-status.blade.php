@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->merge(['class' => 'form-status']) }}>
        {{ $status }}
    </div>
@endif
