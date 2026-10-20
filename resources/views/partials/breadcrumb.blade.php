{{--
    THE BREADCRUMB — the way back, said out loud.

    It was a row of 13px text with a single '›' between the parts, which
    read like a typo rather than a path — and nothing on the page said
    which way was back to the dashboard. New users got stuck on exactly
    that question.

    Now: the type is big enough to read at a glance, the separator is a
    real chevron, and the first link carries a left arrow inside a button
    you can see. The button sits IN the line, so nothing on the page
    moves to make room for it.

    $items — the trail, oldest first. Each one is
              ['label' => 'Dashboard', 'url' => route('dashboard')]
    and the LAST one has no url: it is the page you are already on.
--}}
<nav class="breadcrumb">
    @foreach ($items as $i => $item)
        @if ($i > 0)
            <i class="fa-solid fa-chevron-right breadcrumb-sep" aria-hidden="true"></i>
        @endif

        @if (! empty($item['url']))
            <a href="{{ $item['url'] }}"@if($i === 0) class="breadcrumb-back"@endif>
                @if($i === 0)
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                @endif
                {{ $item['label'] }}
            </a>
        @else
            <span class="breadcrumb-current">{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>
