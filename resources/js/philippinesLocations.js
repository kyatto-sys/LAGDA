import philippines from 'philippines';

function buildOption(label, value = '', disabled = false, selected = false, hidden = false) {
    const option = document.createElement('option');
    option.textContent = label;
    option.value = value;
    option.disabled = disabled;
    option.selected = selected;
    option.hidden = hidden;
    return option;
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
        });

        if (citySelect) {
            citySelect.addEventListener('change', () => {
                citySelect.dataset.selectedValue = citySelect.value;
            });
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', buildLocationSelects);
} else {
    buildLocationSelects();
}
