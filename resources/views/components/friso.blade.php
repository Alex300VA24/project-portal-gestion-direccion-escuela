@once
    <svg class="institution-svg-defs" width="0" height="0" aria-hidden="true" focusable="false">
        <defs>
            <pattern id="institution-friso" width="20" height="12" patternUnits="userSpaceOnUse">
                <path d="M10 1L19 6L10 11L1 6Z" fill="none" stroke="var(--friso-ink)" stroke-width="1"/>
                <rect x="8.5" y="4.5" width="3" height="3" fill="var(--friso-ink)" stroke="none"/>
            </pattern>
        </defs>
    </svg>
@endonce

<svg {{ $attributes->class('institution-friso') }} aria-hidden="true" focusable="false">
    <rect width="100%" height="100%" fill="url(#institution-friso)" stroke="none"/>
</svg>
