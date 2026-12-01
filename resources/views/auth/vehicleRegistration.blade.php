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

    @php
        // The privacy modal only shows on the FIRST visit. If old() has values
        // or there are server errors, the form was already submitted and bounced
        // back — the student already accepted the privacy notice once.
        $alreadySubmitted = old() !== [] || $errors->any();
    @endphp
    <div class="page-wrap">
        <div class="card" id="registrationCard" style="display:{{ $alreadySubmitted ? 'block' : 'none' }};">
            <div class="back-header">
                <a href="{{ route('login') }}" class="btn-back"><i class="fa-solid fa-arrow-left"></i></a>
                <h1 class="form-title">Vehicle Registration</h1>
            </div>

            <form id="vehicleRegistrationForm" method="POST" action="{{ route('vehicle.register.post') }}" enctype="multipart/form-data" novalidate autocomplete="off">
                @csrf

                {{-- BROWSER AUTOFILL IS REFUSED HERE. This form is a
                     hybrid (SR code, G-Suite address, guardian block and
                     documents) — no browser "address profile" matches it,
                     so its suggestions only contaminated fields: street
                     text landing in the SR code, saved emails over the
                     G-Suite field, a suggestion dropdown parked over
                     inputs the student was about to edit. Every address-
                     shaped input below says autocomplete="off" as well,
                     because Chrome weighs the input's own attribute over
                     the form's. --}}

                <p class="required-notice">Fields marked with <span class="ast">*</span> are required.</p>

                <ol class="form-steps" id="formSteps">
                    <li data-step="personal" class="active"><span class="step-num">1</span><span>Personal</span></li>
                    <li data-step="guardian"><span class="step-num">2</span><span>Guardian</span></li>
                    <li data-step="vehicle"><span class="step-num">3</span><span>Vehicle</span></li>
                    <li data-step="documents"><span class="step-num">4</span><span>Documents</span></li>
                </ol>

                <h2 class="section-title">Personal Information</h2>
                <div class="row row-4">
                    <div class="float-field"><input type="text" name="first_name" placeholder=" " value="{{ old('first_name') }}" autocomplete="off" data-titlecase oninput="this.value=this.value.replace(/[0-9]/g,'')"><label>First Name <span class="ast">*</span></label></div>
                    <div class="float-field"><input type="text" name="middle_name" placeholder=" " value="{{ old('middle_name') }}" autocomplete="off" data-titlecase oninput="this.value=this.value.replace(/[0-9]/g,'')"><label>Middle Name</label></div>
                    <div class="float-field"><input type="text" name="last_name" placeholder=" " value="{{ old('last_name') }}" autocomplete="off" data-titlecase oninput="this.value=this.value.replace(/[0-9]/g,'')"><label>Last Name <span class="ast">*</span></label></div>
                    <div class="float-field"><input id="sr_code" type="text" name="sr_code" placeholder=" " value="{{ old('sr_code') }}" autocomplete="off" inputmode="numeric" pattern="^\d{2}-\d{5}$" maxlength="8" title="Format: 23-67240" oninput="formatSrCode(this)"><label>SR-Code <span class="ast">*</span></label></div>
                </div>

                <div class="row row-2">
                    {{-- autocomplete="off" (replacing "email"): Chrome parked its
                         autofill dropdown on this field — clicking it only lit
                         the suggestion list, not a caret, so the field read as
                         frozen while every other field accepted edits. --}}
                    <div class="float-field"><input type="email" name="gsuite_account" placeholder=" " value="{{ old('gsuite_account') }}" autocomplete="off"><label>Gsuite Account <span class="ast">*</span></label></div>
                    <div class="float-field"><input type="text" name="contact_number" placeholder="Enter a complete 11-digit number" value="{{ old('contact_number') }}" autocomplete="off" inputmode="numeric" pattern="\d{11}" maxlength="11" title="Exactly 11 digits (e.g. 09171234567)" oninput="this.setCustomValidity(''); this.value=this.value.replace(/\D/g,'').slice(0,11)" oninvalid="this.setCustomValidity('Contact number must be exactly 11 digits (e.g. 09171234567).')"><label>Contact Number <span class="ast">*</span></label></div>
                </div>

                <div class="row row-1">
                    <div class="float-field"><input type="text" name="full_address_street" placeholder=" " value="{{ old('full_address_street') }}" autocomplete="off" data-titlecase><label>Street / House No., Barangay <span class="ast">*</span></label></div>
                </div>

                <div class="address-group">
                    <div class="float-field"><select
                        name="full_address_province"
                        id="full_address_province"
                        data-philippines-province-select
                        data-city-select-id="full_address_city"
                        data-selected-value="{{ old('full_address_province') }}"
                        data-searchable-select
                        required
                    >
                        <option value="" disabled selected hidden>Select Province *</option>
                    </select><label>Province <span class="ast">*</span></label></div>
                    <div class="float-field"><select
                        name="full_address_city"
                        id="full_address_city"
                        data-philippines-city-select
                        data-selected-value="{{ old('full_address_city') }}"
                        data-searchable-select
                        required
                    >
                        <option value="" disabled selected hidden>Select City *</option>
                    </select><label>City <span class="ast">*</span></label></div>
                    <div class="float-field postal-field"><input type="text" name="postal_code" readonly placeholder="Automatic" value="{{ old('postal_code') }}" inputmode="numeric" pattern="\d{4}" maxlength="4" oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)"><label>Postal Code <span class="ast">*</span></label></div>
                </div>

                <label class="checkbox-row">
                    <input type="checkbox" id="ownVehicleCheck" name="own_vehicle">
                    <span>Vehicle is registered under my name</span>
                </label>

                <div id="guardianSection">
                    <h2 class="section-title">Guardian Information</h2>
                    <div class="row row-2">
                        <div class="float-field"><input type="text" name="guardian_name" placeholder=" " value="{{ old('guardian_name') }}" data-titlecase oninput="this.value=this.value.replace(/[0-9]/g,'')"><label>Full Name <span class="ast">*</span></label></div>
                        <div class="float-field"><input type="text" name="guardian_contact" placeholder=" " value="{{ old('guardian_contact') }}" inputmode="numeric" pattern="\d{11}" maxlength="11" title="Exactly 11 digits (e.g. 09171234567)" oninput="this.setCustomValidity(''); this.value=this.value.replace(/\D/g,'').slice(0,11)" oninvalid="this.setCustomValidity('Guardian contact number must be exactly 11 digits (e.g. 09171234567).')"><label>Contact Number <span class="ast">*</span></label></div>
                    </div>

                    <div class="row row-1">
                        <div class="float-field"><input type="text" name="guardian_address_street" placeholder=" " value="{{ old('guardian_address_street') }}" data-titlecase><label>Street / House No., Barangay <span class="ast">*</span></label></div>
                    </div>

                    <div class="address-group">
                        <div class="float-field"><select
                            name="guardian_address_province"
                            id="guardian_address_province"
                            data-philippines-province-select
                            data-city-select-id="guardian_address_city"
                            data-selected-value="{{ old('guardian_address_province') }}"
                            data-searchable-select
                            required
                        >
                            <option value="" disabled selected hidden>Select Province *</option>
                        </select><label>Province <span class="ast">*</span></label></div>
                        <div class="float-field"><select
                            name="guardian_address_city"
                            id="guardian_address_city"
                            data-philippines-city-select
                            data-selected-value="{{ old('guardian_address_city') }}"
                            data-searchable-select
                            required
                        >
                            <option value="" disabled selected hidden>Select City *</option>
                        </select><label>City <span class="ast">*</span></label></div>
                        <div class="float-field postal-field"><input type="text" name="guardian_postal_code" readonly placeholder="Automatic" value="{{ old('guardian_postal_code') }}" inputmode="numeric" pattern="\d{4}" maxlength="4" oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)"><label>Postal Code <span class="ast">*</span></label></div>
                    </div>

                    <div class="note-row">
                        <p class="note-text">
                            Note: If the vehicle is not registered under the applicant's name,
                            an <strong>authorization letter</strong> and a <strong>valid ID with signature</strong>
                            of the guardian are required for consent verification.
                        </p>
                        <button type="button" class="upload-btn js-open-upload-modal" data-modal-target="guardianRequirementsModal" id="guardianUploadBtn">
                            <span class="upload-icon"><i class="fa-solid fa-file-arrow-up"></i></span> Upload Guardian Documents
                        </button>
                    </div>
                </div>

                <h2 class="section-title">Vehicle Information</h2>
                <div class="row row-2">
                    {{-- A plate is 6 to 7 alphanumerics; separators such as
                         the space in "ABC 1234" are dropped as they are
                         typed, and anything shorter than 6 is refused by
                         the missing-fields check and by the server. --}}
                    <div class="float-field plate-field"><input type="text" name="plate_number" placeholder=" " value="{{ old('plate_number') }}" oninput="this.value=this.value.replace(/[^a-z0-9]/gi, '').slice(0, 7).toUpperCase(); validatePlateLength(this)" onblur="validatePlateLength(this)"><label>Plate Number <span class="ast">*</span></label></div>
                    <div class="float-field"><input type="text" name="vehicle_color" placeholder=" " value="{{ old('vehicle_color') }}" data-titlecase><label>Vehicle Color <span class="ast">*</span></label></div>
                </div>

                <div class="row row-2">
                    <div class="float-field"><input type="text" name="vehicle_model" placeholder=" " value="{{ old('vehicle_model') }}" data-titlecase><label>Vehicle Model <span class="ast">*</span></label></div>
                    <div class="float-field"><select name="vehicle_type" required>
                        <option value="" disabled selected hidden>Vehicle Type *</option>
                        <option value="Car">Car</option>
                        <option value="Motorcycle">Motorcycle</option>
                        <option value="Tricycle">Tricycle</option>
                        <option value="E-Bike">E-Bike</option>
                    </select><label>Vehicle Type <span class="ast">*</span></label></div>
                </div>

                {{-- Says out loud what this form stops asking for once the
                     applicant picks an E-Bike. Nothing is hidden or locked. --}}
                <div class="ebike-hint">
                    <i class="fa-solid fa-circle-info"></i>
                    <p>
                        <strong>E-Bike chosen.</strong> The <strong>Plate Number</strong> is filled in
                        automatically as <strong>N/A</strong>, and the <strong>Vehicle Requirements</strong> —
                        Official Receipt, Certificate of Registration and Driver's License — are
                        <strong>not required</strong>, so their upload button is switched off. Everything
                        else, including the <strong>Guardian Information</strong>, is filled up as usual.
                    </p>
                </div>

                <div class="note-row">
                    <p class="note-text">
                        <span class="note-default">Ensure that all required documents are uploaded before submission,
                        including the <strong>Official Receipt</strong> (OR), <strong>Certificate of Registration</strong> (CR),
                        and the applicant's <strong>Driver's License</strong>.</span>
                        <span class="note-ebike">Nothing to upload here for an <strong>E-Bike</strong> — an e-bike has no OR, no CR and no driver's license to file.</span>
                    </p>
                    <button type="button" class="upload-btn js-open-upload-modal" data-modal-target="vehicleRequirementsModal" id="vehicleUploadBtn">
                        <span class="upload-icon"><i class="fa-solid fa-file-arrow-up"></i></span> Upload Vehicle Documents
                    </button>
                </div>

                @if ($errors->any())
                    <p class="error-text">{{ $errors->first() }}</p>
                @endif

                <label class="checkbox-row">
                    <input type="checkbox" name="certify" id="certifyCheck" value="1">
                    <span>I hereby certify that the information provided herein is true and correct to the best of my knowledge and belief and agree to abide by the University's Traffic, Parking and Security Rules and Regulations. <span class="ast">*</span></span>
                </label>

                <div class="submit-bar">
                    <p class="form-progress" id="formProgress" onclick="openMissingFieldsModal()" role="button" tabindex="0"></p>
                    <button type="submit" class="btn-submit is-locked" id="submitBtn" aria-disabled="true" title="Please complete all required fields">Submit Registration</button>
                </div>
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
                    <input type="file" name="guardian_authorization_letter" data-extensions="pdf" accept=".pdf" form="vehicleRegistrationForm">
                    <span class="upload-status"></span>
                </div>
            </div>

            <div class="upload-item">
                <div>
                    <strong>2. Valid ID with 3 Signatures</strong>
                    <p>Upload the valid ID showing the 3 signature placements here (JPG or PDF).</p>
                </div>
                <div class="upload-field">
                    <input type="file" name="guardian_valid_id" data-extensions="jpg,jpeg,pdf" accept=".jpg,.jpeg,.pdf" form="vehicleRegistrationForm">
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
                    <input type="file" name="vehicle_official_receipt" data-extensions="pdf" accept=".pdf" form="vehicleRegistrationForm">
                    <span class="upload-status"></span>
                </div>
            </div>

            <div class="upload-item">
                <div>
                    <strong>2. Certificate of Registration (CR)</strong>
                    <p>Upload the CR file here (PDF).</p>
                </div>
                <div class="upload-field">
                    <input type="file" name="vehicle_certificate_registration" data-extensions="pdf" accept=".pdf" form="vehicleRegistrationForm">
                    <span class="upload-status"></span>
                </div>
            </div>

            <div class="upload-item">
                <div>
                    <strong>3. Driver's License</strong>
                    <p>Upload the applicant's driver's license here (JPG or PDF).</p>
                </div>
                <div class="upload-field">
                    <input type="file" name="vehicle_drivers_license" data-extensions="jpg,jpeg,pdf" accept=".jpg,.jpeg,.pdf" form="vehicleRegistrationForm">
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

    <div class="upload-modal" id="missingFieldsModal" aria-hidden="true">
        <div class="upload-modal__backdrop js-close-upload-modal"></div>
        <div class="upload-modal__panel" role="dialog" aria-modal="true" aria-labelledby="missingFieldsTitle">
            <div class="upload-modal__header">
                <h3 id="missingFieldsTitle">Incomplete Fields</h3>
                <button type="button" class="upload-modal__close js-close-upload-modal" aria-label="Close popup">&times;</button>
            </div>
            <p class="upload-modal__description">Click a field below to jump to it.</p>
            <ul id="missingFieldsList" class="missing-fields-list"></ul>
            <div class="upload-modal__footer">
                <button type="button" class="upload-modal__secondary js-close-upload-modal">OK</button>
            </div>
        </div>
    </div>

    <div class="upload-modal {{ $alreadySubmitted ? '' : 'is-open' }}" id="privacyModal" aria-hidden="{{ $alreadySubmitted ? 'true' : 'false' }}">
        <div class="upload-modal__backdrop"></div>
        <div class="upload-modal__panel" role="dialog" aria-modal="true" aria-labelledby="privacyTitle">
            <div class="upload-modal__header">
                <h3 id="privacyTitle">Data Privacy Notice & Consent</h3>
            </div>

            <div class="privacy-content">
                <p>Pursuant to Republic Act No. 10173, also known as the Data Privacy Act of 2012, the Batangas State University recognizes its commitment to protect and respect the privacy of its customers and/or stakeholders and ensure that all information collected from them is processed in accordance with the principles of transparency, legitimate purpose and proportionality mandated under the Data Privacy Act of 2012.</p>

                <p>The information collected on this registration form will be used for the purposes of validating vehicle registration and will be accessible to Security Services Office in the performance of their duties.</p>

                <p>By clicking <strong>"I Accept"</strong>, you consent to the collection and processing of your personal information and documents as described herein.</p>
            </div>

            <div class="upload-modal__footer" style="justify-content:space-between;">
                <button type="button" class="privacy-btn-decline" onclick="window.location='{{ route('login') }}'">Decline</button>
                <button type="button" class="upload-modal__secondary" onclick="acceptPrivacy()">I Accept</button>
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
            // Mark privacy as accepted so it won't reappear on form submission errors
            window.lagdaPrivacyAccepted = true;
        }

        // Toggle guardian section based on the "registered under my name" checkbox
        const ownVehicleCheck = document.getElementById('ownVehicleCheck');
        const guardianSection = document.getElementById('guardianSection');
        const uploadModals = document.querySelectorAll('.upload-modal');

        function getMissingFields() {
            const eb = isEBike();
            const required = [
                { name: 'first_name', label: 'First Name' },
                { name: 'last_name', label: 'Last Name' },
                { name: 'sr_code', label: 'SR Code' },
                { name: 'gsuite_account', label: 'Gsuite Account' },
                { name: 'contact_number', label: 'Contact Number' },
                { name: 'full_address_street', label: 'Street / House No., Barangay' },
                { name: 'full_address_province', label: 'Province' },
                { name: 'full_address_city', label: 'City' },
                { name: 'postal_code', label: 'Postal Code' },
            ];
            if (!eb) required.push({ name: 'plate_number', label: 'Plate Number' });
            required.push(
                { name: 'vehicle_color', label: 'Vehicle Color' },
                { name: 'vehicle_model', label: 'Vehicle Model' },
                { name: 'vehicle_type', label: 'Vehicle Type' },
            );
            if (guardianSection.style.display !== 'none') {
                required.push(
                    { name: 'guardian_name', label: 'Guardian Full Name' },
                    { name: 'guardian_contact', label: 'Guardian Contact Number' },
                    { name: 'guardian_address_street', label: 'Guardian Street' },
                    { name: 'guardian_address_city', label: 'Guardian City' },
                    { name: 'guardian_address_province', label: 'Guardian Province' },
                    { name: 'guardian_postal_code', label: 'Guardian Postal Code' },
                );
            }
            const missing = [];
            for (const f of required) {
                const el = form.querySelector('[name="' + f.name + '"]');
                if (!el) continue;
                const val = (el.value || '').toString().trim();
                if (val === '') {
                    missing.push(f);
                } else if (f.name === 'plate_number' && val.length < 6) {
                    // A plate runs at least 6 characters — anything shorter
                    // is an incomplete copy of the plate.
                    missing.push({ name: f.name, label: 'Plate Number (at least 6 characters)' });
                }
            }
            const requiredFileLabels = [];
            if (!isEBike()) {
                requiredFileLabels.push(
                    { name: 'vehicle_official_receipt', label: 'Official Receipt (OR)' },
                    { name: 'vehicle_certificate_registration', label: 'Certificate of Registration (CR)' },
                    { name: 'vehicle_drivers_license', label: "Driver's License" },
                );
            }
            if (guardianSection.style.display !== 'none') {
                requiredFileLabels.push(
                    { name: 'guardian_authorization_letter', label: 'Authorization Letter' },
                    { name: 'guardian_valid_id', label: 'Guardian Valid ID' },
                );
            }
            for (const f of requiredFileLabels) {
                const input = document.querySelector('[name="' + f.name + '"]');
                if (!input || !input.files || input.files.length === 0) {
                    missing.push(f);
                }
            }
            const certifyEl = form.querySelector('[name="certify"]');
            if (certifyEl && !certifyEl.checked) {
                missing.push({ name: 'certify', label: 'Certification checkbox' });
            }
            return missing;
        }

        function openMissingFieldsModal() {
            const missing = getMissingFields();
            if (missing.length === 0) return;
            const list = document.getElementById('missingFieldsList');
            list.innerHTML = '';
            missing.forEach((f) => {
                const li = document.createElement('li');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'missing-field-btn';
                btn.textContent = f.label;
                btn.addEventListener('click', () => {
                    closeUploadModals();
                    const el = form.querySelector('[name="' + f.name + '"]');
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        setTimeout(() => el.focus(), 300);
                    }
                });
                li.appendChild(btn);
                list.appendChild(li);
            });
            openUploadModal('missingFieldsModal');
        }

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

        // Every file slot knows what it takes — the same list the server
        // holds — so a wrong file is caught HERE, while the other uploads
        // are still chosen, instead of at the server, where the form comes
        // back empty and the student has to do the whole thing again.
        function allowedFor(input) {
            return (input.dataset.extensions || 'pdf,jpg,jpeg')
                .split(',')
                .map(function (e) { return e.trim().toLowerCase(); });
        }

        function fileTypeMessage(input) {
            return 'That file has to be a ' + allowedFor(input).map(function (e) { return e.toUpperCase(); }).join(' or ') + ' file.';
        }

        function showFileError(input, message) {
            const host = input.closest('.upload-field') || input.closest('.upload-item') || input.parentElement;
            let err = host.querySelector('.file-type-error');
            if (!err) {
                err = document.createElement('small');
                err.className = 'field-error file-type-error';
                host.appendChild(err);
            }
            err.textContent = message;
        }

        function clearFileError(input) {
            const host = input.closest('.upload-field') || input.closest('.upload-item') || input.parentElement;
            const err = host.querySelector('.file-type-error');
            if (err) err.remove();
        }
        const gsuiteDomain = '@g.batstate-u.edu.ph';

        function formatGsuiteAccount(el) {
            const rawValue = (el.value || '').trim().toLowerCase();

            let target;
            if (!rawValue) {
                target = '';
            } else if (rawValue.endsWith(gsuiteDomain)) {
                target = rawValue;
            } else {
                target = rawValue.replace(/@.*$/, '') + gsuiteDomain;
            }

            // Only write when the value actually changes. Rewriting the same
            // string on every keystroke dragged the caret to the end, so a
            // field that already held a full autofilled address could not be
            // edited in the middle — typing anywhere teleported the caret and
            // the edit landed at the tail (the frozen-GSuite report).
            if (target !== el.value) {
                el.value = target;
            }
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
            // Compose the dashed form and write it back only when it actually
            // differs — a same-string rewrite dragged the caret to the tail
            // and broke editing in the middle of an autofilled code.
            const target = v.length > 2 ? v.slice(0,2) + '-' + v.slice(2) : v;
            if (target !== el.value) {
                el.value = target;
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

                if (!allowedFor(input).includes(extension)) {
                    // The note lands right here, beside the file that was
                    // refused — the student sees WHAT to pick instead of
                    // losing everything they had already chosen.
                    input.value = '';
                    showFileError(input, fileTypeMessage(input));
                } else {
                    clearFileError(input);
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

            const modalId = modal.id;
            let btn = null;
            if (modalId === 'guardianRequirementsModal') btn = document.getElementById('guardianUploadBtn');
            if (modalId === 'vehicleRequirementsModal') btn = document.getElementById('vehicleUploadBtn');
            if (btn) {
                if (allUploaded) {
                    btn.classList.add('upload-btn--done');
                    btn.innerHTML = '<span class="upload-icon"><i class="fa-solid fa-circle-check"></i></span> Documents Uploaded — Edit';
                } else {
                    btn.classList.remove('upload-btn--done');
                    btn.innerHTML = '<span class="upload-icon"><i class="fa-solid fa-file-arrow-up"></i></span> ' + (modalId === 'guardianRequirementsModal' ? 'Upload Guardian Documents' : 'Upload Vehicle Documents');
                }
            }
        }

        // An E-Bike has no plate number to type and no OR/CR to show, so the
        // form does not REQUIRE them for it — but every field stays where it
        // is, visible and editable, for every vehicle type.
        function isEBike() {
            const vt = document.querySelector('[name="vehicle_type"]');
            return !!(vt && vt.value === 'E-Bike');
        }

        function syncGuardianVisibility() {
            guardianSection.style.display = ownVehicleCheck.checked ? 'none' : 'block';
        }

        // What E-Bike changes on this form: the plate number fills itself in
        // as N/A and locks, and the vehicle-requirements button goes grey —
        // an e-bike has no OR, CR or driver's license to upload. Guardian
        // information is entered exactly as it is for any other type.
        function syncEBikeHints() {
            const eb = isEBike();
            document.body.classList.toggle('is-ebike', eb);

            const plateInput = document.querySelector('[name="plate_number"]');
            if (plateInput) {
                if (eb) {
                    // Whatever was typed is kept aside, then the field is
                    // filled with N/A and locked — there is no plate on an
                    // e-bike to copy off a document.
                    if (!plateInput.readOnly) plateInput.dataset.originalPlate = plateInput.value;
                    plateInput.value = 'N/A';
                    plateInput.readOnly = true;
                } else if (plateInput.readOnly) {
                    plateInput.value = plateInput.dataset.originalPlate || '';
                    plateInput.readOnly = false;
                }
            }

            const vBtn = document.getElementById('vehicleUploadBtn');
            if (vBtn) {
                vBtn.disabled = eb;
                vBtn.classList.toggle('upload-btn--na', eb);
            }
        }

        ownVehicleCheck.addEventListener('change', syncGuardianVisibility);
        // Changing the vehicle type changes what the form still needs.
        const vehicleTypeSelect = document.querySelector('[name="vehicle_type"]');
        if (vehicleTypeSelect) vehicleTypeSelect.addEventListener('change', () => { syncEBikeHints(); validateForm(); });
        syncGuardianVisibility(); // set initial state on page load
        syncEBikeHints(); // ...and say so on first paint too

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
        const submitBtn = document.getElementById('submitBtn');

        // ONE CLICK, ONE APPLICATION — AND NOTHING LOST ON THE WAY.
        form.addEventListener('submit', function (e) {
            // A file of the wrong type is caught before anything is sent:
            // the server's refusal would come back with an empty form, and
            // every file would have to be chosen all over again.
            const wrong = [];
            document.querySelectorAll('input[type="file"][name]').forEach(function (input) {
                const file = input.files && input.files[0];
                if (!file) return;
                const extension = file.name.split('.').pop().toLowerCase();
                if (!allowedFor(input).includes(extension)) wrong.push(input);
            });

            if (wrong.length) {
                e.preventDefault();
                wrong.forEach(function (input) { showFileError(input, fileTypeMessage(input)); });
                // Open the modal the file lives in, so the student SEES it.
                const modal = wrong[0].closest('.upload-modal');
                if (modal && modal.id) {
                    const opener = document.querySelector('[data-modal-target="' + modal.id + '"]');
                    if (opener) opener.click();
                }
                return;
            }

            // The button stands down after the first click: a student who
            // clicked Submit seven times used to file seven applications,
            // and the admin found seven identical rows for one person.
            submitBtn.disabled = true;
            submitBtn.classList.add('is-submitting');
            submitBtn.textContent = 'Submitting Registration…';
        });
        form.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });

        // Nothing here is called "required" just because the student clicked
        // past it: a field only turns red when Submit is pressed and the form
        // is still short of something — until then the progress line carries
        // the message. Format mistakes still speak up on their own.
        let showErrors = false;

        function requiredFieldNames() {
            const list = [
                'first_name','last_name','sr_code','gsuite_account','contact_number',
                'full_address_street','full_address_city','full_address_province','postal_code',
            ];
            if (!isEBike()) list.push('plate_number');
            list.push('vehicle_color','vehicle_model','vehicle_type');
            if (guardianSection.style.display !== 'none') {
                list.push('guardian_name','guardian_contact','guardian_address_street',
                    'guardian_address_city','guardian_address_province','guardian_postal_code');
            }
            return list;
        }

        function validateForm() {
            ensureGsuiteDomain(gsuiteAccountInput);

            const required = requiredFieldNames();

            let filled = 0;
            let total = required.length;

            for (const name of required) {
                const el = form.querySelector('[name="' + name + '"]');
                if (!el) continue;
                const val = (el.value || '').toString().trim();
                // A plate number only counts when it is at least 6 characters —
                // a shorter one is an incomplete plate, not a filled field.
                if (name === 'plate_number' && val !== '' && val.length < 6) continue;
                if (val !== '') filled++;
            }

            const requiredFiles = [];
            if (!isEBike()) {
                requiredFiles.push('vehicle_official_receipt','vehicle_certificate_registration','vehicle_drivers_license');
            }
            if (guardianSection.style.display !== 'none'){
                requiredFiles.push('guardian_authorization_letter','guardian_valid_id');
            }
            total += requiredFiles.length;
            for (const name of requiredFiles) {
                const input = document.querySelector('[name="' + name + '"]');
                if (input && input.files && input.files.length > 0) {
                    filled++;
                }
            }

            total += 1;
            const certifyCheck = form.querySelector('[name="certify"]');
            if (certifyCheck && certifyCheck.checked) filled++;

            const progressEl = document.getElementById('formProgress');
            if (filled < total) {
                submitBtn.classList.add('is-locked');
                submitBtn.setAttribute('aria-disabled', 'true');
                submitBtn.title = 'Please complete all required fields';
                progressEl.textContent = filled + '/' + total + ' fields completed';
                progressEl.classList.add('form-progress--incomplete');
            } else {
                submitBtn.classList.remove('is-locked');
                submitBtn.removeAttribute('aria-disabled');
                submitBtn.title = '';
                progressEl.textContent = '';
                progressEl.classList.remove('form-progress--incomplete');
            }
            updateSteps();
        }

        function fieldFilled(name) {
            const el = form.querySelector('[name="' + name + '"]');
            if (!el) return false;
            return (el.value || '').toString().trim() !== '';
        }

        function fileFilled(name) {
            const input = document.querySelector('[name="' + name + '"]');
            return !!(input && input.files && input.files.length > 0);
        }

        function updateSteps() {
            const personal = ['first_name','last_name','sr_code','gsuite_account','contact_number',
                'full_address_street','full_address_city','full_address_province','postal_code'];
            const guardianNames = ['guardian_name','guardian_contact','guardian_address_street',
                'guardian_address_city','guardian_address_province','guardian_postal_code'];
            const eb = isEBike();
            const vehicle = eb ? ['vehicle_color','vehicle_model','vehicle_type'] : ['plate_number','vehicle_color','vehicle_model','vehicle_type'];
            const docs = eb ? [] : ['vehicle_official_receipt','vehicle_certificate_registration','vehicle_drivers_license'];
            const guardianVisible = guardianSection.style.display !== 'none';
            const states = {
                personal: personal.every(fieldFilled),
                guardian: !guardianVisible || guardianNames.every(fieldFilled),
                vehicle: vehicle.every(fieldFilled),
                documents: docs.length === 0 ? true : docs.every(fileFilled),
            };
            if (guardianVisible) {
                states.documents = states.documents
                    && fileFilled('guardian_authorization_letter')
                    && fileFilled('guardian_valid_id');
            }
            const certifyEl = form.querySelector('[name="certify"]');
            states.documents = states.documents && (!certifyEl || certifyEl.checked);
            paintSteps(states);
        }

        function paintSteps(states) {
            const order = ['personal', 'guardian', 'vehicle', 'documents'];
            const firstOpen = order.find((k) => !states[k]);
            order.forEach((k) => {
                const li = document.querySelector('#formSteps [data-step="' + k + '"]');
                if (!li) return;
                li.classList.toggle('done', !!states[k]);
                li.classList.toggle('active', k === firstOpen);
            });
        }

        function validatePlateLength(el) {
            const val = (el.value || '').toString().trim();
            const wrap = el.closest('.float-field');
            if (!wrap) return;
            let msg = '';
            if (val !== '') {
                // Plate number must be at least 6 characters (excluding spaces already stripped)
                if (val.length < 6) {
                    msg = 'Plate number must be at least 6 characters';
                }
            }
            let err = wrap.querySelector('.field-error.plate-error');
            if (!err) {
                err = document.createElement('small');
                err.className = 'field-error plate-error';
                wrap.appendChild(err);
            }
            err.textContent = msg;
            wrap.classList.toggle('invalid', msg !== '');
        }

        function validateField(el) {
            const wrap = el.closest('.float-field');
            if (!wrap || el.disabled) return;
            if (guardianSection.contains(el) && guardianSection.style.display === 'none') {
                wrap.classList.remove('invalid');
                return;
            }
            const val = (el.value || '').toString().trim();
            let msg = '';
            if (el.name === 'middle_name') {
                if (val !== '' && !el.checkValidity()) msg = 'Invalid format';
            } else if (el.name === 'contact_number' || el.name === 'guardian_contact') {
                // Phone: must have 10 digits after +63 (11 total with leading 0).
                if (val === '') {
                    msg = showErrors ? 'This field is required' : '';
                } else if (val.length !== 11) {
                    msg = 'Enter a complete 10-digit number after +63';
                }
            } else if (val === '') {
                // Not a mistake yet — only a Submit press says so.
                msg = showErrors ? 'This field is required' : '';
            } else if (!el.checkValidity()) {
                msg = 'Invalid format';
            }
            let err = wrap.querySelector('.field-error');
            if (!err) {
                err = document.createElement('small');
                err.className = 'field-error';
                wrap.appendChild(err);
            }
            err.textContent = msg;
            wrap.classList.toggle('invalid', msg !== '');
        }

        // Pressing Submit on a form still short of something sends nothing
        // anywhere: it marks every field still missing and takes the student
        // to the first of them.
        submitBtn.addEventListener('click', function (e) {
            if (!submitBtn.classList.contains('is-locked')) return;
            e.preventDefault();
            showErrors = true;
            // Skip validation if privacy already accepted (modal won't reappear)
            if (!window.lagdaPrivacyAccepted) {
                // Privacy modal will be handled separately if needed
            }
            let firstEmpty = null;
            for (const name of requiredFieldNames()) {
                const el = form.querySelector('[name="' + name + '"]');
                if (!el) continue;
                validateField(el);
                // A locked field (the postal code, waiting on a city) cannot be
                // typed into, so the jump lands on something the student can
                // actually act on.
                if (!firstEmpty && !el.readOnly && (el.value || '').toString().trim() === '') firstEmpty = el;
            }
            if (firstEmpty) {
                firstEmpty.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstEmpty.focus({ preventScroll: true });
            }
        });

        form.querySelectorAll('.float-field input, .float-field select').forEach((el) => {
            el.addEventListener('blur', () => validateField(el));
            el.addEventListener('input', () => {
                const wrap = el.closest('.float-field');
                if (showErrors || wrap.classList.contains('invalid')) validateField(el);
            });
            el.addEventListener('change', () => {
                const wrap = el.closest('.float-field');
                if (showErrors || wrap.classList.contains('invalid')) validateField(el);
            });
        });

        form.addEventListener('input', validateForm);
        form.addEventListener('change', validateForm);
        ownVehicleCheck.addEventListener('change', validateForm);

        document.querySelectorAll('.upload-modal input[type="file"]').forEach((input) => {
            input.addEventListener('change', validateForm);
        });

        validateForm();
    </script>

</body>
</html>