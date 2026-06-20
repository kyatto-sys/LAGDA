<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Vehicle Registration</title>
    @vite(['resources/css/vehicleRegistration.css', 'resources/js/app.js'])
    <style>
        .upload-modal {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            z-index: 1000;
            opacity: 0;
        }

        .upload-modal.is-open {
            opacity: 1;
        }

        .upload-modal.is-open .upload-modal__backdrop {
            animation: modalBackdropIn 160ms ease-out forwards;
        }

        .upload-modal.is-open .upload-modal__panel {
            animation: modalZoomIn 180ms ease-out forwards;
        }

        .upload-modal.is-closing .upload-modal__backdrop {
            animation: modalBackdropOut 150ms ease-in forwards;
        }

        .upload-modal.is-closing .upload-modal__panel {
            animation: modalZoomOut 150ms ease-in forwards;
        }

        .upload-modal__backdrop {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.65);
        }

        .upload-modal__panel {
            position: relative;
            z-index: 1;
            width: min(720px, 100%);
            max-height: 85vh;
            overflow: auto;
            background: #fff;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 24px 70px rgba(0, 0, 0, 0.35);
        }

        .upload-modal__header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 10px;
        }

        .upload-modal__header h3 {
            color: #8b1d2c;
            font-size: 24px;
            font-weight: 800;
        }

        .upload-modal__close {
            border: none;
            background: transparent;
            color: #8b1d2c;
            font-size: 34px;
            line-height: 1;
            cursor: pointer;
        }

        .upload-modal__description {
            color: #6f5d5d;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .upload-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 16px 0;
            border-top: 1px solid #ead8d8;
        }

        .upload-item strong {
            color: #8b1d2c;
            display: block;
            margin-bottom: 4px;
        }

        .upload-item p {
            color: #6f5d5d;
            font-size: 13px;
        }

        .upload-item input[type="file"] {
            max-width: 260px;
            width: 100%;
        }

        .upload-modal__footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 18px;
        }

        .upload-modal__secondary {
            border: none;
            border-radius: 8px;
            background: #8b1d2c;
            color: #fff;
            font-weight: 700;
            padding: 12px 18px;
            cursor: pointer;
        }

        @keyframes modalZoomIn {
            from {
                transform: scale(0.94);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        @keyframes modalZoomOut {
            from {
                transform: scale(1);
                opacity: 1;
            }
            to {
                transform: scale(0.94);
                opacity: 0;
            }
        }

        @keyframes modalBackdropIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes modalBackdropOut {
            from {
                opacity: 1;
            }
            to {
                opacity: 0;
            }
        }

        @media (max-width: 700px) {
            .upload-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .upload-item input[type="file"] {
                max-width: 100%;
            }

            .upload-modal__panel {
                padding: 18px;
            }
        }
    </style>
</head>
<body>

    <div class="page-wrap">
        <div class="card">
            <h1 class="form-title">Vehicle Registration</h1>

            <form id="vehicleRegistrationForm" method="POST" action="#" enctype="multipart/form-data">
                @csrf

                <h2 class="section-title">Personal Information</h2>
                <div class="row row-4">
                    <input type="text" name="first_name" placeholder="First Name" value="{{ old('first_name') }}">
                    <input type="text" name="middle_name" placeholder="Middle Name (optional)" value="{{ old('middle_name') }}">
                    <input type="text" name="last_name" placeholder="Last Name" value="{{ old('last_name') }}">
                    <input id="sr_code" type="text" name="sr_code" placeholder="SR-Code (e.g. 23-12345)" value="{{ old('sr_code') }}" inputmode="numeric" pattern="^\d{2}-\d{5}$" maxlength="8" title="Format: 23-67240" oninput="formatSrCode(this)">
                </div>

                <div class="row row-2">
                    <input type="email" name="gsuite_account" placeholder="Gsuite Account" value="{{ old('gsuite_account') }}" autocomplete="email">
                    <input type="text" name="contact_number" placeholder="Contact Number" value="{{ old('contact_number') }}" inputmode="numeric" pattern="\d{11}" maxlength="11" oninput="this.value=this.value.replace(/\D/g,'').slice(0,11)">
                </div>

                <div class="row row-1">
                    <input type="text" name="full_address_street" placeholder="Street / House No., Barangay" value="{{ old('full_address_street') }}">
                </div>

                <div class="address-group" style="display:flex; gap:16px; width:100%; max-width:100%; align-items:stretch;">
                    <select
                        name="full_address_province"
                        id="full_address_province"
                        data-philippines-province-select
                        data-city-select-id="full_address_city"
                        data-selected-value="{{ old('full_address_province') }}"
                        style="flex:1 1 0; min-width:0;"
                    >
                        <option value="" disabled selected hidden>Select Province</option>
                    </select>
                    <select
                        name="full_address_city"
                        id="full_address_city"
                        data-philippines-city-select
                        data-selected-value="{{ old('full_address_city') }}"
                        style="flex:1 1 0; min-width:0;"
                    >
                        <option value="" disabled selected hidden>Select City</option>
                    </select>
                    <input type="text" name="postal_code" placeholder="Postal Code" value="{{ old('postal_code') }}" style="flex:1 1 0; min-width:0;" inputmode="numeric" pattern="\d{4}" maxlength="4" oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)">
                </div>

                <label class="checkbox-row">
                    <input type="checkbox" id="ownVehicleCheck" name="own_vehicle">
                    <span>Vehicle is registered under my name</span>
                </label>

                <div id="guardianSection">
                    <h2 class="section-title">Guardian Information</h2>
                    <div class="row row-2">
                        <input type="text" name="guardian_name" placeholder="Full Name" value="{{ old('guardian_name') }}">
                        <input type="text" name="guardian_contact" placeholder="Contact Number" value="{{ old('guardian_contact') }}" inputmode="numeric" pattern="\d{11}" maxlength="11" oninput="this.value=this.value.replace(/\D/g,'').slice(0,11)">
                    </div>

                    <div class="row row-1">
                        <input type="text" name="guardian_address_street" placeholder="Street / House No., Barangay" value="{{ old('guardian_address_street') }}">
                    </div>

                    <div class="address-group" style="display:flex; gap:16px; width:100%; max-width:100%; align-items:stretch;">
                        <select
                            name="guardian_address_province"
                            id="guardian_address_province"
                            data-philippines-province-select
                            data-city-select-id="guardian_address_city"
                            data-selected-value="{{ old('guardian_address_province') }}"
                            style="flex:1 1 0; min-width:0;"
                        >
                            <option value="" disabled selected hidden>Select Province</option>
                        </select>
                        <select
                            name="guardian_address_city"
                            id="guardian_address_city"
                            data-philippines-city-select
                            data-selected-value="{{ old('guardian_address_city') }}"
                            style="flex:1 1 0; min-width:0;"
                        >
                            <option value="" disabled selected hidden>Select City</option>
                        </select>
                        <input type="text" name="guardian_postal_code" placeholder="Postal Code" value="{{ old('guardian_postal_code') }}" style="flex:1 1 0; min-width:0;" inputmode="numeric" pattern="\d{4}" maxlength="4" oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)">
                    </div>

                    <div class="note-row">
                        <p class="note-text">
                            Note: If the vehicle is not registered under the applicant's name,
                            an <strong>authorization letter</strong> and a <strong>valid ID with signature</strong>
                            of the guardian are required for consent verification.
                        </p>
                        <button type="button" class="upload-btn js-open-upload-modal" data-modal-target="guardianRequirementsModal">
                            <span class="upload-icon">&#9650;</span> Upload Requirements
                        </button>
                    </div>
                </div>

                <h2 class="section-title">Vehicle Information</h2>
                <div class="row row-2">
                    <input type="text" name="plate_number" placeholder="Plate Number" value="{{ old('plate_number') }}">
                    <input type="text" name="vehicle_color" placeholder="Vehicle Color" value="{{ old('vehicle_color') }}">
                </div>

                <div class="row row-2">
                    <input type="text" name="vehicle_model" placeholder="Vehicle Model" value="{{ old('vehicle_model') }}">
                    <select name="vehicle_type">
                        <option value="" disabled selected hidden>Vehicle Type</option>
                        <option value="car">Car</option>
                        <option value="motorcycle">Motorcycle</option>
                        <option value="tricycle">Tricycle</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="note-row">
                    <p class="note-text">
                        Ensure that all required documents are uploaded before submission,
                        including the <strong>Official Receipt</strong> (OR), <strong>Certificate of Registration</strong> (CR),
                        and the applicant's <strong>Driver's License</strong>.
                    </p>
                    <button type="button" class="upload-btn js-open-upload-modal" data-modal-target="vehicleRequirementsModal">
                        <span class="upload-icon">&#9650;</span> Upload Requirements
                    </button>
                </div>

                @if ($errors->any())
                    <p class="error-text">{{ $errors->first() }}</p>
                @endif

                <button type="submit" class="btn-submit">Submit</button>
            </form>
        </div>
    </div>

    <div class="upload-modal" id="guardianRequirementsModal" aria-hidden="true" style="display:none;">
        <div class="upload-modal__backdrop js-close-upload-modal"></div>
        <div class="upload-modal__panel" role="dialog" aria-modal="true" aria-labelledby="guardianRequirementsTitle">
            <div class="upload-modal__header">
                <h3 id="guardianRequirementsTitle">Guardian Requirements</h3>
                <button type="button" class="upload-modal__close js-close-upload-modal" aria-label="Close popup">&times;</button>
            </div>

            <p class="upload-modal__description">Upload the files in the correct slots below.</p>

            <div class="upload-item">
                <div>
                    <strong>1. Authorization Letter</strong>
                    <p>Upload the signed authorization letter here.</p>
                </div>
                <input type="file" name="guardian_authorization_letter" accept=".png,.jpg,.jpeg,.docx,.pdf" form="vehicleRegistrationForm">
            </div>

            <div class="upload-item">
                <div>
                    <strong>2. Valid ID with 3 Signatures</strong>
                    <p>Upload the valid ID showing the 3 signature placements here.</p>
                </div>
                <input type="file" name="guardian_valid_id" accept=".png,.jpg,.jpeg,.docx,.pdf" form="vehicleRegistrationForm">
            </div>

            <div class="upload-modal__footer">
                <button type="button" class="upload-modal__secondary js-close-upload-modal">Done</button>
            </div>
        </div>
    </div>

    <div class="upload-modal" id="vehicleRequirementsModal" aria-hidden="true" style="display:none;">
        <div class="upload-modal__backdrop js-close-upload-modal"></div>
        <div class="upload-modal__panel" role="dialog" aria-modal="true" aria-labelledby="vehicleRequirementsTitle">
            <div class="upload-modal__header">
                <h3 id="vehicleRequirementsTitle">Vehicle Requirements</h3>
                <button type="button" class="upload-modal__close js-close-upload-modal" aria-label="Close popup">&times;</button>
            </div>

            <p class="upload-modal__description">Upload each document in the matching slot below.</p>

            <div class="upload-item">
                <div>
                    <strong>1. Official Receipt (OR)</strong>
                    <p>Upload the OR file here.</p>
                </div>
                <input type="file" name="vehicle_official_receipt" accept=".png,.jpg,.jpeg,.docx,.pdf" form="vehicleRegistrationForm">
            </div>

            <div class="upload-item">
                <div>
                    <strong>2. Certificate of Registration (CR)</strong>
                    <p>Upload the CR file here.</p>
                </div>
                <input type="file" name="vehicle_certificate_registration" accept=".png,.jpg,.jpeg,.docx,.pdf" form="vehicleRegistrationForm">
            </div>

            <div class="upload-item">
                <div>
                    <strong>3. Driver's License</strong>
                    <p>Upload the applicant's driver's license here.</p>
                </div>
                <input type="file" name="vehicle_drivers_license" accept=".png,.jpg,.jpeg,.docx,.pdf" form="vehicleRegistrationForm">
            </div>

            <div class="upload-modal__footer">
                <button type="button" class="upload-modal__secondary js-close-upload-modal">Done</button>
            </div>
        </div>
    </div>

    <div class="upload-modal" id="incompleteModal" aria-hidden="true" style="display:none;">
        <div class="upload-modal__backdrop js-close-upload-modal"></div>
        <div class="upload-modal__panel" role="dialog" aria-modal="true" aria-labelledby="incompleteTitle">
            <div class="upload-modal__header">
                <h3 id="incompleteTitle">Incomplete Form</h3>
                <button type="button" class="upload-modal__close js-close-upload-modal" aria-label="Close popup">&times;</button>
            </div>

            <p class="upload-modal__description">Please complete the following required fields before submitting:</p>
            <ul id="incompleteList" style="margin:0 0 12px 18px; color:#6f5d5d;"></ul>

            <div class="upload-modal__footer">
                <button type="button" class="upload-modal__secondary js-close-upload-modal">OK</button>
            </div>
        </div>
    </div>

    <script>
        // Toggle guardian section based on the "registered under my name" checkbox
        const ownVehicleCheck = document.getElementById('ownVehicleCheck');
        const guardianSection = document.getElementById('guardianSection');
        const uploadModals = document.querySelectorAll('.upload-modal');

        function openUploadModal(modalId) {
            const modal = document.getElementById(modalId);

            if (!modal) {
                return;
            }

            clearTimeout(modal.closeTimer);
            modal.classList.remove('is-closing');
            modal.style.display = 'flex';
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
        }

        function closeUploadModals() {
            uploadModals.forEach((modal) => {
                if (!modal.classList.contains('is-open')) {
                    return;
                }

                modal.classList.add('is-closing');
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');

                clearTimeout(modal.closeTimer);
                modal.closeTimer = setTimeout(() => {
                    modal.style.display = 'none';
                    modal.classList.remove('is-closing');
                }, 160);
            });
        }

        document.querySelectorAll('.js-open-upload-modal').forEach((button) => {
            button.addEventListener('click', () => {
                openUploadModal(button.dataset.modalTarget);
            });
        });

        document.querySelectorAll('.js-close-upload-modal').forEach((button) => {
            button.addEventListener('click', closeUploadModals);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeUploadModals();
            }
        });

        const allowedExtensions = ['png', 'jpg', 'jpeg', 'docx', 'pdf'];
        const gsuiteDomain = '@g.batstate-u.edu.ph';

        function formatGsuiteAccount(el) {
            const rawValue = (el.value || '').trim().toLowerCase();

            if (!rawValue) {
                el.value = '';
                return;
            }

            if (rawValue.endsWith(gsuiteDomain)) {
                el.value = rawValue;
                return;
            }

            el.value = rawValue.replace(/@.*$/, '') + gsuiteDomain;
        }

        function ensureGsuiteDomain(el) {
            if (!el) {
                return;
            }

            const rawValue = (el.value || '').trim();

            if (!rawValue) {
                return;
            }

            if (!rawValue.toLowerCase().endsWith(gsuiteDomain)) {
                el.value = rawValue.replace(/@.*$/, '') + gsuiteDomain;
            }
        }

        function syncGsuiteWithSrCode(srCodeEl, gsuiteEl) {
            if (!srCodeEl || !gsuiteEl || gsuiteEl.dataset.manualEdit === 'true') {
                return;
            }

            const srValue = (srCodeEl.value || '').trim();

            if (!srValue) {
                gsuiteEl.value = '';
                return;
            }

            if (!/^\d{2}-\d{5}$/.test(srValue)) {
                gsuiteEl.value = '';
                return;
            }

            gsuiteEl.value = srValue + gsuiteDomain;
        }

        function formatSrCode(el){
            // keep only digits, limit to 7 (2 + 5)
            let v = el.value.replace(/\D/g,'').slice(0,7);
            if(v.length > 2){
                el.value = v.slice(0,2) + '-' + v.slice(2);
            } else {
                el.value = v;
            }
        }

        document.querySelectorAll('.upload-modal input[type="file"]').forEach((input) => {
            input.addEventListener('change', () => {
                const selectedFile = input.files && input.files[0];

                if (!selectedFile) {
                    return;
                }

                const extension = selectedFile.name.split('.').pop().toLowerCase();

                if (!allowedExtensions.includes(extension)) {
                    alert('Only PNG, JPEG, DOCX, and PDF files are allowed.');
                    input.value = '';
                }
            });
        });

        function syncGuardianVisibility() {
            guardianSection.style.display = ownVehicleCheck.checked ? 'none' : 'block';
        }

        ownVehicleCheck.addEventListener('change', syncGuardianVisibility);
        syncGuardianVisibility(); // set initial state on page load

        const gsuiteAccountInput = document.querySelector('input[name="gsuite_account"]');
        const srCodeInput = document.getElementById('sr_code');
        if (gsuiteAccountInput) {
            gsuiteAccountInput.dataset.manualEdit = 'false';
            formatGsuiteAccount(gsuiteAccountInput);
            gsuiteAccountInput.addEventListener('input', () => {
                gsuiteAccountInput.dataset.manualEdit = 'true';
                formatGsuiteAccount(gsuiteAccountInput);
            });
            gsuiteAccountInput.addEventListener('blur', () => ensureGsuiteDomain(gsuiteAccountInput));
        }

        if (srCodeInput && gsuiteAccountInput) {
            srCodeInput.addEventListener('input', () => {
                syncGsuiteWithSrCode(srCodeInput, gsuiteAccountInput);
            });
            syncGsuiteWithSrCode(srCodeInput, gsuiteAccountInput);
        }

        // Client-side required-field check on submit (middle name is optional)
        const form = document.getElementById('vehicleRegistrationForm');
        form.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });
        form.addEventListener('submit', function(e){
            // Prevent actual navigation/submission — no destination configured yet
            e.preventDefault();

            ensureGsuiteDomain(gsuiteAccountInput);

            const required = [
                'first_name','last_name','sr_code','gsuite_account','contact_number',
                'full_address_street','full_address_city','full_address_province','postal_code',
                'plate_number','vehicle_color','vehicle_model','vehicle_type'
            ];

            if (guardianSection.style.display !== 'none'){
                required.push('guardian_name','guardian_contact','guardian_address_street',
                    'guardian_address_city','guardian_address_province','guardian_postal_code');
            }

            const missing = [];
            required.forEach((name) => {
                const el = form.querySelector('[name="' + name + '"]');
                if (!el) return;
                const val = (el.value || '').toString().trim();
                if (val === '') missing.push(name);
            });

            // Check required form fields
            if (missing.length > 0){
                const labels = {
                    first_name: 'First Name', last_name: 'Last Name', sr_code: 'SR Code',
                    gsuite_account: 'Gsuite Account', contact_number: 'Contact Number',
                    full_address_street: 'Street / House No., Barangay', full_address_city: 'City', full_address_province: 'Province', postal_code: 'Postal Code',
                    plate_number: 'Plate Number', vehicle_color: 'Vehicle Color', vehicle_model: 'Vehicle Model', vehicle_type: 'Vehicle Type',
                    guardian_name: 'Guardian Full Name', guardian_contact: 'Guardian Contact Number', guardian_address_street: 'Guardian Street / House No., Barangay',
                    guardian_address_city: 'Guardian City', guardian_address_province: 'Guardian Province', guardian_postal_code: 'Guardian Postal Code'
                };

                const list = document.getElementById('incompleteList');
                list.innerHTML = '';
                missing.forEach((n) => {
                    const li = document.createElement('li');
                    li.textContent = labels[n] || n;
                    list.appendChild(li);
                });

                openUploadModal('incompleteModal');
                const firstEl = form.querySelector('[name="' + missing[0] + '"]');
                if (firstEl) firstEl.focus();
                return;
            }

            // Check required file uploads (vehicle docs always required; guardian docs required when guardian section visible)
            const requiredFiles = [
                { name: 'vehicle_official_receipt', label: 'Official Receipt (OR)' },
                { name: 'vehicle_certificate_registration', label: 'Certificate of Registration (CR)' },
                { name: 'vehicle_drivers_license', label: "Driver's License" }
            ];

            if (guardianSection.style.display !== 'none'){
                requiredFiles.push({ name: 'guardian_authorization_letter', label: 'Authorization Letter' });
                requiredFiles.push({ name: 'guardian_valid_id', label: 'Guardian Valid ID' });
            }

            const missingFiles = [];
            requiredFiles.forEach((f) => {
                const input = document.querySelector('input[name="' + f.name + '"]');
                if (!input || !input.files || input.files.length === 0) missingFiles.push(f.label);
            });

            if (missingFiles.length > 0){
                // show modal with file list
                const list = document.getElementById('incompleteList');
                list.innerHTML = '';
                missingFiles.forEach((label) => {
                    const li = document.createElement('li');
                    li.textContent = label;
                    list.appendChild(li);
                });
                openUploadModal('incompleteModal');
                return;
            }

            // All checks passed — submission is intentionally disabled for now
            alert('Form validated and all required documents attached. Submission is disabled — no destination configured yet.');
        });
    </script>

</body>
</html>