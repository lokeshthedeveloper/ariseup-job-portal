@props([
    'id' => null,
    'name' => null,
    'options' => [],
    'value' => null,
    'placeholder' => 'Select option',
    'searchPlaceholder' => 'Type to search...',
    'emptyLabel' => 'Select option',
    'required' => false,
    'disabled' => false,
    'allowClear' => true,
    'selectClass' => '',
    'autoSelect' => true,
])

@php
    $resolvedId = $id ?: ($name ? str_replace(['[', ']'], ['_', ''], $name) : 'ss_' . uniqid());
    $resolvedValue = $value !== null ? (string) $value : '';
@endphp

<div class="ss-container position-relative"
     data-ss-root
     data-ss-placeholder="{{ $placeholder }}"
     data-ss-search-placeholder="{{ $searchPlaceholder }}"
     data-ss-allow-clear="{{ $allowClear ? 'true' : 'false' }}"
     data-ss-auto-select="{{ $autoSelect ? 'true' : 'false' }}">

    <select
        id="{{ $resolvedId }}"
        @if($name) name="{{ $name }}" @endif
        class="ss-native-select form-select {{ $selectClass }}"
        tabindex="-1"
        aria-hidden="true"
        @if($required) required @endif
        @if($disabled) disabled @endif
    >
        @if(trim((string) $slot) !== '')
            {{ $slot }}
        @else
            <option value="">{{ $emptyLabel }}</option>
            @foreach($options as $opt)
                @php
                    $optValue = is_array($opt)
                        ? ($opt['value'] ?? $opt['id'] ?? '')
                        : ($opt->id ?? $opt->value ?? '');
                    $optLabel = is_array($opt)
                        ? ($opt['label'] ?? $opt['name'] ?? '')
                        : ($opt->name ?? $opt->label ?? '');
                @endphp
                <option value="{{ $optValue }}" @selected($resolvedValue !== '' && (string) $optValue === $resolvedValue)>
                    {{ $optLabel }}
                </option>
            @endforeach
        @endif
    </select>

    <button
        type="button"
        class="ss-trigger form-control form-select d-flex align-items-center justify-content-between text-start {{ str_contains($selectClass, 'is-invalid') ? 'is-invalid' : '' }}"
        aria-haspopup="listbox"
        aria-expanded="false"
        @if($disabled) disabled @endif
    >
        <span class="ss-trigger-label text-truncate">{{ $placeholder }}</span>
    </button>

    <div class="ss-dropdown d-none" role="listbox">
        <div class="ss-search-box p-2 border-bottom bg-light">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input
                    type="text"
                    class="form-control border-start-0 ss-search-input"
                    placeholder="{{ $searchPlaceholder }}"
                    autocomplete="off"
                >
                <button type="button" class="btn btn-outline-secondary ss-clear-btn d-none" title="Clear selection" aria-label="Clear selection">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>
        <div class="ss-options-list"></div>
    </div>
</div>

@once
    @push('styles')
        <style>
            .ss-container {
                width: 100%;
            }
            .ss-native-select {
                position: absolute !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                opacity: 0 !important;
                pointer-events: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .ss-trigger {
                width: 100%;
                background-color: #fff;
                cursor: pointer;
                padding-right: 2.25rem;
                min-height: 38px;
                color: #0f172a;
            }
            .ss-trigger.is-placeholder .ss-trigger-label {
                color: #64748b;
            }
            .ss-trigger:disabled {
                background-color: #e9ecef;
                cursor: not-allowed;
                opacity: 0.75;
            }
            .ss-trigger.is-invalid {
                border-color: #dc3545 !important;
            }
            .ss-dropdown {
                position: absolute;
                top: calc(100% + 4px);
                left: 0;
                right: 0;
                z-index: 1060;
                background: #fff;
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                box-shadow: 0 14px 32px rgba(15, 23, 42, 0.14);
                overflow: hidden;
            }
            .ss-options-list {
                max-height: 240px;
                overflow-y: auto;
                padding: 0.25rem;
            }
            .ss-option-item {
                width: 100%;
                border: 0;
                background: transparent;
                display: flex;
                align-items: center;
                justify-content: space-between;
                text-align: left;
                padding: 0.45rem 0.65rem;
                border-radius: 0.375rem;
                font-size: 0.875rem;
                color: #1e293b;
                cursor: pointer;
                transition: background-color 0.12s ease;
            }
            .ss-option-item:hover,
            .ss-option-item.is-highlighted {
                background-color: #eff6ff;
                color: #1d4ed8;
            }
            .ss-option-item.is-selected {
                background-color: #dbeafe;
                color: #1e40af;
                font-weight: 600;
            }
            .ss-empty-msg {
                padding: 0.75rem;
                text-align: center;
                font-size: 0.8125rem;
                color: #64748b;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            (function () {
                if (window.__ssInitialized) return;
                window.__ssInitialized = true;

                function syncErrorState(root, select, trigger) {
                    const hasBorderError = select.style.borderColor && select.style.borderColor !== '';
                    const isInvalid = select.classList.contains('is-invalid') || Boolean(hasBorderError);
                    trigger.classList.toggle('is-invalid', isInvalid);
                }

                function initSearchableSelect(root) {
                    if (root.dataset.ssBound === '1') return;
                    root.dataset.ssBound = '1';

                    const select = root.querySelector('.ss-native-select');
                    const trigger = root.querySelector('.ss-trigger');
                    const triggerLabel = root.querySelector('.ss-trigger-label');
                    const dropdown = root.querySelector('.ss-dropdown');
                    const searchInput = root.querySelector('.ss-search-input');
                    const optionsList = root.querySelector('.ss-options-list');
                    const clearBtn = root.querySelector('.ss-clear-btn');
                    const defaultPlaceholder = root.dataset.ssPlaceholder || 'Select option';
                    const allowClear = root.dataset.ssAllowClear !== 'false';
                    const autoSelect = root.dataset.ssAutoSelect !== 'false';

                    if (!select || !trigger || !dropdown || !searchInput || !optionsList) return;

                    let filteredOptions = [];
                    let highlightIndex = -1;

                    function getNativeOptions() {
                        return Array.from(select.options).map((opt) => ({
                            value: opt.value,
                            label: opt.textContent.trim(),
                            disabled: opt.disabled,
                        }));
                    }

                    function updateTriggerDisplay() {
                        const selectedOption = select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
                        const hasValue = Boolean(select.value);
                        if (hasValue && selectedOption) {
                            triggerLabel.textContent = selectedOption.textContent.trim();
                            trigger.classList.remove('is-placeholder');
                            if (allowClear && clearBtn) clearBtn.classList.remove('d-none');
                        } else {
                            const emptyOpt = Array.from(select.options).find((o) => o.value === '');
                            triggerLabel.textContent = emptyOpt ? emptyOpt.textContent.trim() : defaultPlaceholder;
                            trigger.classList.add('is-placeholder');
                            if (clearBtn) clearBtn.classList.add('d-none');
                        }
                        trigger.disabled = select.disabled;
                        syncErrorState(root, select, trigger);
                    }

                    function renderOptions() {
                        const q = searchInput.value.trim().toLowerCase();
                        const allOptions = getNativeOptions().filter((o) => o.value !== '' && !o.disabled);

                        if (!q) {
                            filteredOptions = allOptions;
                        } else {
                            const starts = [];
                            const contains = [];
                            allOptions.forEach((opt) => {
                                const lower = opt.label.toLowerCase();
                                if (lower.startsWith(q)) {
                                    starts.push(opt);
                                } else if (lower.includes(q)) {
                                    contains.push(opt);
                                }
                            });
                            filteredOptions = starts.concat(contains);
                        }

                        optionsList.innerHTML = '';
                        highlightIndex = filteredOptions.length > 0 ? 0 : -1;

                        if (allowClear && select.value && !q) {
                            const clearOpt = document.createElement('button');
                            clearOpt.type = 'button';
                            clearOpt.className = 'ss-option-item text-muted';
                            clearOpt.dataset.value = '';
                            clearOpt.textContent = defaultPlaceholder;
                            clearOpt.addEventListener('click', () => chooseValue(''));
                            optionsList.appendChild(clearOpt);
                        }

                        if (filteredOptions.length === 0) {
                            const emptyEl = document.createElement('div');
                            emptyEl.className = 'ss-empty-msg';
                            emptyEl.textContent = 'No matching results found';
                            optionsList.appendChild(emptyEl);
                            return;
                        }

                        filteredOptions.forEach((opt, idx) => {
                            const item = document.createElement('button');
                            item.type = 'button';
                            item.className = 'ss-option-item';
                            if (String(opt.value) === String(select.value)) {
                                item.classList.add('is-selected');
                            }
                            if (idx === highlightIndex) {
                                item.classList.add('is-highlighted');
                            }
                            item.dataset.value = opt.value;

                            const labelSpan = document.createElement('span');
                            labelSpan.textContent = opt.label;
                            item.appendChild(labelSpan);

                            if (String(opt.value) === String(select.value)) {
                                const icon = document.createElement('i');
                                icon.className = 'bi bi-check2';
                                item.appendChild(icon);
                            }

                            item.addEventListener('click', () => chooseValue(opt.value));
                            optionsList.appendChild(item);
                        });
                    }

                    function updateHighlight() {
                        const buttons = optionsList.querySelectorAll('.ss-option-item[data-value]:not([data-value=""])');
                        buttons.forEach((btn, idx) => {
                            const active = idx === highlightIndex;
                            btn.classList.toggle('is-highlighted', active);
                            if (active) {
                                btn.scrollIntoView({ block: 'nearest' });
                            }
                        });
                    }

                    function openDropdown() {
                        if (select.disabled) return;
                        document.querySelectorAll('[data-ss-root] .ss-dropdown:not(.d-none)').forEach((other) => {
                            if (other !== dropdown) {
                                other.classList.add('d-none');
                                other.closest('[data-ss-root]')?.querySelector('.ss-trigger')?.setAttribute('aria-expanded', 'false');
                            }
                        });
                        dropdown.classList.remove('d-none');
                        trigger.setAttribute('aria-expanded', 'true');
                        searchInput.value = '';
                        renderOptions();
                        setTimeout(() => searchInput.focus(), 10);
                    }

                    function closeDropdown() {
                        dropdown.classList.add('d-none');
                        trigger.setAttribute('aria-expanded', 'false');
                    }

                    function chooseValue(value) {
                        const changed = String(select.value) !== String(value);
                        select.value = value;
                        updateTriggerDisplay();
                        closeDropdown();
                        if (changed || value !== '') {
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                            select.dispatchEvent(new Event('input', { bubbles: true }));
                            if (window.jQuery) {
                                window.jQuery(select).trigger('change');
                            }
                        }
                    }

                    trigger.addEventListener('click', () => {
                        if (dropdown.classList.contains('d-none')) {
                            openDropdown();
                        } else {
                            closeDropdown();
                        }
                    });

                    trigger.addEventListener('keydown', (e) => {
                        if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            openDropdown();
                        } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                            e.preventDefault();
                            openDropdown();
                            searchInput.value = e.key;
                            renderOptions();
                        }
                    });

                    searchInput.addEventListener('input', () => {
                        renderOptions();
                    });

                    searchInput.addEventListener('keydown', (e) => {
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            if (filteredOptions.length > 0) {
                                highlightIndex = (highlightIndex + 1) % filteredOptions.length;
                                updateHighlight();
                            }
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            if (filteredOptions.length > 0) {
                                highlightIndex = (highlightIndex - 1 + filteredOptions.length) % filteredOptions.length;
                                updateHighlight();
                            }
                        } else if (e.key === 'Enter') {
                            e.preventDefault();
                            if (autoSelect && highlightIndex >= 0 && filteredOptions[highlightIndex]) {
                                chooseValue(filteredOptions[highlightIndex].value);
                            }
                        } else if (e.key === 'Tab') {
                            if (autoSelect && searchInput.value.trim() !== '' && highlightIndex >= 0 && filteredOptions[highlightIndex]) {
                                chooseValue(filteredOptions[highlightIndex].value);
                            } else {
                                closeDropdown();
                            }
                        } else if (e.key === 'Escape') {
                            closeDropdown();
                            trigger.focus();
                        }
                    });

                    if (clearBtn) {
                        clearBtn.addEventListener('click', (e) => {
                            e.stopPropagation();
                            chooseValue('');
                        });
                    }

                    document.addEventListener('click', (e) => {
                        if (!root.contains(e.target)) {
                            closeDropdown();
                        }
                    });

                    select.addEventListener('change', updateTriggerDisplay);

                    const observer = new MutationObserver(() => {
                        updateTriggerDisplay();
                        if (!dropdown.classList.contains('d-none')) {
                            renderOptions();
                        }
                    });
                    observer.observe(select, {
                        childList: true,
                        attributes: true,
                        attributeFilter: ['disabled', 'class', 'style'],
                    });

                    updateTriggerDisplay();
                }

                function initAllSearchableSelects() {
                    document.querySelectorAll('[data-ss-root]').forEach(initSearchableSelect);
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initAllSearchableSelects);
                } else {
                    initAllSearchableSelects();
                }
                window.initSearchableSelects = initAllSearchableSelects;
            })();
        </script>
    @endpush
@endonce
