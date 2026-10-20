{{--
    THE STICKER BOX — one component, four pages (the student dashboard, My
    Vehicle, the renewal page and the QR page).

    The card is the one it has always been — the neutral surface with the
    maroon rule around it, the big number, the coding day under it. All
    that is new are the two labels, so the number finally says what it is.

    $sticker       — the sticker number
    $codingDay     — the coding day for that sticker
    $stickerId     — optional id, for the pages whose script writes into it
    $codingDayId   — optional id, likewise
--}}
@php
    $sticker = $sticker ?? '—';
    $codingDay = $codingDay ?? '—';
@endphp
<div class="sr-code-box">
    <div class="sr-code-label">Sticker Number:</div>
    <div class="sr-code"@if(! empty($stickerId)) id="{{ $stickerId }}"@endif>{{ $sticker }}</div>

    {{-- The hairline that separates the two facts: the sticker on one
         side, the day it is coded on the other. --}}
    <div class="sr-code-divider"></div>

    <div class="coding-day-label">Coding Day:</div>
    <div class="coding-day"@if(! empty($codingDayId)) id="{{ $codingDayId }}"@endif>{{ $codingDay }}</div>
</div>
