@extends('company.layouts.app')

@section('title', 'Theme Selection')
@section('page-title', 'Theme & Component Selection')

@section('content')
    <div class="container-fluid">
        <div class="theme-hero mb-4">
            <div class="theme-hero__content">
                <div>
                    <span class="theme-hero__eyebrow">Portal Customizer</span>
                    <h2 class="theme-hero__title">Shape the employee journey on your own domain</h2>
                    <p class="theme-hero__copy mb-0">
                        Select a base theme, then choose the components you want to enable for your portal.
                    </p>
                </div>
                <div class="theme-hero__stats">
                    <div class="theme-pill">
                        <span class="theme-pill__value">{{ $themes->count() }}</span>
                        <span class="theme-pill__label">Active themes</span>
                    </div>
                    <div class="theme-pill">
                        <span class="theme-pill__value" id="selected-components-count">{{ count($selectedComponents) }}</span>
                        <span class="theme-pill__label">Selected components</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm theme-card-shell border-0">
                    <div class="card-header theme-card-header border-0">
                        <h5 class="mb-0"><i class="fa-solid fa-palette me-2"></i>Customize Your Portal Experience</h5>
                        <p class="mb-0 small mt-1">Pick the visual system and the exact layouts your users should see.</p>
                    </div>
                    <div class="card-body p-0">
                        <!-- Success/Error Messages -->
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show m-3" role="alert">
                                <i class="fa-solid fa-check-circle me-2"></i>
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
                                <i class="fa-solid fa-exclamation-circle me-2"></i>
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
                                <i class="fa-solid fa-exclamation-triangle me-2"></i>
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        <form action="{{ route('company.theme.update') }}" method="POST" id="themeForm">
                            @csrf
                            @method('PUT')

                            <div class="row g-0">
                                <!-- LEFT SIDE - Themes -->
                                <div class="col-md-5 border-end">
                                    <div class="p-4">
                                        <h5 class="mb-3">
                                            <i class="fa-solid fa-brush me-2"></i>Available Themes
                                        </h5>
                                        <p class="text-muted small mb-4">
                                            Select a base theme for your portal
                                        </p>

                                        <div class="themes-list">
                                            @forelse($themes as $theme)
                                                <div class="theme-item mb-3 {{ $selectedTheme == $theme->id ? 'selected' : '' }}"
                                                    data-theme-id="{{ $theme->id }}">
                                                    <label class="theme-label">
                                                        <input type="radio" name="theme_id" value="{{ $theme->id }}"
                                                            class="theme-radio d-none"
                                                            {{ $selectedTheme == $theme->id ? 'checked' : '' }} required>
                                                        <div class="theme-card-horizontal p-3">
                                                            <div class="d-flex align-items-center">
                                                                <div class="theme-icon-box me-3">
                                                                    <i class="fa-solid fa-palette fa-2x"></i>
                                                                </div>
                                                                <div class="flex-grow-1">
                                                                    <h6 class="mb-1 fw-bold">{{ $theme->name }}</h6>
                                                                    <p class="mb-0 small text-muted">
                                                                        <code class="bg-light px-2 py-1 rounded">{{ $theme->slug }}</code>
                                                                    </p>
                                                                </div>
                                                                <div class="theme-select-indicator">
                                                                    <i class="fa-solid fa-circle-check fa-2x"></i>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </label>
                                                </div>
                                            @empty
                                                <div class="text-center py-5">
                                                    <i class="fa-solid fa-inbox fa-3x text-muted mb-3"></i>
                                                    <p class="text-muted">No themes available</p>
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>

                                <!-- RIGHT SIDE - Components -->
                                <div class="col-md-7">
                                    <div class="p-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="mb-0">
                                                <i class="fa-solid fa-puzzle-piece me-2"></i>Available Components
                                            </h5>
                                        </div>
                                        <p class="text-muted small mb-4 component-tip">
                                            <i class="fa-solid fa-sparkles me-1"></i>
                                            Select the components to enable across your portal.
                                        </p>

                                        <!-- Components Container -->
                                        <div id="components-container">
                                            @if ($components->count() > 0)
                                                <div class="row g-3">
                                                    @foreach ($components as $component)
                                                        <div class="col-md-6">
                                                            <div class="component-item">
                                                                <div class="form-check">
                                                                    <input
                                                                        class="form-check-input component-checkbox"
                                                                        type="checkbox" name="components[]"
                                                                        value="{{ $component->id }}"
                                                                        id="component_{{ $component->id }}"
                                                                        data-component-id="{{ $component->id }}"
                                                                        {{ in_array($component->id, $selectedComponents) ? 'checked' : '' }}>
                                                                    <label class="form-check-label w-100"
                                                                        for="component_{{ $component->id }}">
                                                                        <div class="component-content">
                                                                            <div class="d-flex align-items-start">
                                                                                <div class="component-icon me-2">
                                                                                    <i class="fa-solid fa-cube"></i>
                                                                                </div>
                                                                                <div class="flex-grow-1">
                                                                                    <strong class="d-block">{{ $component->name }}</strong>
                                                                                    <small class="text-muted">{{ $component->slug }}</small>
                                                                                </div>
                                                                                <div class="check-indicator">
                                                                                    <i class="fa-solid fa-check-circle"></i>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                
                                                <div class="mt-3 pt-3 border-top">
                                                    <div class="d-flex gap-2">
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-primary select-all-components">
                                                            <i class="fa-solid fa-check-double me-1"></i>Select All
                                                        </button>
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-secondary deselect-all-components">
                                                            <i class="fa-solid fa-times me-1"></i>Deselect All
                                                        </button>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="alert alert-info">
                                                    <i class="fa-solid fa-info-circle me-2"></i>
                                                    No components available yet.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Section -->
                            <div class="border-top p-4 bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <small class="text-muted">
                                            <i class="fa-solid fa-info-circle me-1"></i>
                                            Changes will be applied immediately after saving
                                        </small>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fa-solid fa-save me-2"></i>Save Preferences
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .theme-hero {
            border-radius: 28px;
            padding: 2px;
            background: linear-gradient(135deg, #1d4ed8, #0f172a 52%, #0ea5e9);
            box-shadow: 0 28px 60px rgba(15, 23, 42, 0.14);
        }

        .theme-hero__content {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            align-items: center;
            padding: 28px 32px;
            border-radius: 26px;
            background:
                radial-gradient(circle at top left, rgba(255, 255, 255, 0.18), transparent 28%),
                linear-gradient(135deg, #eff6ff, #ffffff 48%, #eefafc);
        }

        .theme-hero__eyebrow {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(29, 78, 216, 0.08);
            color: #1d4ed8;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .theme-hero__title {
            margin: 14px 0 10px;
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
        }

        .theme-hero__copy {
            max-width: 760px;
            color: #475569;
            line-height: 1.7;
        }

        .theme-hero__stats {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .theme-pill {
            min-width: 150px;
            padding: 16px 18px;
            border-radius: 20px;
            background: #0f172a;
            color: white;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.18);
        }

        .theme-pill__value {
            display: block;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .theme-pill__label {
            display: block;
            margin-top: 4px;
            color: rgba(255, 255, 255, 0.72);
            font-size: 0.82rem;
        }

        .theme-card-shell {
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08) !important;
        }

        .theme-card-header {
            padding: 24px 28px;
            color: white;
            background: linear-gradient(135deg, #0f172a, #1d4ed8 55%, #0ea5e9);
        }

        .component-tip {
            padding: 12px 14px;
            border-radius: 14px;
            background: #eff6ff;
            color: #1e3a8a !important;
        }

        /* Theme Items */
        .theme-item {
            transition: all 0.3s ease;
        }

        .theme-label {
            cursor: pointer;
            margin: 0;
            display: block;
        }

        .theme-card-horizontal {
            border: 1px solid #dbe4f0;
            border-radius: 18px;
            background: white;
            transition: all 0.3s ease;
            position: relative;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.04);
        }

        .theme-card-horizontal:hover {
            border-color: #60a5fa;
            box-shadow: 0 18px 34px rgba(37, 99, 235, 0.12);
            transform: translateY(-2px);
        }

        .theme-item.selected .theme-card-horizontal {
            border-color: #2563eb;
            background: linear-gradient(135deg, #f8fbff 0%, #eef6ff 100%);
            box-shadow: 0 20px 36px rgba(37, 99, 235, 0.18);
        }

        .theme-icon-box {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            border-radius: 10px;
            color: #6c757d;
            transition: all 0.3s ease;
        }

        .theme-item.selected .theme-icon-box {
            background: #0d6efd;
            color: white;
        }

        .theme-select-indicator {
            color: #e0e0e0;
            transition: all 0.3s ease;
        }

        .theme-item.selected .theme-select-indicator {
            color: #0d6efd;
        }

        /* Component Items */
        .component-item {
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 14px;
            background: white;
            transition: all 0.2s ease;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.04);
        }

        .component-item:hover {
            border-color: #60a5fa;
            box-shadow: 0 20px 30px rgba(37, 99, 235, 0.1);
            transform: translateY(-2px);
        }

        .component-item:has(.form-check-input:checked) {
            border-color: #2563eb;
            background: linear-gradient(135deg, #f8fbff 0%, #eff6ff 100%);
        }

        .component-icon {
            color: #6c757d;
            font-size: 1.2rem;
        }

        .component-item:has(.form-check-input:checked) .component-icon {
            color: #0d6efd;
        }

        .check-indicator {
            color: #e0e0e0;
            font-size: 1.2rem;
        }

        .component-item:has(.form-check-input:checked) .check-indicator {
            color: #28a745;
        }

        .form-check-label {
            cursor: pointer;
        }

        .form-check-input {
            cursor: pointer;
            display: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .theme-hero__content {
                padding: 22px;
                flex-direction: column;
                align-items: flex-start;
            }

            .col-md-5,
            .col-md-7 {
                border-right: none !important;
            }

            .border-end {
                border-bottom: 1px solid #dee2e6 !important;
                border-right: none !important;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const themeItems = document.querySelectorAll('.theme-item');
            const componentCheckboxes = document.querySelectorAll('.component-checkbox');
            const selectedComponentsCount = document.getElementById('selected-components-count');

            // Theme selection handler
            themeItems.forEach(item => {
                item.addEventListener('click', function() {
                    const radio = this.querySelector('.theme-radio');
                    radio.checked = true;

                    // Update visual selection
                    themeItems.forEach(t => t.classList.remove('selected'));
                    this.classList.add('selected');
                });
            });

            // Component selection handler
            componentCheckboxes.forEach(cb => {
                cb.addEventListener('change', updateCount);
            });

            document.querySelector('.select-all-components').addEventListener('click', function() {
                componentCheckboxes.forEach(cb => cb.checked = true);
                updateCount();
            });

            document.querySelector('.deselect-all-components').addEventListener('click', function() {
                componentCheckboxes.forEach(cb => cb.checked = false);
                updateCount();
            });

            function updateCount() {
                const count = document.querySelectorAll('.component-checkbox:checked').length;
                selectedComponentsCount.textContent = count;
            }
        });
    </script>
@endsection
