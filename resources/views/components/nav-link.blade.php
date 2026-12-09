@props(['href', 'active' => false])

<a href="{{ $href }}"
   @if ($active) aria-current="page" @endif
   {{ $attributes->class(['nav-link', 'is-active' => $active]) }}>
    @isset($icon)
        {{ $icon }}
    @endisset
    <span>{{ $slot }}</span>
</a>
