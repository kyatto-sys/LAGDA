import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/assets/campus-bg.png',
                'resources/assets/logo.png',
                'resources/css/app.css',
                'resources/css/admin_main.css',
                'resources/css/first_time_setup.css',
                'resources/css/header_sidebar.css',
                'resources/css/login.css',
                'resources/css/vehicleRegistration.css',
                'resources/css/vehicleRenewal.css',
                'resources/css/student_dashboard.css',
                'resources/css/sticker_box.css',
                'resources/css/breadcrumb.css',
                'resources/css/qr_print.css',
                'resources/css/generate_qr.css',
                'resources/css/my_vehicle.css',
                'resources/css/renewal.css',
                'resources/css/temp_qrcode.css',
                'resources/css/admin_verify_show.css',
                'resources/css/guard_responsive.css',
                'resources/js/app.js',
                'resources/js/bootstrap.js',
                'resources/js/auto_refresh.js',
                'resources/js/live_search.js',
                'resources/js/date_filter.js',
                'resources/js/philippinesLocations.js',
            ],
            refresh: true,
        }),
    ],
});