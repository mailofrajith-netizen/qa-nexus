{{--
    QA Nexus logo: an "N" drawn as connected nodes (nexus) on a gradient tile.
    Usage: @include('partials.logo', ['href' => '/dashboard', 'size' => 36, 'tagline' => true, 'light' => false])
--}}
@php
    $size = $size ?? 36;
    $tagline = $tagline ?? true;
    $light = $light ?? false;
    $gid = 'qnlg'.substr(md5(uniqid('', true)), 0, 6);
@endphp
<a href="{{ $href ?? '/' }}" class="qn-logo {{ $light ? 'qn-logo-light' : '' }}" data-testid="brand-logo" aria-label="QA Nexus home">
    <svg class="qn-mark" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 40 40" aria-hidden="true">
        <defs>
            <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#2b5cff"/>
                <stop offset="1" stop-color="#14c8a8"/>
            </linearGradient>
        </defs>
        <rect x="1" y="1" width="38" height="38" rx="11" fill="url(#{{ $gid }})"/>
        <path d="M12.5 27.5V12.5L27.5 27.5V12.5" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="12.5" cy="12.5" r="3.1" fill="#fff"/>
        <circle cx="27.5" cy="27.5" r="3.1" fill="#fff"/>
        <circle cx="12.5" cy="27.5" r="2.3" fill="#fff" fill-opacity=".85"/>
        <circle cx="27.5" cy="12.5" r="2.3" fill="#fff" fill-opacity=".85"/>
    </svg>
    <span class="qn-wordmark">
        <span class="qn-name">QA <b>Nexus</b></span>
        @if ($tagline)
            <span class="qn-tagline" data-testid="brand-tagline">Simple. Your life partner.</span>
        @endif
    </span>
</a>
