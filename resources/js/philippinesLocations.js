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

        provinceSelect.addEventListener('change', () => {
            const provinceKey = provinceSelect.value;
            provinceSelect.dataset.selectedValue = provinceKey;

            if (citySelect) {
                citySelect.dataset.selectedValue = '';
                populateCities(provinceKey, '');
            }
            // Clear postal code when province changes
            const group = provinceSelect.closest('.address-group');
            if (group) {
                const postalField = group.querySelector('input[name="postal_code"], input[name="guardian_postal_code"]');
                if (postalField) {
                    postalField.value = '';
                    postalField.readOnly = false;
                    postalField.classList.remove('is-auto');
                }
            }
        });

        if (citySelect) {
            citySelect.addEventListener('change', () => {
                citySelect.dataset.selectedValue = citySelect.value;
                // Auto-fill postal code — find the matching postal field for this address group
                const group = citySelect.closest('.address-group');
                if (group) {
                    const postalField = group.querySelector('input[name="postal_code"], input[name="guardian_postal_code"]');
                    if (postalField && !postalField.dataset.manualEdit) {
                        const code = fillPostalCode(citySelect.value, provinceSelect.value);
                        // The code belongs to the city, so it is written in and
                        // locked: there is nothing here for the applicant to
                        // type. A city the list has no code for stays open.
                        postalField.value = code || '';
                        postalField.readOnly = !!code;
                        postalField.classList.toggle('is-auto', !!code);
                    }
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
