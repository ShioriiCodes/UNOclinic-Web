@php
    /**
     * Reusable placeholder for any module page (index/create/show).
     *
     * @var string      $heading
     * @var string|null $description
     * @var array       $actions       list of [label, href, style?] (style: primary/accent/outline)
     * @var string|null $emptyState
     */
    $actions     = $actions     ?? [];
    $emptyState  = $emptyState  ?? 'No data yet. Start by adding a new record.';
    $description = $description ?? null;
@endphp

<div class="card">
    <div class="card-header">
        <div>
            <h2>{{ $heading }}</h2>
            @if ($description)
                <p class="text-secondary" style="margin:.25rem 0 0 0;">{{ $description }}</p>
            @endif
        </div>
        <div class="flex gap-1">
            @foreach ($actions as $action)
                @php
                    $style = $action['style'] ?? 'outline';
                    $classes = match ($style) {
                        'primary' => 'btn btn-primary',
                        'accent'  => 'btn btn-accent',
                        default   => 'btn btn-outline',
                    };
                @endphp
                <a class="{{ $classes }}" href="{{ $action['href'] }}">{{ $action['label'] }}</a>
            @endforeach
        </div>
    </div>

    <div class="alert alert-info">
        {{ $emptyState }}
    </div>
</div>
