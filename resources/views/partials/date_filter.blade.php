{{--
    Compact date filter — a calendar icon button that opens the native date
    picker, with the selected date as a small chip and a reset link. Sits
    beside the search on the same toolbar row. Expects $resetUrl (the page
    URL with date/page stripped) to be passed in.
--}}
@php
    $date = request('date');
@endphp
<div class="date-filter">
    <input type="date" name="date" value="{{ $date }}" class="date-filter__input"
           max="{{ \Carbon\Carbon::today()->toDateString() }}"
           onchange="this.form.submit()" aria-label="Filter by date">
    <button type="button" class="date-filter__btn"
            onclick="var i=this.parentElement.querySelector('input[type=date]'); if(i.showPicker){i.showPicker()}else{i.click()}"
            title="Pick a date" aria-label="Pick a date">
        <i class="fa-solid fa-calendar-days"></i>
    </button>
    @if(!empty($date))
        <a href="{{ $resetUrl }}" class="date-filter__clear" title="Show all dates">
            <i class="fa-solid fa-xmark"></i> All
        </a>
    @endif
</div>
