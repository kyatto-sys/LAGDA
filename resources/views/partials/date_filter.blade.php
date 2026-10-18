{{--
    The date filter — one control, wearing two faces.

    On a phone it is a calendar-glyph chip: the native date input lies
    invisibly over the chip, so a tap lands on the field itself and the
    phone's own date picker opens — no custom calendar to get wrong, and
    only one icon on screen.

    On a desktop the field unfolds into a pill — the maroon glyph at the
    leading edge, the date editable inside, and the browser's own picker
    button kept but made invisible, so there is still exactly one calendar
    icon visible.

    Sits inside filters-left, right of the welded search + magnifier pair,
    so it stays beside the search bar at every width. Expects $resetUrl
    (the page URL with date/page stripped) to be passed in.
--}}
@php
    $date = request('date');
@endphp
<div class="date-filter">
    <div class="date-filter__field">
        <i class="fa-solid fa-calendar-days date-filter__glyph" aria-hidden="true"
           onclick="var i=this.parentElement.querySelector('input[type=date]'); if(i.showPicker){try{i.showPicker()}catch(e){i.click()}}else{i.click()}"></i>
        <input type="date" name="date" value="{{ $date }}" class="date-filter__input"
               max="{{ \Carbon\Carbon::today()->toDateString() }}"
               onchange="this.form.submit()" aria-label="Filter by date">
    </div>
    @if(!empty($date))
        <a href="{{ $resetUrl }}" class="date-filter__clear" title="Show all dates" aria-label="Show all dates">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </a>
    @endif
</div>
