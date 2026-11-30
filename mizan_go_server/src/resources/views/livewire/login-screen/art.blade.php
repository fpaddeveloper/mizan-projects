{{-- Illustration of a login preset, from design/login/v3 (393 x 420), pinned to the top right like in the app --}}
@props(['preset', 'background'])
<svg viewBox="0 0 393 420" preserveAspectRatio="xMaxYMin slice" class="absolute inset-0 h-full w-full" aria-hidden="true">
    <rect width="393" height="420" fill="{{ $background }}" />
    @switch($preset)
        @case('morning')
            <circle cx="370" cy="140" r="175" fill="#F9D47A" /><circle cx="370" cy="140" r="120" fill="#FCE3A6" />
            @break
        @case('noon')
            <circle cx="360" cy="60" r="170" fill="#36C4CA" /><circle cx="360" cy="60" r="112" fill="#6BD6DA" />
            @break
        @case('dusk')
            <circle cx="340" cy="190" r="140" fill="#F6AA86" />
            <path d="M174 196H393v6H174zM174 226H393v10H174zM174 260H393v14H174zM174 298H393v18H174zM174 340H393v80H174z" fill="{{ $background }}" />
            @break
        @case('night')
        @case('ramadan')
            <path d="M325 -9.2C258.704 -2.044 206.656 50.878 200.603 117.284C194.55 183.69 236.173 245.149 300.083 264.173C363.993 283.197 432.451 254.506 463.7 195.6C407.384 228.049 335.569 211.507 299.123 157.692C262.677 103.877 273.969 31.052 325 -9.2Z" fill="{{ $preset === 'night' ? '#1D3A6C' : '#17525B' }}" />
            @if ($preset === 'night')
                <polygon points="261,63 263.1,71.9 272,74 263.1,76.1 261,85 258.9,76.1 250,74 258.9,71.9" fill="#E9B44C" />
                <polygon points="369,232 370.3,236.7 375,238 370.3,239.3 369,244 367.7,239.3 363,238 367.7,236.7" fill="#7FE3E2" />
            @else
                <path d="M330 0V62M372 0V112" stroke="#E9B44C" stroke-width="2" />
                <path d="M321 62h18v8h-18zM312 70h36l7 34-7 34h-36l-7-34zM322 138h16v8h-16zM364.8 112h14.4v6.4h-14.4zM357.6 118.4h28.8l5.6 27.2-5.6 27.2h-28.8l-5.6-27.2zM365.6 172.8h12.8v6.4h-12.8z" fill="#E9B44C" />
                <path d="M318 88h24v32h-24zM362 133h20v25h-20z" fill="#FCE3A6" />
            @endif
            @break
        @case('nyepi')
            <path d="M250 420V300h8v-50h8v-45h8v-40h10v-25h39v280zM410 420V300h-8v-50h-8v-45h-8v-40h-10v-25h-39v280z" fill="#33376B" />
            <polygon points="330,86 332,94 340,96 332,98 330,106 328,98 320,96 328,94" fill="#F6C65B" />
            <polygon points="375,47 376,51 380,52 376,53 375,57 374,53 370,52 374,51" fill="#FFFFFF" opacity="0.7" />
            <polygon points="279,54 279.8,57.2 283,58 279.8,58.8 279,62 278.2,58.8 275,58 278.2,57.2" fill="#7FE3E2" />
            @break
        @case('imlek')
            <circle cx="380" cy="80" r="160" fill="#C63B3D" />
            <path d="M322 0V64M365 0V145" stroke="#E9B44C" stroke-width="2" />
            <path d="M322 130V158M365 194V214" stroke="#E9B44C" stroke-width="3.5" stroke-linecap="round" />
            <ellipse cx="322" cy="97" rx="32" ry="27" fill="#E9B44C" /><ellipse cx="365" cy="170" rx="23" ry="20" fill="#E9B44C" />
            <path d="M310 64h24v8h-24zM310 122h24v8h-24zM355 145h20v6h-20zM355 188h20v6h-20z" fill="#C99232" />
            <ellipse cx="322" cy="97" rx="15" ry="25" fill="none" stroke="#C99232" stroke-width="1.5" />
            <ellipse cx="365" cy="170" rx="11" ry="18" fill="none" stroke="#C99232" stroke-width="1.5" />
            @break
    @endswitch
</svg>
