{{--
    PUBLIC FORM (NEW student): The REGISTRATION form — what students without an account visit (not logged in).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAGDA - Vehicle Registration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/vehicleRegistration.css', 'resources/js/app.js'])
</head>
<body>

    <div class="page-wrap">
        <div class="card" id="registrationCard" style="display:none;">
            <div class="back-header">
                <a href="{{ route('login') }}" class="btn-back"><i class="fa-solid fa-arrow-left"></i></a>
                <h1 class="form-title">Vehicle Registration</h1>
            </div>

            <form id="vehicleRegistrationForm" method="POST" action="{{ route('vehicle.register.post') }}" enctype="multipart/form-data" novalidate>
                @csrf

                <p class="required-notice">Fields marked with <span class="ast">*</span> are required.</p>

                <h2 class="section-title">Personal Information</h2>
                <div class="row row-4">
                    <input type="text" name="first_name" placeholder="First Name *" value="{{ old('first_name') }}" data-titlecase oninput="this.value=this.value.replace(/[0-9]/g,'')">
                    <input type="text" name="middle_name" placeholder="Middle Name (optional)" value="{{ old('middle_name') }}" data-titlecase oninput="this.value=this.value.replace(/[0-9]/g,'')">
                    <input type="text" name="last_name" placeholder="Last Name *" value="{{ old('last_name') }}" data-titlecase oninput="this.value=this.value.replace(/[0-9]/g,'')">
                    <input id="sr_code" type="text" name="sr_code" placeholder="SR-Code *" value="{{ old('sr_code') }}" inputmode="numeric" pattern="^\d{2}-\d{5}$" maxlength="8" title="Format: 23-67240" oninput="formatSrCode(this)">
                </div>

                <div class="row row-2">
                    <input type="email" name="gsuite_account" placeholder="Gsuite Account *" value="{{ old('gsuite_account') }}" autocomplete="email">
                    <input type="text" name="contact_number" placeholder="Contact Number *" value="{{ old('contact_number') }}" inputmode="numeric" pattern="\d{11}" maxlength="11" oninput="this.value=this.value.replace(/\D/g,'').slice(0,11)">
                </div>

                <div class="row row-1">
                    <input type="text" name="full_address_street" placeholder="Street / House No., Barangay *" value="{{ old('full_address_street') }}" data-titlecase>
                </div>

                <div class="address-group">
                    <select
                        name="full_address_province"
                        id="full_address_province"
                        data-philippines-province-select
                        data-city-select-id="full_address_city"
                        data-selected-value="{{ old('full_address_province') }}"
                        required
                    >
                        <option value="" disabled selected hidden>Select Province *</option>
                    </select>
                    <select
                        name="full_address_city"
                        id="full_address_city"
                        data-philippines-city-select
                        data-selected-value="{{ old('full_address_city') }}"
                        required
                    >
                        <option value="" disabled selected hidden>Select City *</option>
                    </select>
                    <input type="text" name="postal_code" placeholder="Postal Code *" value="{{ old('postal_code') }}" inputmode="numeric" pattern="\d{4}" maxlength="4" oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)">
                </div>

                <label class="checkbox-row">
                    <input type="checkbox" id="ownVehicleCheck" name="own_vehicle">
                    <span>Vehicle is registered under my name</span>
                </label>

                <div id="guardianSection">
                    <h2 class="section-title">Guardian Information</h2>
                    <div class="row row-2">
                        <input type="text" name="guardian_name" placeholder="Full Name *" value="{{ old('guardian_name') }}" data-titlecase oninput="this.value=this.value.replace(/[0-9]/g,'')">
                        <input type="text" name="guardian_contact" placeholder="Contact Number *" value="{{ old('guardian_contact') }}" inputmode="numeric" pattern="\d{11}" maxlength="11" oninput="this.value=this.value.replace(/\D/g,'').slice(0,11)">
                    </div>

                    <div class="row row-1">
                        <input type="text" name="guardian_address_street" placeholder="Street / House No., Barangay *" value="{{ old('guardian_address_street') }}" data-titlecase>
                    </div>

                    <div class="address-group">
                        <select
                            name="guardian_address_province"
                            id="guardian_address_province"
                            data-philippines-province-select
                            data-city-select-id="guardian_address_city"
                            data-selected-value="{{ old('guardian_address_province') }}"
                            required
                        >
                            <option value="" disabled selected hidden>Select Province *</option>
                        </select>
                        <select
                            name="guardian_address_city"
                            id="guardian_address_city"
                            data-philippines-city-select
                            data-selected-value="{{ old('guardian_address_city') }}"
                            required
                        >
                            <option value="" disabled selected hidden>Select City *</option>
                        </select>
                        <input type="text" name="guardian_postal_code" placeholder="Postal Code *" value="{{ old('guardian_postal_code') }}" inputmode="numeric" pattern="\d{4}" maxlength="4" oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)">
                    </div>

                    <div class="note-row">
                        <p class="note-text">
                            Note: If the vehicle is not registered under the applicant's name,
                            an <strong>authorization letter</strong> and a <strong>valid ID with signature</strong>
                            of the guardian are required for consent verification.
                        </p>
                        <button type="button" class="upload-btn js-open-upload-modal" data-modal-target="guardianRequirementsModal">
                            <span class="upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></span> Upload Requirements
                        </button>
                    </div>
                </div>

                <h2 class="section-title">Vehicle Information</h2>
                <div class="row row-2">
                    <input type="text" name="plate_number" placeholder="Plate Number *" value="{{ old('plate_number') }}" oninput="this.value=this.value.toUpperCase()">
                    <input type="text" name="vehicle_color" placeholder="Vehicle Color *" value="{{ old('vehicle_color') }}" data-titlecase>
                </div>

                <div class="row row-2">
                    <input type="text" name="vehicle_model" placeholder="Vehicle Model *" value="{{ old('vehicle_model') }}" data-titlecase>
                    <select name="vehicle_type" required>
                        <option value="" disabled selected hidden>Vehicle Type *</option>
                        <option value="Car">Car</option>
                        <option value="Motorcycle">Motorcycle</option>
                        <option value="Tricycle">Tricycle</option>
                        <option value="Others">Others</option>
                    </select>
                </div>

                <div class="note-row">
                    <p class="note-text">
                        Ensure that all required documents are uploaded before submission,
                        including the <strong>Official Receipt</strong> (OR), <strong>Certificate of Registration</strong> (CR),
                        and the applicant's <strong>Driver's License</strong>.
                    </p>
                    <button type="button" class="upload-btn js-open-upload-modal" data-modal-target="vehicleRequirementsModal">
                        <span class="upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></span> Upload Requirements
                    </button>
                </div>

                @if ($errors->any())
                    <p class="error-text">{{ $errors->first() }}</p>
                @endif

                <button type="submit" class="btn-submit">Submit</button>
            </form>
        </div>
    </div>

    <div class="upload-modal" id="guardianRequirementsModal" aria-hidden="true">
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
                    <p>Upload the signed authorization letter here (PDF).</p>
                </div>
                <div class="upload-field">
                    <input type="file" name="guardian_authorization_letter" accept=".pdf" form="vehicleRegistrationForm">
                    <span class="upload-status"></span>
                </div>
            </div>

            <div class="upload-item">
                <div>
                    <strong>2. Valid ID with 3 Signatures</strong>
                    <p>Upload the valid ID showing the 3 signature placements here (JPG or PDF).</p>
                </div>
                <div class="upload-field">
                    <input type="file" name="guardian_valid_id" accept=".jpg,.jpeg,.pdf" form="vehicleRegistrationForm">
                    <span class="upload-status"></span>
                </div>
            </div>

            <div class="upload-success" id="guardianUploadSuccess" hidden>
                <i class="fa-solid fa-circle-check"></i> Uploaded Successfully
            </div>

            <div class="upload-modal__footer">
                <button type="button" class="upload-modal__secondary js-close-upload-modal">Done</button>
            </div>
        </div>
    </div>

    <div class="upload-modal" id="vehicleRequirementsModal" aria-hidden="true">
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
                    <p>Upload the OR file here (PDF).</p>
                </div>
                <div class="upload-field">
                    <input type="file" name="vehicle_official_receipt" accept=".pdf" form="vehicleRegistrationForm">
                    <span class="upload-status"></span>
                </div>
            </div>

            <div class="upload-item">
                <div>
                    <strong>2. Certificate of Registration (CR)</strong>
                    <p>Upload the CR file here (PDF).</p>
                </div>
                <div class="upload-field">
                    <input type="file" name="vehicle_certificate_registration" accept=".pdf" form="vehicleRegistrationForm">
                    <span class="upload-status"></span>
                </div>
            </div>

            <div class="upload-item">
                <div>
                    <strong>3. Driver's License</strong>
                    <p>Upload the applicant's driver's license here (JPG or PDF).</p>
                </div>
                <div class="upload-field">
                    <input type="file" name="vehicle_drivers_license" accept=".jpg,.jpeg,.pdf" form="vehicleRegistrationForm">
                    <span class="upload-status"></span>
                </div>
            </div>

            <div class="upload-success" id="vehicleUploadSuccess" hidden>
                <i class="fa-solid fa-circle-check"></i> Uploaded Successfully
            </div>

            <div class="upload-modal__footer">
                <button type="button" class="upload-modal__secondary js-close-upload-modal">Done</button>
            </div>
        </div>
    </div>

    <div class="upload-modal is-open" id="privacyModal" aria-hidden="false">
        <div class="upload-modal__backdrop"></div>
        <div class="upload-modal__panel" role="dialog" aria-modal="true" aria-labelledby="privacyTitle">
            <div class="upload-modal__header">
                <h3 id="privacyTitle">Data Privacy Notice & Consent</h3>
            </div>

            <div class="privacy-content">
                <p>The Logging Automation for Gate-entry Data Acquisition (LAGDA) collects and processes your personal information and vehicle documents for the sole purpose of campus gate-entry management, vehicle registration verification, and access control.</p>

                <p><strong>Purpose of Data Collection.</strong> The information you provide — including your name, student ID, contact details, vehicle information, and uploaded documents — will be used exclusively for:</p>
                <ul>
                    <li>Processing your vehicle registration or renewal application</li>
                    <li>Verifying vehicle ownership and documentation</li>
                    <li>Facilitating gate-entry access through QR code and license plate recognition</li>
                    <li>Maintaining accurate entry and exit records for campus security</li>
                </ul>

                <p><strong>Data Protection.</strong> Your personal data and documents are protected in accordance with the Data Privacy Act of 2012 (Republic Act No. 10173). Appropriate organizational, physical, and technical security measures are in place to safeguard your information against unauthorized access, alteration, disclosure, or destruction.</p>

                <p><strong>Data Retention &amp; Non-Disclosure.</strong> Your information will be retained only for as long as necessary for the stated purposes. It will not be shared with, sold to, or used by any third party for purposes other than those described above.</p>

                <p>By clicking <strong>"I Accept"</strong>, you consent to the collection and processing of your personal information and documents as described herein.</p>
            </div>

            <div class="upload-modal__footer" style="justify-content:space-between;">
                <button type="button" class="privacy-btn-decline" onclick="window.location='{{ route('login') }}'">Decline</button>
                <button type="button" class="upload-modal__secondary" onclick="acceptPrivacy()">I Accept</button>
            </div>
        </div>
    </div>

    <div class="upload-modal" id="incompleteModal" aria-hidden="true">
        <div class="upload-modal__backdrop js-close-upload-modal"></div>
        <div class="upload-modal__panel" role="dialog" aria-modal="true" aria-labelledby="incompleteTitle">
            <div class="upload-modal__header">
                <h3 id="incompleteTitle">Incomplete Form</h3>
                <button type="button" class="upload-modal__close js-close-upload-modal" aria-label="Close popup">&times;</button>
            </div>

            <p class="upload-modal__description">Please complete the following required fields before submitting:</p>
            <ul id="incompleteList" class="incomplete-list"></ul>

            <div class="upload-modal__footer">
                <button type="button" class="upload-modal__secondary js-close-upload-modal">OK</button>
            </div>
        </div>
    </div>

    <script>
        function acceptPrivacy() {
            const modal = document.getElementById('privacyModal');
            modal.classList.remove('is-open');
            modal.classList.add('is-closing');
            setTimeout(() => {
                modal.style.display = 'none';
                document.getElementById('registrationCard').style.display = '';
            }, 160);
        }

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
            document.activeElement?.blur();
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

        function toTitleCase(str) {
            return str.replace(/\w\S*/g, (txt) => txt.charAt(0).toUpperCase() + txt.slice(1).toLowerCase());
        }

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

        document.querySelectorAll('input[data-titlecase]').forEach((input) => {
            input.addEventListener('input', function () {
                const start = this.selectionStart;
                const end = this.selectionEnd;
                this.value = toTitleCase(this.value);
                this.setSelectionRange(start, end);
            });
        });

        document.querySelectorAll('.upload-modal input[type="file"]').forEach((input) => {
            input.addEventListener('change', () => {
                const selectedFile = input.files && input.files[0];

                if (!selectedFile) {
                    updateUploadStatus(input);
                    return;
                }

                const extension = selectedFile.name.split('.').pop().toLowerCase();

                if (!allowedExtensions.includes(extension)) {
                    alert('Only PNG, JPEG, DOCX, and PDF files are allowed.');
                    input.value = '';
                }

                updateUploadStatus(input);
            });
        });

        function updateUploadStatus(input) {
            const modal = input.closest('.upload-modal');
            if (!modal) return;

            const items = modal.querySelectorAll('.upload-item');

            items.forEach((item) => {
                const fileInput = item.querySelector('input[type="file"]');
                const statusEl = item.querySelector('.upload-status');

                if (fileInput && fileInput.files && fileInput.files.length > 0) {
                    item.classList.add('is-uploaded');
                    if (statusEl) {
                        statusEl.innerHTML = '<button type="button" class="upload-change">Replace File</button><span class="upload-filename">' + fileInput.files[0].name + '</span>';
                        statusEl.querySelector('.upload-change').addEventListener('click', () => {
                            fileInput.click();
                        });
                    }
                } else {
                    item.classList.remove('is-uploaded');
                    if (statusEl) statusEl.innerHTML = '';
                }
            });

            const allUploaded = Array.from(items).every((item) => {
                const fileInput = item.querySelector('input[type="file"]');
                return fileInput && fileInput.files && fileInput.files.length > 0;
            });

            const successEl = modal.querySelector('.upload-success');
            if (successEl) {
                successEl.hidden = !allUploaded;
            }
        }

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
            ensureGsuiteDomain(gsuiteAccountInput);

            const missingItems = [];

            // Check required text fields
            const required = [
                'first_name','last_name','sr_code','gsuite_account','contact_number',
                'full_address_street','full_address_city','full_address_province','postal_code',
                'plate_number','vehicle_color','vehicle_model','vehicle_type'
            ];

            if (guardianSection.style.display !== 'none'){
                required.push('guardian_name','guardian_contact','guardian_address_street',
                    'guardian_address_city','guardian_address_province','guardian_postal_code');
            }

            const labels = {
                first_name: 'First Name', last_name: 'Last Name', sr_code: 'SR Code',
                gsuite_account: 'Gsuite Account', contact_number: 'Contact Number',
                full_address_street: 'Street / House No., Barangay', full_address_city: 'City', full_address_province: 'Province', postal_code: 'Postal Code',
                plate_number: 'Plate Number', vehicle_color: 'Vehicle Color', vehicle_model: 'Vehicle Model', vehicle_type: 'Vehicle Type',
                guardian_name: 'Guardian Full Name', guardian_contact: 'Guardian Contact Number', guardian_address_street: 'Guardian Street / House No., Barangay',
                guardian_address_city: 'Guardian City', guardian_address_province: 'Guardian Province', guardian_postal_code: 'Guardian Postal Code'
            };

            required.forEach((name) => {
                const el = form.querySelector('[name="' + name + '"]');
                if (!el) return;
                const val = (el.value || '').toString().trim();
                if (val === '') missingItems.push(labels[name] || name);
            });

            // Check required file uploads
            const requiredFiles = [
                { name: 'vehicle_official_receipt', label: 'Official Receipt (OR)' },
                { name: 'vehicle_certificate_registration', label: 'Certificate of Registration (CR)' },
                { name: 'vehicle_drivers_license', label: "Driver's License" }
            ];

            if (guardianSection.style.display !== 'none'){
                requiredFiles.push({ name: 'guardian_authorization_letter', label: 'Authorization Letter' });
                requiredFiles.push({ name: 'guardian_valid_id', label: 'Guardian Valid ID' });
            }

            requiredFiles.forEach((f) => {
                const input = document.querySelector('input[name="' + f.name + '"]');
                if (!input || !input.files || input.files.length === 0) missingItems.push(f.label);
            });

            if (missingItems.length > 0){
                e.preventDefault();
                const list = document.getElementById('incompleteList');
                list.innerHTML = '';
                missingItems.forEach((item) => {
                    const li = document.createElement('li');
                    li.textContent = item;
                    list.appendChild(li);
                });
                openUploadModal('incompleteModal');
                return;
            }

            // All checks passed — allow submission
        });
    </script>

</body>
</html>