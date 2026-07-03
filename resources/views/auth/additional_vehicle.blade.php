<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Apply for Additional Vehicle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/vehicleRegistration.css', 'resources/js/app.js'])
</head>
<body>

    <div class="page-wrap">
        <div class="card">
            <div class="back-header">
                <a href="{{ route('vehicle.show') }}" class="btn-back"><i class="fa-solid fa-arrow-left"></i></a>
                <h1 class="form-title">Application for Additional Vehicle</h1>
            </div>

            <form id="additionalVehicleForm" method="POST" action="{{ route('vehicle.additional.post') }}" enctype="multipart/form-data" novalidate>
                @csrf

                <p class="required-notice">Fields marked with <span class="ast">*</span> are required.</p>

                <h2 class="section-title">Applicant Information</h2>
                <div class="row row-2">
                    <input type="text" value="{{ auth()->user()->name }}" readonly>
                    <input type="text" value="{{ auth()->user()->sr_code }}" readonly>
                </div>
                <div class="row row-1">
                    <input type="email" value="{{ auth()->user()->email }}" readonly>
                </div>

                <h2 class="section-title">Vehicle Information</h2>
                <div class="row row-2">
                    <input type="text" name="plate_number" placeholder="Plate Number *" value="{{ old('plate_number') }}" required>
                    <input type="text" name="vehicle_color" placeholder="Vehicle Color *" value="{{ old('vehicle_color') }}" required>
                </div>

                <div class="row row-2">
                    <input type="text" name="vehicle_model" placeholder="Vehicle Model *" value="{{ old('vehicle_model') }}" required>
                    <select name="vehicle_type" required>
                        <option value="" disabled {{ old('vehicle_type') ? '' : 'selected' }}>Vehicle Type *</option>
                        <option value="Car" {{ old('vehicle_type') === 'Car' ? 'selected' : '' }}>Car</option>
                        <option value="Motorcycle" {{ old('vehicle_type') === 'Motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                        <option value="Tricycle" {{ old('vehicle_type') === 'Tricycle' ? 'selected' : '' }}>Tricycle</option>
                        <option value="SUV" {{ old('vehicle_type') === 'SUV' ? 'selected' : '' }}>SUV</option>
                        <option value="Van" {{ old('vehicle_type') === 'Van' ? 'selected' : '' }}>Van</option>
                        <option value="Truck" {{ old('vehicle_type') === 'Truck' ? 'selected' : '' }}>Truck</option>
                        <option value="Bicycle" {{ old('vehicle_type') === 'Bicycle' ? 'selected' : '' }}>Bicycle</option>
                        <option value="E-bike" {{ old('vehicle_type') === 'E-bike' ? 'selected' : '' }}>E-bike</option>
                        <option value="E-scooter" {{ old('vehicle_type') === 'E-scooter' ? 'selected' : '' }}>E-scooter</option>
                        <option value="Scooter" {{ old('vehicle_type') === 'Scooter' ? 'selected' : '' }}>Scooter</option>
                    </select>
                </div>

                <h2 class="section-title">Upload Documents</h2>

                <div class="doc-section">
                    <div class="doc-section-header">Vehicle Requirements</div>
                    <div class="upload-item">
                        <div>
                            <strong>1. Official Receipt (OR)</strong>
                            <p>Upload the OR file here (PDF).</p>
                        </div>
                        <input type="file" name="vehicle_official_receipt" accept=".pdf">
                    </div>
                    <div class="upload-item">
                        <div>
                            <strong>2. Certificate of Registration (CR)</strong>
                            <p>Upload the CR file here (PDF).</p>
                        </div>
                        <input type="file" name="vehicle_certificate_registration" accept=".pdf">
                    </div>
                    <div class="upload-item">
                        <div>
                            <strong>3. Driver's License</strong>
                            <p>Upload the applicant's driver's license here (JPG or PDF).</p>
                        </div>
                        <input type="file" name="vehicle_drivers_license" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                </div>

                @if($errors->any())
                <div class="alert-error" style="background: #f8d7da; color: #721c24; padding: 12px 16px; border-radius: 6px; margin: 0 0 16px; font-size: 14px;">
                    <ul style="margin: 0; padding-left: 18px;">
                        @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <button type="submit" class="btn-submit-additional">Submit Application</button>
            </form>
        </div>
    </div>

    <style>
        .doc-section {
            background: #f9f9f9;
            border: 1px solid #e0d0d0;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 0 0 20px;
        }
        .doc-section-header {
            font-size: 16px;
            font-weight: 700;
            color: #8b1d2c;
            margin-bottom: 4px;
        }
        .btn-submit-additional {
            display: block;
            width: 100%;
            max-width: 220px;
            margin: 0 auto 10px;
            padding: 14px;
            background: #8B0000;
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-submit-additional:hover {
            background: #a32234;
        }
        .card form {
            padding: 10px 0;
        }
    </style>

    <script>
        document.getElementById('additionalVehicleForm')?.addEventListener('submit', function (e) {
            var textFields = this.querySelectorAll('input[required], select[required]');
            var valid = true;
            textFields.forEach(function (el) {
                if (!el.value.trim()) {
                    el.style.borderColor = '#e74c3c';
                    valid = false;
                } else {
                    el.style.borderColor = '';
                }
            });
            if (!valid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    </script>

</body>
</html>
