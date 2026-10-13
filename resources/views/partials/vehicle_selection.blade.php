{{--
    REMEMBERS THE STUDENT'S CHOSEN VEHICLE ACROSS PAGES.

    Every page with a vehicle selector starts at Vehicle 1, so moving between
    the dashboard, My Vehicle, Renewal and Generate QR kept snapping the
    choice back. This watches the page's OWN selectVehicle() — the page keeps
    its dropdown, its highlighting and its updates, and the choice is simply
    written down as it happens, then put back on the next load.

    The choice is stored under the STICKER, not the index, so it survives a
    change in how many vehicles the student owns and cannot point at the
    wrong one after a new vehicle is added.

    Usage, at the very end of the page (after its <script> has defined both):
        @include('partials.vehicle_selection', ['list' => 'vehicles', 'select' => 'selectVehicle'])
--}}
@php
    $list = $list ?? 'vehicles';
    $select = $select ?? 'selectVehicle';
@endphp

<script>
    (function () {
        var KEY = 'lagdaSelectedVehicle';

        function remember(sticker) {
            try { localStorage.setItem(KEY, sticker); } catch (e) {}
        }

        // Put the saved vehicle back. index 0 is already what the page shows,
        // so there is nothing to do for it.
        function restore() {
            try {
                var saved = localStorage.getItem(KEY);
                if (!saved) return;

                var list = window['{{ $list }}'] || [];
                for (var i = 1; i < list.length; i++) {
                    if (list[i].sticker === saved) {
                        window['{{ $select }}'](i);
                        return;
                    }
                }
            } catch (e) {}
        }

        // WRAP the page's selector rather than replace it: the page keeps
        // doing all of its own work, and the choice is noted afterwards.
        var own = window['{{ $select }}'];
        if (typeof own === 'function') {
            window['{{ $select }}'] = function (index) {
                own(index);
                var v = (window['{{ $list }}'] || [])[index];
                if (v) remember(v.sticker);
            };
        }

        restore();
    })();
</script>
