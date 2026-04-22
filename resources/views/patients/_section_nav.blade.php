@php
    /**
     * Sticky "jump to section" nav used on the patient show page.
     * Pure anchor links — no JS required, which keeps it robust and
     * SEO/print friendly.
     *
     * Expects: $sections = [ ['id' => 'profile', 'label' => 'Profile'], ... ]
     */
    $sections = $sections ?? [];
@endphp

@if (count($sections))
    <nav class="patient-sectionnav" aria-label="Patient record sections">
        <ul>
            @foreach ($sections as $s)
                <li>
                    <a href="#{{ $s['id'] }}">{{ $s['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
