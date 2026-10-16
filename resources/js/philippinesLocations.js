// ============================================================
// JS: PHILIPPINES LOCATIONS — for the student forms.
// It fills the Province -> City/Municipality -> Barangay dropdowns
// (from the 'philippines' package) and automatically sets the
// postal code (from postal_codes.json) when a city is selected.
// Used in the registration and renewal forms.
// ============================================================
import philippines from 'philippines';
import postalCodes from '../../public/data/postal_codes.json';

function buildOption(label, value = '', disabled = false, selected = false, hidden = false) {
    const option = document.createElement('option');
    option.textContent = label;
    option.value = value;
    option.disabled = disabled;
    option.selected = selected;
    option.hidden = hidden;
    return option;
}

function fillPostalCode(cityName, provinceKey) {
    const key = (cityName || '').toLowerCase().trim();
    if (!key) return '';
    // Look up by province first, then by city name
    const provCodes = postalCodes[provinceKey] || {};
    return provCodes[key] || '';
}

function buildLocationSelects() {
    const provinces = [...(philippines.provinces || [])].sort((a, b) => a.name.localeCompare(b.name));
    const cities = philippines.cities || [];
    const citiesByProvince = new Map();

    cities.forEach((city) => {
        if (!citiesByProvince.has(city.province)) {
            citiesByProvince.set(city.province, []);
        }

        citiesByProvince.get(city.province).push(city);
    });

    document.querySelectorAll('[data-philippines-province-select]').forEach((provinceSelect) => {
        const citySelectId = provinceSelect.dataset.citySelectId;
        const citySelect = citySelectId ? document.getElementById(citySelectId) : null;
        const selectedProvince = provinceSelect.dataset.selectedValue || provinceSelect.value || '';
        const selectedCity = citySelect?.dataset.selectedValue || citySelect?.value || '';

        provinceSelect.innerHTML = '';
        provinceSelect.appendChild(buildOption('Select Province', '', true, !selectedProvince, true));

        provinces.forEach((province) => {
            provinceSelect.appendChild(buildOption(province.name, province.key, false, province.key === selectedProvince));
        });

        const populateCities = (provinceKey, cityValue = '') => {
            if (!citySelect) {
                return;
            }

            citySelect.innerHTML = '';
            citySelect.appendChild(buildOption('Select City', '', true, !cityValue, true));

            if (!provinceKey) {
                citySelect.disabled = true;
                return;
            }

            const cityOptions = [...(citiesByProvince.get(provinceKey) || [])].sort((a, b) => a.name.localeCompare(b.name));

            cityOptions.forEach((city) => {
                citySelect.appendChild(buildOption(city.name, city.name, false, city.name === cityValue));
            });

            citySelect.disabled = false;

            if (!cityValue) {
                citySelect.value = '';
            }
        };

        populateCities(selectedProvince, selectedCity);

        // The postal code belongs to the city, so the field is written into
        // and locked — there is nothing here for the applicant to type. The
        // one exception is a city the list has no code for: that field is
        // handed back to the applicant, and its placeholder says so.
        function paintPostal(postalField, hasCity, code) {
            if (code) {
                postalField.value = code;
                postalField.readOnly = true;
                postalField.classList.add('is-auto');
                postalField.placeholder = ' ';
                postalField.title = 'Filled in automatically from the city';
            } else if (hasCity) {
                postalField.value = '';
                postalField.readOnly = false;
                postalField.classList.remove('is-auto');
                postalField.placeholder = 'No code on file — you may type it';
                postalField.title = 'This city has no postal code in the list yet';
            } else {
                postalField.value = '';
                postalField.readOnly = true;
                postalField.classList.remove('is-auto');
                postalField.placeholder = 'Automatic — pick the city first';
                postalField.title = 'Filled in automatically once the city is chosen';
            }
        }

        function postalFieldFor(scopeEl) {
            const group = scopeEl.closest('.address-group');
            return group ? group.querySelector('input[name="postal_code"], input[name="guardian_postal_code"]') : null;
        }

        // A form that comes back with the student's own choices (a renewal,
        // or a re-render after a server error) gets its code back from the
        // city already chosen; with no city yet the field waits, locked.
        const postalAtStart = postalFieldFor(provinceSelect);
        if (postalAtStart) {
            if (selectedCity) {
                paintPostal(postalAtStart, true, fillPostalCode(selectedCity, selectedProvince));
            } else if (!postalAtStart.value.trim()) {
                paintPostal(postalAtStart, false, '');
            }
        }

        provinceSelect.addEventListener('change', () => {
            const provinceKey = provinceSelect.value;
            provinceSelect.dataset.selectedValue = provinceKey;

            if (citySelect) {
                citySelect.dataset.selectedValue = '';
                populateCities(provinceKey, '');
            }
            // The city is gone, so its code goes with it — and the field
            // closes again until a city is picked.
            const postalField = postalFieldFor(provinceSelect);
            if (postalField) paintPostal(postalField, false, '');
        });

        if (citySelect) {
            citySelect.addEventListener('change', () => {
                citySelect.dataset.selectedValue = citySelect.value;
                const postalField = postalFieldFor(citySelect);
                if (postalField) {
                    paintPostal(postalField, !!citySelect.value, fillPostalCode(citySelect.value, provinceSelect.value));
                }
            });
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', buildLocationSelects);
} else {
    buildLocationSelects();
}
