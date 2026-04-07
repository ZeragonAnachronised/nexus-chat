function closeAllCustomSelects() {
    document.querySelectorAll('.custom-select.open').forEach(function (root) {
        root.classList.remove('open');
    });
}

function renderCustomSelect(select) {
    const root = select.parentElement && select.parentElement.classList.contains('custom-select') ? select.parentElement : null;
    if (!root) {
        return;
    }

    const trigger = root.querySelector('.custom-select-trigger');
    const menu = root.querySelector('.custom-select-menu');
    const placeholder = select.getAttribute('data-placeholder') || 'Выберите вариант';
    const isMultiple = select.multiple;
    const selectedOptions = Array.from(select.options).filter(function (option) {
        return option.selected && option.value !== '';
    });

    if (isMultiple) {
        trigger.textContent = selectedOptions.length > 0
            ? selectedOptions.map(function (option) { return option.textContent; }).join(', ')
            : placeholder;
    } else {
        const currentOption = selectedOptions[0] || Array.from(select.options).find(function (option) {
            return option.value !== '';
        }) || null;
        trigger.textContent = currentOption && select.value !== '' ? currentOption.textContent : placeholder;
    }

    menu.innerHTML = '';
    Array.from(select.options).forEach(function (option) {
        if (!isMultiple && option.value === '') {
            return;
        }

        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'custom-select-option';
        item.textContent = option.textContent;
        item.classList.toggle('selected', option.selected);
        item.classList.toggle('placeholder-option', option.value === '');
        item.addEventListener('click', function () {
            if (select.disabled) {
                return;
            }

            if (isMultiple) {
                option.selected = !option.selected;
            } else {
                select.value = option.value;
                root.classList.remove('open');
            }

            select.dispatchEvent(new Event('change', { bubbles: true }));
            renderCustomSelect(select);
        });
        menu.appendChild(item);
    });

    root.classList.toggle('disabled', !!select.disabled);
    trigger.disabled = !!select.disabled;
}

function enhanceCustomSelect(select) {
    if (select.dataset.customized === '1') {
        renderCustomSelect(select);
        return;
    }

    select.dataset.customized = '1';
    select.classList.add('custom-native-select');

    const wrapper = document.createElement('div');
    wrapper.className = 'custom-select';
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'custom-select-trigger';
    wrapper.appendChild(trigger);

    const menu = document.createElement('div');
    menu.className = 'custom-select-menu';
    wrapper.appendChild(menu);

    trigger.addEventListener('click', function () {
        if (select.disabled) {
            return;
        }
        const isOpen = wrapper.classList.contains('open');
        closeAllCustomSelects();
        wrapper.classList.toggle('open', !isOpen);
    });

    select.addEventListener('change', function () {
        renderCustomSelect(select);
    });

    renderCustomSelect(select);
}

window.initCustomSelects = function (root) {
    (root || document).querySelectorAll('select').forEach(function (select) {
        enhanceCustomSelect(select);
    });
};

window.refreshCustomSelect = function (select) {
    renderCustomSelect(select);
};

document.addEventListener('click', function (e) {
    if (!e.target.closest('.custom-select')) {
        closeAllCustomSelects();
    }
});
