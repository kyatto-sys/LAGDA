{{--
    THE STICKER BOX — one component, four pages (the student dashboard, My
    Vehicle, the renewal page and the QR page).

    It used to be a bare number on a card with nothing saying WHAT it was,
    and every page carried its own copy of the same three rules — so the
    four could never really look alike. It is now labelled, and it wears
    the same shape as the boxes under it: a title rule, then a
    label-then-value row.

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
    <div class="sr-code-box__title">Sticker</div>
    <div class="sr-code-row">
        <span class="sr-code-row__label">Sticker Number:</span>
        <span class="sr-code"@if(! empty($stickerId)) id="{{ $stickerId }}"@endif>{{ $sticker }}</span>
    </div>
    <div class="sr-code-row">
        <span class="sr-code-row__label">Coding Day:</span>
        <span class="coding-day"@if(! empty($codingDayId)) id="{{ $codingDayId }}"@endif>{{ $codingDay }}</span>
    </div>
</div>
