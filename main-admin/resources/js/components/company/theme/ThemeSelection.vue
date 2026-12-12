<template>
  <div
    class="theme-customizer w-full font-sans"
    style="font-family: 'Plus Jakarta Sans', sans-serif"
  >
    <!-- Alerts -->
    <div
      v-if="isSuccess"
      class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 flex items-center justify-between mb-4 shadow-sm text-sm"
    >
      <div class="flex items-center">
        <svg
          class="w-4 h-4 mr-2 text-emerald-500"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
          ></path>
        </svg>
        <span>Theme preferences saved successfully!</span>
      </div>
      <button @click="dismissAlerts" class="text-emerald-600 hover:text-emerald-800">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M6 18L18 6M6 6l12 12"
          ></path>
        </svg>
      </button>
    </div>

    <div
      v-if="isError"
      class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-3 flex items-center justify-between mb-4 shadow-sm text-sm"
    >
      <div class="flex items-center">
        <svg
          class="w-4 h-4 mr-2 text-red-500"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
          ></path>
        </svg>
        <span>{{
          error?.response?.data?.message || 'Failed to save preferences. Please try again.'
        }}</span>
      </div>
      <button @click="dismissAlerts" class="text-red-600 hover:text-red-800">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M6 18L18 6M6 6l12 12"
          ></path>
        </svg>
      </button>
    </div>

    <form @submit.prevent="savePreferences">
      <!-- Global Branding, Base Theme, Typography & Layout Structure -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6 space-y-6">
        <div
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100"
        >
          <div>
            <h3 class="text-base font-bold text-slate-800 m-0">
              Portal Theme, Typography &amp; Branding
            </h3>
            <p class="text-sm text-slate-500 m-0 mt-1">
              Configure base layout preset, brand colors, font family, favicon, and overall
              structure.
            </p>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
          <!-- Base Preset Theme -->
          <div>
            <label for="base_theme_id" class="block text-sm font-bold text-slate-700 mb-1"
              >Base Portal Theme</label
            >
            <select
              id="base_theme_id"
              v-model="internalSelectedThemeId"
              class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
            >
              <option :value="null">Default Theme</option>
              <option v-for="theme in themes" :key="theme.id" :value="theme.id">
                {{ theme.name }}
              </option>
            </select>
          </div>

          <!-- Font Family -->
          <div>
            <label for="font_family" class="block text-sm font-bold text-slate-700 mb-1"
              >Font Family</label
            >
            <select
              id="font_family"
              v-model="internalFontFamily"
              class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
            >
              <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
              <option value="Inter">Inter</option>
              <option value="Poppins">Poppins</option>
              <option value="Roboto">Roboto</option>
              <option value="Merriweather">Merriweather</option>
            </select>
          </div>

          <!-- Layout Structure -->
          <div>
            <label for="layout_structure" class="block text-sm font-bold text-slate-700 mb-1"
              >Layout Structure</label
            >
            <select
              id="layout_structure"
              v-model="internalLayoutStructure"
              class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
            >
              <option value="default">Default Standard</option>
              <option value="corporate">Corporate Enterprise</option>
              <option value="modern">Modern SaaS</option>
              <option value="startup">Startup Bold</option>
            </select>
          </div>
        </div>

        <!-- Favicon Upload -->
        <div
          v-if="faviconUploadUrl"
          class="bg-slate-50 border border-slate-200 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
        >
          <div class="flex items-center gap-3">
            <div
              class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden"
            >
              <img
                v-if="internalFaviconUrl"
                :src="internalFaviconUrl"
                alt="Portal Favicon"
                class="w-7 h-7 object-contain"
              />
              <span v-else class="text-xs font-bold text-slate-400">ICO</span>
            </div>
            <div>
              <span class="block text-sm font-bold text-slate-800">Portal Favicon</span>
              <span class="text-xs text-slate-500"
                >PNG, ICO, or SVG (max 1MB) rendered in browser tabs.</span
              >
            </div>
          </div>
          <div class="flex items-center gap-2">
            <input
              type="file"
              accept="image/png,image/x-icon,image/jpeg,image/svg+xml"
              @change="onFaviconSelected"
              class="text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100"
            />
            <span v-if="isUploadingFavicon" class="text-xs font-semibold text-indigo-600"
              >Uploading...</span
            >
          </div>
        </div>

        <div class="flex flex-col md:flex-row gap-6">
          <!-- Primary Color -->
          <div class="flex-1 bg-slate-50 border border-slate-100 rounded-lg p-4 flex items-center">
            <div class="mr-4">
              <label for="primary_color" class="block text-base font-bold text-slate-700 mb-1"
                >Primary Color</label
              >
              <p class="text-sm text-slate-500 m-0">Used for main buttons and highlights</p>
            </div>
            <div class="ml-auto flex items-center gap-3">
              <span
                class="text-sm font-mono text-slate-600 bg-white px-2 py-1 border border-slate-200 rounded"
                >{{ internalPrimaryColor }}</span
              >
              <div
                class="relative w-10 h-10 rounded-full overflow-hidden shadow-sm border-2 border-white ring-1 ring-slate-200 cursor-pointer"
              >
                <input
                  type="color"
                  id="primary_color"
                  v-model="internalPrimaryColor"
                  class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0"
                />
              </div>
            </div>
          </div>

          <!-- Secondary Color -->
          <div class="flex-1 bg-slate-50 border border-slate-100 rounded-lg p-4 flex items-center">
            <div class="mr-4">
              <label for="secondary_color" class="block text-base font-bold text-slate-700 mb-1"
                >Secondary Color</label
              >
              <p class="text-sm text-slate-500 m-0">Used for secondary buttons and accents</p>
            </div>
            <div class="ml-auto flex items-center gap-3">
              <span
                class="text-sm font-mono text-slate-600 bg-white px-2 py-1 border border-slate-200 rounded"
                >{{ internalSecondaryColor }}</span
              >
              <div
                class="relative w-10 h-10 rounded-full overflow-hidden shadow-sm border-2 border-white ring-1 ring-slate-200 cursor-pointer"
              >
                <input
                  type="color"
                  id="secondary_color"
                  v-model="internalSecondaryColor"
                  class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0"
                />
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Component-Level Themes & Customize -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6">
        <!-- Apply to All & Section Header -->
        <div class="mb-6 pb-5 border-b border-slate-100 space-y-4">
          <!-- Top Row: Section Title & Action Buttons -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h3 class="text-lg font-extrabold text-slate-800 m-0 flex items-center gap-2">
                <svg
                  class="w-5.5 h-5.5 text-indigo-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M11 4a2 2 0 114 0v1a2 2 0 01-2 2 2 2 0 01-2-2V4zM4 7a2 2 0 012-2h12a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V7z"
                  ></path>
                </svg>
                Component Themes & Customizations
              </h3>
              <p class="text-sm text-slate-500 m-0 mt-1">
                Select layout themes and customize text content & individual colors per component.
              </p>
            </div>

            <!-- Action Buttons Toolbar -->
            <div class="flex flex-wrap items-center gap-3 shrink-0">
              <!-- Apply Default Colors Button -->
              <button
                type="button"
                @click="openApplyDefaultsModal"
                class="px-4 py-2.5 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-[13px] transition-all flex items-center gap-2 shadow-2xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-indigo-500"
                title="Populate theme default colors and settings across components"
              >
                <svg
                  class="w-4.5 h-4.5 text-indigo-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                  ></path>
                </svg>
                <span>Apply Theme Defaults</span>
              </button>

              <!-- Revert Changes Button -->
              <button
                type="button"
                @click="openRevertModal"
                class="px-4 py-2.5 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold text-[13px] transition-all flex items-center gap-2 shadow-2xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-amber-500"
                title="Discard unsaved edits and restore last saved state"
              >
                <svg
                  class="w-4.5 h-4.5 text-amber-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"
                  ></path>
                </svg>
                <span>Revert Changes</span>
              </button>
            </div>
          </div>

          <!-- Bottom Row: Quick Apply Theme Selector Bar -->
          <div
            class="bg-slate-50/90 p-3.5 sm:px-4 rounded-xl border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-2xs"
          >
            <span class="text-[13px] font-bold text-slate-700 flex items-center gap-2 shrink-0">
              <svg
                class="w-4.5 h-4.5 text-indigo-500"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M13 10V3L4 14h7v7l9-11h-7z"
                ></path>
              </svg>
              Quick Apply Layout Theme:
            </span>
            <div class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                @click="applyToAll(null)"
                class="px-3 py-1.5 rounded-md text-[13px] font-medium transition-all bg-white text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-slate-200 shadow-2xs cursor-pointer whitespace-nowrap"
              >
                None
              </button>
              <button
                type="button"
                v-for="theme in themes"
                :key="theme.id"
                @click="applyToAll(theme.id)"
                class="px-3 py-1.5 rounded-md text-[13px] font-medium transition-all bg-white text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200 hover:border-indigo-300 shadow-2xs cursor-pointer whitespace-nowrap"
              >
                {{ theme.name }}
              </button>
            </div>
          </div>
        </div>

        <!-- Individual Components list -->
        <div class="space-y-4">
          <div
            v-for="component in components"
            :key="component.id"
            class="rounded-xl border border-slate-200 bg-slate-50/70 overflow-hidden transition-all shadow-2xs"
          >
            <!-- Component Row Header -->
            <div
              class="flex flex-col md:flex-row md:items-center justify-between p-3.5 bg-slate-50 hover:bg-slate-100/90 transition-colors"
            >
              <!-- Clean Title & Badge -->
              <div class="mb-3 md:mb-0 flex items-center gap-3 w-64 shrink-0">
                <div
                  class="w-9 h-9 rounded-lg bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0"
                >
                  <svg
                    class="w-4 h-4 text-indigo-600"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                    ></path>
                  </svg>
                </div>
                <div class="flex flex-col">
                  <span class="font-bold text-slate-800 text-[14px] leading-tight">{{
                    component.name
                  }}</span>
                  <span
                    class="text-[11px] font-mono text-slate-500 bg-slate-200/60 px-1.5 py-0.5 rounded w-fit mt-1"
                    >{{ component.slug }}</span
                  >
                </div>
              </div>

              <!-- Chips & Accordion Toggle button -->
              <div class="flex flex-wrap items-center gap-2 md:flex-1 md:justify-end">
                <div class="flex flex-wrap items-center gap-1.5">
                  <label class="cursor-pointer m-0 flex items-center">
                    <input
                      type="radio"
                      :name="'component_' + component.id"
                      :value="null"
                      v-model="internalSelectedComponents[component.id]"
                      class="sr-only"
                    />
                    <div
                      class="px-3 py-1.5 rounded-md text-[13px] font-medium transition-all"
                      :class="
                        internalSelectedComponents[component.id] === null
                          ? 'bg-slate-200 text-slate-800 ring-1 ring-slate-400'
                          : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-200'
                      "
                    >
                      None
                    </div>
                  </label>

                  <label
                    v-for="theme in themes"
                    :key="theme.id"
                    class="cursor-pointer m-0 flex items-center"
                  >
                    <input
                      type="radio"
                      :name="'component_' + component.id"
                      :value="theme.id"
                      v-model="internalSelectedComponents[component.id]"
                      class="sr-only"
                    />
                    <div
                      class="px-3 py-1.5 rounded-md text-[13px] font-medium transition-all whitespace-nowrap"
                      :class="
                        internalSelectedComponents[component.id] === theme.id
                          ? 'bg-indigo-600 text-white shadow-sm ring-1 ring-indigo-700'
                          : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200'
                      "
                    >
                      {{ theme.name }}
                    </div>
                  </label>
                </div>

                <!-- Accordion Toggle Button -->
                <button
                  type="button"
                  @click="toggleAccordion(component.id)"
                  class="ml-2 px-3.5 py-2 rounded-lg border transition-all flex items-center gap-2 text-sm font-bold focus:outline-none shadow-2xs cursor-pointer"
                  :class="
                    expandedComponents[component.id]
                      ? 'bg-indigo-600 border-indigo-600 text-white shadow-sm'
                      : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100 hover:border-slate-300'
                  "
                >
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                    ></path>
                  </svg>
                  <span>Customize</span>
                  <svg
                    class="w-4 h-4 transition-transform duration-200"
                    :class="expandedComponents[component.id] ? 'rotate-180' : ''"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M19 9l-7 7-7-7"
                    ></path>
                  </svg>
                </button>
              </div>
            </div>

            <!-- Accordion Customization Panel -->
            <div
              v-if="expandedComponents[component.id]"
              class="border-t border-slate-200 bg-white p-6 space-y-6"
            >
              <!-- Sub-header & Reset Button -->
              <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2">
                  <span
                    class="text-sm font-bold uppercase tracking-wider text-indigo-800 bg-indigo-50/90 px-3 py-1.5 rounded-lg border border-indigo-200/80"
                  >
                    Custom Options: {{ component.name }}
                  </span>
                </div>
                <button
                  type="button"
                  @click="resetComponentDefaults(component)"
                  class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-indigo-50 hover:border-indigo-300 text-sm font-bold text-slate-700 hover:text-indigo-700 transition-all shadow-2xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                  <svg
                    class="w-4 h-4 text-slate-500 hover:text-indigo-600"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                    ></path>
                  </svg>
                  <span>Reset to Defaults</span>
                </button>
              </div>

              <!-- Content Options (Tailored to Component Schema) -->
              <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <!-- Visibility Toggle (All Components) -->
                <div
                  class="col-span-1 md:col-span-3 bg-slate-50 p-4 rounded-xl border border-slate-200/90 flex items-center justify-between"
                >
                  <div>
                    <label class="block text-base font-bold text-slate-800 mb-0.5"
                      >Component Visibility</label
                    >
                    <p class="text-sm text-slate-500 m-0">
                      Toggle whether this component is visible on the frontend portal.
                    </p>
                  </div>
                  <label class="relative inline-flex items-center cursor-pointer m-0">
                    <input
                      type="checkbox"
                      v-model="internalComponentSettings[component.id].is_visible"
                      class="sr-only peer"
                    />
                    <div
                      class="w-12 h-6.5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5.5 after:w-5.5 after:transition-all peer-checked:bg-indigo-600"
                    ></div>
                  </label>
                </div>

                <!-- Heading Text -->
                <div v-if="getComponentSchema(component.slug).has_heading">
                  <label class="block text-sm font-bold text-slate-800 mb-1.5">{{
                    getComponentSchema(component.slug).heading_label || 'Heading Text'
                  }}</label>
                  <input
                    type="text"
                    v-model="internalComponentSettings[component.id].heading_text"
                    :placeholder="getDefaultSettings(component.slug).heading_text"
                    class="w-full px-3.5 py-2.5 text-sm font-medium text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-transparent transition-all"
                  />
                </div>

                <!-- Subheading Text -->
                <div v-if="getComponentSchema(component.slug).has_subheading">
                  <label class="block text-sm font-bold text-slate-800 mb-1.5">{{
                    getComponentSchema(component.slug).subheading_label || 'Subheading Text'
                  }}</label>
                  <input
                    type="text"
                    v-model="internalComponentSettings[component.id].subheading_text"
                    :placeholder="getDefaultSettings(component.slug).subheading_text"
                    class="w-full px-3.5 py-2.5 text-sm font-medium text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-transparent transition-all"
                  />
                </div>

                <!-- Primary Button Text -->
                <div v-if="getComponentSchema(component.slug).has_button">
                  <label class="block text-sm font-bold text-slate-800 mb-1.5">{{
                    getComponentSchema(component.slug).button_label || 'Button Text'
                  }}</label>
                  <input
                    type="text"
                    v-model="internalComponentSettings[component.id].button_text"
                    :placeholder="getDefaultSettings(component.slug).button_text"
                    class="w-full px-3.5 py-2.5 text-sm font-medium text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-transparent transition-all"
                  />
                </div>

                <!-- Secondary Button Text (Header action link) -->
                <div v-if="getComponentSchema(component.slug).has_secondary_button">
                  <label class="block text-sm font-bold text-slate-800 mb-1.5">{{
                    getComponentSchema(component.slug).secondary_button_label ||
                    'Secondary Link Text'
                  }}</label>
                  <input
                    type="text"
                    v-model="internalComponentSettings[component.id].secondary_button_text"
                    :placeholder="
                      getDefaultSettings(component.slug).secondary_button_text || 'Login'
                    "
                    class="w-full px-3.5 py-2.5 text-sm font-medium text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-transparent transition-all"
                  />
                </div>

                <!-- Search Placeholders (Banner / Hero) -->
                <template v-if="getComponentSchema(component.slug).has_search_inputs">
                  <div>
                    <label class="block text-sm font-bold text-slate-800 mb-1.5"
                      >Search Keyword Placeholder</label
                    >
                    <input
                      type="text"
                      v-model="internalComponentSettings[component.id].search_placeholder"
                      placeholder="Job title, keywords, or company"
                      class="w-full px-3.5 py-2.5 text-sm font-medium text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-transparent transition-all"
                    />
                  </div>
                  <div>
                    <label class="block text-sm font-bold text-slate-800 mb-1.5"
                      >Search Location Placeholder</label
                    >
                    <input
                      type="text"
                      v-model="internalComponentSettings[component.id].location_placeholder"
                      placeholder="City, state, or remote"
                      class="w-full px-3.5 py-2.5 text-sm font-medium text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-transparent transition-all"
                    />
                  </div>
                </template>

                <!-- Copyright Text (Footer) -->
                <div
                  v-if="getComponentSchema(component.slug).has_copyright"
                  class="col-span-1 md:col-span-2"
                >
                  <label class="block text-sm font-bold text-slate-800 mb-1.5"
                    >Copyright Line Text</label
                  >
                  <input
                    type="text"
                    v-model="internalComponentSettings[component.id].copyright_text"
                    placeholder="All rights reserved."
                    class="w-full px-3.5 py-2.5 text-sm font-medium text-slate-900 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-transparent transition-all"
                  />
                </div>
              </div>

              <!-- Color Customizations Grid (Tailored per Component) -->
              <div class="pt-3">
                <span
                  class="block text-sm font-extrabold uppercase tracking-wider text-slate-700 mb-3"
                  >Color Customizations</span
                >

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                  <!-- Background Color (All Components) -->
                  <div class="bg-slate-50/90 p-3.5 rounded-xl border border-slate-200/90">
                    <label class="block text-sm font-bold text-slate-800 mb-1"
                      >Background Color</label
                    >
                    <p class="text-xs font-medium text-slate-500 m-0 mb-2 leading-tight">
                      Hex code or gradient
                    </p>
                    <div class="flex items-center gap-2">
                      <input
                        type="text"
                        v-model="internalComponentSettings[component.id].bg_color"
                        placeholder="#ffffff"
                        class="w-full px-2.5 py-1.5 text-sm font-mono font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                      />
                      <div
                        class="relative w-8 h-8 rounded-lg border border-slate-300 shrink-0 cursor-pointer overflow-hidden shadow-2xs"
                      >
                        <input
                          type="color"
                          :value="
                            getColorPickerValue(
                              internalComponentSettings[component.id].bg_color,
                              '#ffffff',
                            )
                          "
                          @input="
                            internalComponentSettings[component.id].bg_color = $event.target.value
                          "
                          class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0"
                        />
                      </div>
                    </div>
                  </div>

                  <!-- Heading Color -->
                  <div
                    v-if="getComponentSchema(component.slug).has_heading"
                    class="bg-slate-50/90 p-3.5 rounded-xl border border-slate-200/90"
                  >
                    <label class="block text-sm font-bold text-slate-800 mb-1">Heading Color</label>
                    <p class="text-xs font-medium text-slate-500 m-0 mb-2 leading-tight">
                      Hex code or gradient
                    </p>
                    <div class="flex items-center gap-2">
                      <input
                        type="text"
                        v-model="internalComponentSettings[component.id].heading_color"
                        placeholder="#1e293b"
                        class="w-full px-2.5 py-1.5 text-sm font-mono font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                      />
                      <div
                        class="relative w-8 h-8 rounded-lg border border-slate-300 shrink-0 cursor-pointer overflow-hidden shadow-2xs"
                      >
                        <input
                          type="color"
                          :value="
                            getColorPickerValue(
                              internalComponentSettings[component.id].heading_color,
                              '#1e293b',
                            )
                          "
                          @input="
                            internalComponentSettings[component.id].heading_color =
                              $event.target.value
                          "
                          class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0"
                        />
                      </div>
                    </div>
                  </div>

                  <!-- Subheading Color -->
                  <div
                    v-if="getComponentSchema(component.slug).has_subheading"
                    class="bg-slate-50/90 p-3.5 rounded-xl border border-slate-200/90"
                  >
                    <label class="block text-sm font-bold text-slate-800 mb-1"
                      >Subheading Color</label
                    >
                    <p class="text-xs font-medium text-slate-500 m-0 mb-2 leading-tight">
                      Hex code or gradient
                    </p>
                    <div class="flex items-center gap-2">
                      <input
                        type="text"
                        v-model="internalComponentSettings[component.id].subheading_color"
                        placeholder="#64748b"
                        class="w-full px-2.5 py-1.5 text-sm font-mono font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                      />
                      <div
                        class="relative w-8 h-8 rounded-lg border border-slate-300 shrink-0 cursor-pointer overflow-hidden shadow-2xs"
                      >
                        <input
                          type="color"
                          :value="
                            getColorPickerValue(
                              internalComponentSettings[component.id].subheading_color,
                              '#64748b',
                            )
                          "
                          @input="
                            internalComponentSettings[component.id].subheading_color =
                              $event.target.value
                          "
                          class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0"
                        />
                      </div>
                    </div>
                  </div>

                  <!-- Button Background Color -->
                  <div
                    v-if="getComponentSchema(component.slug).has_button"
                    class="bg-slate-50/90 p-3.5 rounded-xl border border-slate-200/90"
                  >
                    <label class="block text-sm font-bold text-slate-800 mb-1"
                      >Button BG Color</label
                    >
                    <p class="text-xs font-medium text-slate-500 m-0 mb-2 leading-tight">
                      Hex code or gradient
                    </p>
                    <div class="flex items-center gap-2">
                      <input
                        type="text"
                        v-model="internalComponentSettings[component.id].button_bg_color"
                        placeholder="#4f46e5"
                        class="w-full px-2.5 py-1.5 text-sm font-mono font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                      />
                      <div
                        class="relative w-8 h-8 rounded-lg border border-slate-300 shrink-0 cursor-pointer overflow-hidden shadow-2xs"
                      >
                        <input
                          type="color"
                          :value="
                            getColorPickerValue(
                              internalComponentSettings[component.id].button_bg_color,
                              '#4f46e5',
                            )
                          "
                          @input="
                            internalComponentSettings[component.id].button_bg_color =
                              $event.target.value
                          "
                          class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0"
                        />
                      </div>
                    </div>
                  </div>

                  <!-- Button Text Color -->
                  <div
                    v-if="getComponentSchema(component.slug).has_button"
                    class="bg-slate-50/90 p-3.5 rounded-xl border border-slate-200/90"
                  >
                    <label class="block text-sm font-bold text-slate-800 mb-1"
                      >Button Text Color</label
                    >
                    <p class="text-xs font-medium text-slate-500 m-0 mb-2 leading-tight">
                      Hex code or color
                    </p>
                    <div class="flex items-center gap-2">
                      <input
                        type="text"
                        v-model="internalComponentSettings[component.id].button_text_color"
                        placeholder="#ffffff"
                        class="w-full px-2.5 py-1.5 text-sm font-mono font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                      />
                      <div
                        class="relative w-8 h-8 rounded-lg border border-slate-300 shrink-0 cursor-pointer overflow-hidden shadow-2xs"
                      >
                        <input
                          type="color"
                          :value="
                            getColorPickerValue(
                              internalComponentSettings[component.id].button_text_color,
                              '#ffffff',
                            )
                          "
                          @input="
                            internalComponentSettings[component.id].button_text_color =
                              $event.target.value
                          "
                          class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0"
                        />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Header, Footer, Forms & Page Mappings Configuration -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6 space-y-6">
        <div>
          <h3 class="text-base font-bold text-slate-800 m-0">
            Header, Footer, Registration Form &amp; Page Mappings
          </h3>
          <p class="text-sm text-slate-500 m-0 mt-1">
            Control navigation visibility, registration form fields, and template styles for portal
            pages.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Header & Footer Toggles -->
          <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 space-y-3">
            <h4 class="text-sm font-bold text-slate-800 m-0">Navigation &amp; Header Options</h4>
            <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
              <input
                type="checkbox"
                v-model="internalHeaderConfig.show_employer_menu"
                class="rounded border-slate-300 text-indigo-600"
              />
              <span>Show Employer Portal Menu in Header</span>
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
              <input
                type="checkbox"
                v-model="internalHeaderConfig.show_referral_menu"
                class="rounded border-slate-300 text-indigo-600"
              />
              <span>Show Referral Partner Links</span>
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
              <input
                type="checkbox"
                v-model="internalHeaderConfig.sticky_header"
                class="rounded border-slate-300 text-indigo-600"
              />
              <span>Enable Sticky Top Header</span>
            </label>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1"
                >Custom Footer Tagline</label
              >
              <input
                type="text"
                v-model="internalFooterConfig.tagline"
                placeholder="Connecting talent with trusted employers"
                class="w-full px-3 py-1.5 text-sm bg-white border border-slate-300 rounded-md"
              />
            </div>
          </div>

          <!-- Registration Form Customization -->
          <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 space-y-3">
            <h4 class="text-sm font-bold text-slate-800 m-0">
              Candidate &amp; Employer Registration Form Options
            </h4>
            <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
              <input
                type="checkbox"
                v-model="internalRegistrationConfig.show_profile_label"
                class="rounded border-slate-300 text-indigo-600"
              />
              <span>Allow Candidate Profile Role Label during Signup</span>
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
              <input
                type="checkbox"
                v-model="internalRegistrationConfig.show_social_login"
                class="rounded border-slate-300 text-indigo-600"
              />
              <span>Display Social Sign-In Buttons</span>
            </label>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1"
                >Custom Registration Consent Note</label
              >
              <input
                type="text"
                v-model="internalRegistrationConfig.consent_note"
                placeholder="Optional custom notice shown on signup form"
                class="w-full px-3 py-1.5 text-sm bg-white border border-slate-300 rounded-md"
              />
            </div>
          </div>
        </div>

        <!-- Theme Page Mappings -->
        <div class="border-t border-slate-100 pt-4">
          <h4 class="text-sm font-bold text-slate-800 mb-3">Module Page Layout Styles</h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div v-for="pageKey in pageMappingKeys" :key="pageKey.key">
              <label class="block text-xs font-semibold text-slate-600 mb-1">{{
                pageKey.label
              }}</label>
              <select
                v-model="internalPageMappings[pageKey.key]"
                class="w-full px-2.5 py-1.5 text-sm bg-white border border-slate-300 rounded-md"
              >
                <option value="standard">Standard Layout</option>
                <option value="cards">Grid Cards</option>
                <option value="compact">Compact Split View</option>
                <option value="minimal">Clean Minimal</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer Actions -->
      <div class="flex justify-end pt-0 mb-8">
        <button
          type="submit"
          :disabled="isPending"
          class="inline-flex items-center justify-center px-6 py-2.5 text-sm font-semibold text-white transition-all duration-200 bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 hover:shadow focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-600 cursor-pointer"
          :class="isPending ? 'opacity-75 cursor-not-allowed' : ''"
        >
          <svg
            v-if="isPending"
            class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
          >
            <circle
              class="opacity-25"
              cx="12"
              cy="12"
              r="10"
              stroke="currentColor"
              stroke-width="4"
            ></circle>
            <path
              class="opacity-75"
              fill="currentColor"
              d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
            ></path>
          </svg>
          <span>{{ isPending ? 'Saving...' : 'Save Configuration' }}</span>
        </button>
      </div>

      <!-- Apply Theme Defaults Modal -->
      <div
        v-if="showApplyDefaultsModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 transition-all duration-200"
        @click.self="showApplyDefaultsModal = false"
      >
        <div
          class="bg-white rounded-2xl shadow-2xl max-w-lg w-full border border-slate-200/90 overflow-hidden transform transition-all animate-in fade-in zoom-in-95 duration-200"
        >
          <!-- Header -->
          <div class="p-6 pb-4 flex items-start justify-between gap-4 border-b border-slate-100">
            <div class="flex items-center gap-3.5">
              <div
                class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0 shadow-2xs"
              >
                <svg
                  class="w-6 h-6 text-indigo-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                  ></path>
                </svg>
              </div>
              <div>
                <h3 class="text-[19px] font-bold text-slate-900 m-0 leading-snug">
                  Apply Theme Defaults?
                </h3>
                <p class="text-sm font-medium text-slate-500 m-0 mt-0.5">
                  Populate recommended settings per component
                </p>
              </div>
            </div>
            <button
              type="button"
              @click="showApplyDefaultsModal = false"
              class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition-all flex items-center justify-center cursor-pointer shrink-0"
              title="Close modal"
            >
              <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M6 18L18 6M6 6l12 12"
                ></path>
              </svg>
            </button>
          </div>

          <!-- Body -->
          <div class="p-6 space-y-4">
            <p class="text-[15px] font-normal text-slate-700 m-0 leading-relaxed">
              This will update all component settings with the recommended default colors and text
              content tailored to each component's currently selected theme.
            </p>
            <div
              class="bg-indigo-50/80 rounded-xl p-3.5 border border-indigo-100 flex items-start gap-3"
            >
              <svg
                class="w-5 h-5 text-indigo-600 shrink-0 mt-0.5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                ></path>
              </svg>
              <p class="text-sm font-medium text-indigo-950 m-0 leading-relaxed">
                Any custom color inputs for components will be replaced with their theme's default
                color palette.
              </p>
            </div>
          </div>

          <!-- Actions -->
          <div
            class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3"
          >
            <button
              type="button"
              @click="showApplyDefaultsModal = false"
              class="px-5 py-2.5 text-sm font-semibold text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-100 transition-all shadow-2xs cursor-pointer"
            >
              Cancel
            </button>
            <button
              type="button"
              @click="confirmApplyDefaults"
              class="px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 border border-indigo-600 rounded-xl hover:bg-indigo-700 transition-all shadow-md cursor-pointer flex items-center gap-2"
            >
              <svg
                class="w-4.5 h-4.5 text-white"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M5 13l4 4L19 7"
                ></path>
              </svg>
              <span>Apply Defaults</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Revert Unsaved Changes Modal -->
      <div
        v-if="showRevertModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 transition-all duration-200"
        @click.self="showRevertModal = false"
      >
        <div
          class="bg-white rounded-2xl shadow-2xl max-w-lg w-full border border-slate-200/90 overflow-hidden transform transition-all animate-in fade-in zoom-in-95 duration-200"
        >
          <!-- Header -->
          <div class="p-6 pb-4 flex items-start justify-between gap-4 border-b border-slate-100">
            <div class="flex items-center gap-3.5">
              <div
                class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center shrink-0 shadow-2xs"
              >
                <svg
                  class="w-6 h-6 text-amber-600"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"
                  ></path>
                </svg>
              </div>
              <div>
                <h3 class="text-[19px] font-bold text-slate-900 m-0 leading-snug">
                  Revert Unsaved Changes?
                </h3>
                <p class="text-sm font-medium text-slate-500 m-0 mt-0.5">
                  Restore settings to last saved state
                </p>
              </div>
            </div>
            <button
              type="button"
              @click="showRevertModal = false"
              class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition-all flex items-center justify-center cursor-pointer shrink-0"
              title="Close modal"
            >
              <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M6 18L18 6M6 6l12 12"
                ></path>
              </svg>
            </button>
          </div>

          <!-- Body -->
          <div class="p-6 space-y-4">
            <p class="text-[15px] font-normal text-slate-700 m-0 leading-relaxed">
              Are you sure you want to discard all unsaved modifications made during this session?
            </p>
            <div
              class="bg-amber-50/80 rounded-xl p-3.5 border border-amber-100 flex items-start gap-3"
            >
              <svg
                class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                ></path>
              </svg>
              <p class="text-sm font-medium text-amber-950 m-0 leading-relaxed">
                All unsaved color edits and theme selections will be reset to your last saved
                configuration.
              </p>
            </div>
          </div>

          <!-- Actions -->
          <div
            class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3"
          >
            <button
              type="button"
              @click="showRevertModal = false"
              class="px-5 py-2.5 text-sm font-semibold text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-100 transition-all shadow-2xs cursor-pointer"
            >
              Cancel
            </button>
            <button
              type="button"
              @click="confirmRevert"
              class="px-5 py-2.5 text-sm font-semibold text-white bg-amber-600 border border-amber-600 rounded-xl hover:bg-amber-700 transition-all shadow-md cursor-pointer flex items-center gap-2"
            >
              <svg
                class="w-4.5 h-4.5 text-white"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                ></path>
              </svg>
              <span>Confirm Revert</span>
            </button>
          </div>
        </div>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useMutation } from '@tanstack/vue-query';
import api from '../../../utils/api';

const props = defineProps({
  themes: {
    type: Array,
    required: true,
    default: () => [],
  },
  components: {
    type: Array,
    required: true,
    default: () => [],
  },
  selectedTheme: {
    type: [Number, String],
    default: null,
  },
  selectedComponents: {
    type: [Array, Object],
    default: () => ({}),
  },
  componentSettings: {
    type: [Array, Object],
    default: () => ({}),
  },
  primaryColor: {
    type: String,
    default: '#4f46e5',
  },
  secondaryColor: {
    type: String,
    default: '#1e293b',
  },
  tenantSetting: {
    type: Object,
    default: () => ({}),
  },
  faviconPreviewUrl: {
    type: String,
    default: '',
  },
  faviconUploadUrl: {
    type: String,
    default: '',
  },
  submitUrl: {
    type: String,
    required: true,
  },
});

// Component Feature Schemas
const componentFeatureSchemas = {
  'banner-with-search-job-form': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_search_inputs: true,
    heading_label: 'Main Heading Text',
    subheading_label: 'Subheading Text',
    button_label: 'Search Button Text',
  },
  'hero-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_search_inputs: true,
    heading_label: 'Hero Heading Text',
    subheading_label: 'Hero Subheading Text',
    button_label: 'Hero Action Button Text',
  },
  hero: {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_search_inputs: true,
    heading_label: 'Hero Heading Text',
    subheading_label: 'Hero Subheading Text',
    button_label: 'Search Button Text',
  },
  'why-choose-us': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    heading_label: 'Section Heading Text',
    subheading_label: 'Section Description Text',
  },
  testimonial: {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    heading_label: 'Testimonials Heading Text',
    subheading_label: 'Testimonials Subheading Text',
  },
  'ready-to-get-started': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Callout Title',
    subheading_label: 'Callout Description',
    button_label: 'CTA Button Text',
  },
  'featured-companies': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Section Title',
    subheading_label: 'Section Subtitle',
    button_label: 'Explore Link/Button Text',
  },
  header: {
    has_heading: true,
    has_subheading: false,
    has_button: true,
    has_secondary_button: true,
    heading_label: 'Portal Logo / Brand Title',
    button_label: 'Primary Sign Up Button Text',
    secondary_button_label: 'Login Link Text',
  },
  footer: {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    has_copyright: true,
    heading_label: 'Footer Brand Title',
    subheading_label: 'Footer About / Description',
  },
  navigation: {
    has_heading: true,
    has_subheading: false,
    has_button: false,
    heading_label: 'Menu Header Title',
  },
  'employee-login': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Login Card Heading',
    subheading_label: 'Login Card Subtitle',
    button_label: 'Sign In Button Text',
  },
  'employee-registration': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Registration Heading',
    subheading_label: 'Registration Subtitle',
    button_label: 'Register Button Text',
  },
  'employee-dashboard': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Dashboard Welcome Title',
    subheading_label: 'Dashboard Subtitle',
    button_label: 'Action Button Text',
  },
};

const getComponentSchema = (slug) => {
  return (
    componentFeatureSchemas[slug] || {
      has_heading: true,
      has_subheading: true,
      has_button: true,
      heading_label: 'Heading Text',
      subheading_label: 'Subheading Text',
      button_label: 'Button Text',
    }
  );
};

const themeComponentDefaults = {
  'dark-theme': {
    'banner-with-search-job-form': {
      heading_text: 'Find Your Dream Job Today',
      subheading_text: 'Connect with top employers and discover opportunities tailored for you',
      button_text: 'Search Jobs',
      bg_color: '#0f172a',
      heading_color: '#ffffff',
      subheading_color: '#94a3b8',
      button_bg_color: '#4f46e5',
      button_text_color: '#ffffff',
    },
    header: {
      heading_text: 'Company Portal',
      button_text: 'Get Started',
      secondary_button_text: 'Login',
      bg_color: '#111827',
      heading_color: '#ffffff',
      button_bg_color: '#4f46e5',
      button_text_color: '#ffffff',
    },
    footer: {
      heading_text: 'Footer Title',
      subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
      copyright_text: 'All rights reserved.',
      bg_color: '#030712',
      heading_color: '#f9fafb',
      subheading_color: '#9ca3af',
    },
    'why-choose-us': {
      heading_text: 'Why Choose Us?',
      subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
      bg_color: '#0f172a',
      heading_color: '#ffffff',
      subheading_color: '#94a3b8',
    },
    testimonial: {
      heading_text: 'What Our Users Say',
      subheading_text: 'Discover how seekers and employers have found success using our platform.',
      bg_color: '#0f172a',
      heading_color: '#ffffff',
      subheading_color: '#94a3b8',
    },
    'ready-to-get-started': {
      heading_text: 'Ready to Get Started?',
      subheading_text: 'Join thousands of professionals and top employers.',
      button_text: 'Create Free Account',
      bg_color: '#4f46e5',
      heading_color: '#ffffff',
      subheading_color: '#e0e7ff',
      button_bg_color: '#ffffff',
      button_text_color: '#1e1b4b',
    },
    'featured-companies': {
      heading_text: 'Featured Companies',
      subheading_text: 'Work with industry leaders who are actively hiring.',
      bg_color: '#0f172a',
      heading_color: '#ffffff',
      subheading_color: '#94a3b8',
    },
    'employee-login': {
      heading_text: 'Candidate Sign In',
      subheading_text: 'Enter your credentials to access your account',
      button_text: 'Sign In',
      bg_color: '#0f172a',
      heading_color: '#ffffff',
      subheading_color: '#94a3b8',
      button_bg_color: '#4f46e5',
      button_text_color: '#ffffff',
    },
    'employee-registration': {
      heading_text: 'Candidate Registration',
      subheading_text: 'Join our platform and unlock top job opportunities',
      button_text: 'Create Account',
      bg_color: '#0f172a',
      heading_color: '#ffffff',
      subheading_color: '#94a3b8',
      button_bg_color: '#4f46e5',
      button_text_color: '#ffffff',
    },
    'employee-dashboard': {
      heading_text: 'Candidate Dashboard',
      subheading_text: 'Manage your applications, saved jobs, and profile',
      button_text: 'Update Profile',
      bg_color: '#020617',
      heading_color: '#ffffff',
      subheading_color: '#94a3b8',
    },
    navigation: {
      heading_text: 'Navigation',
      subheading_text: 'Quick Links',
      bg_color: '#1e293b',
      heading_color: '#ffffff',
      subheading_color: '#94a3b8',
    },
  },
  creative: {
    'banner-with-search-job-form': {
      heading_text: 'Find Your Dream Job Today',
      subheading_text: 'Connect with top employers and discover opportunities tailored for you',
      button_text: 'Search Jobs',
      bg_color: '#faf5ff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
      button_bg_color: '#9333ea',
      button_text_color: '#ffffff',
    },
    hero: {
      heading_text: 'Find Your Dream Job Today',
      subheading_text:
        'Discover thousands of job opportunities from top companies around the world',
      button_text: 'Search Jobs',
      bg_color: '#faf5ff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
      button_bg_color: '#9333ea',
      button_text_color: '#ffffff',
    },
    header: {
      heading_text: 'Company Portal',
      button_text: 'Get Started',
      secondary_button_text: 'Login',
      bg_color: '#ffffff',
      heading_color: '#581c87',
      button_bg_color: '#9333ea',
      button_text_color: '#ffffff',
    },
    footer: {
      heading_text: 'Footer Title',
      subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
      copyright_text: 'All rights reserved.',
      bg_color: '#faf5ff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
    },
    'why-choose-us': {
      heading_text: 'Why Choose Us?',
      subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
      bg_color: '#ffffff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
    },
    testimonial: {
      heading_text: 'What Our Users Say',
      subheading_text: 'Discover how seekers and employers have found success using our platform.',
      bg_color: '#faf5ff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
    },
    'ready-to-get-started': {
      heading_text: 'Ready to Get Started?',
      subheading_text: 'Join thousands of professionals and top employers.',
      button_text: 'Create Free Account',
      bg_color: '#9333ea',
      heading_color: '#ffffff',
      subheading_color: '#f3e8ff',
      button_bg_color: '#ffffff',
      button_text_color: '#581c87',
    },
    'featured-companies': {
      heading_text: 'Featured Companies',
      subheading_text: 'Work with industry leaders who are actively hiring.',
      bg_color: '#ffffff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
    },
    'employee-login': {
      heading_text: 'Candidate Sign In',
      subheading_text: 'Enter your credentials to access your account',
      button_text: 'Sign In',
      bg_color: '#faf5ff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
      button_bg_color: '#9333ea',
      button_text_color: '#ffffff',
    },
    'employee-registration': {
      heading_text: 'Candidate Registration',
      subheading_text: 'Join our platform and unlock top job opportunities',
      button_text: 'Create Account',
      bg_color: '#faf5ff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
      button_bg_color: '#9333ea',
      button_text_color: '#ffffff',
    },
    'employee-dashboard': {
      heading_text: 'Candidate Dashboard',
      subheading_text: 'Manage your applications, saved jobs, and profile',
      button_text: 'Update Profile',
      bg_color: '#f3e8ff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
    },
    navigation: {
      heading_text: 'Navigation',
      subheading_text: 'Quick Links',
      bg_color: '#faf5ff',
      heading_color: '#581c87',
      subheading_color: '#7e22ce',
    },
  },
  bold: {
    'banner-with-search-job-form': {
      heading_text: 'Find Your Dream Job Today',
      subheading_text: 'Connect with top employers and discover opportunities tailored for you',
      button_text: 'Search Jobs',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#334155',
      button_bg_color: '#f59e0b',
      button_text_color: '#ffffff',
    },
    header: {
      heading_text: 'Company Portal',
      button_text: 'Get Started',
      secondary_button_text: 'Login',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      button_bg_color: '#0f172a',
      button_text_color: '#ffffff',
    },
    footer: {
      heading_text: 'Footer Title',
      subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
      copyright_text: 'All rights reserved.',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#334155',
    },
    'why-choose-us': {
      heading_text: 'Why Choose Us?',
      subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#334155',
    },
    testimonial: {
      heading_text: 'What Our Users Say',
      subheading_text: 'Discover how seekers and employers have found success using our platform.',
      bg_color: '#f1f5f9',
      heading_color: '#0f172a',
      subheading_color: '#334155',
    },
    'ready-to-get-started': {
      heading_text: 'Ready to Get Started?',
      subheading_text: 'Join thousands of professionals and top employers.',
      button_text: 'Create Free Account',
      bg_color: '#f59e0b',
      heading_color: '#0f172a',
      subheading_color: '#1e293b',
      button_bg_color: '#0f172a',
      button_text_color: '#ffffff',
    },
    'featured-companies': {
      heading_text: 'Featured Companies',
      subheading_text: 'Work with industry leaders who are actively hiring.',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#334155',
    },
    'employee-login': {
      heading_text: 'Candidate Sign In',
      subheading_text: 'Enter your credentials to access your account',
      button_text: 'Sign In',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#334155',
      button_bg_color: '#f59e0b',
      button_text_color: '#ffffff',
    },
    'employee-registration': {
      heading_text: 'Candidate Registration',
      subheading_text: 'Join our platform and unlock top job opportunities',
      button_text: 'Create Account',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#334155',
      button_bg_color: '#f59e0b',
      button_text_color: '#ffffff',
    },
    'employee-dashboard': {
      heading_text: 'Candidate Dashboard',
      subheading_text: 'Manage your applications, saved jobs, and profile',
      button_text: 'Update Profile',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#334155',
    },
    navigation: {
      heading_text: 'Navigation',
      subheading_text: 'Quick Links',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#334155',
    },
  },
  'light-theme': {
    'banner-with-search-job-form': {
      heading_text: 'Find Your Dream Job Today',
      subheading_text: 'Connect with top employers and discover opportunities tailored for you',
      button_text: 'Search Jobs',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#475569',
      button_bg_color: '#0284c7',
      button_text_color: '#ffffff',
    },
    header: {
      heading_text: 'Company Portal',
      button_text: 'Get Started',
      secondary_button_text: 'Login',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      button_bg_color: '#0284c7',
      button_text_color: '#ffffff',
    },
    footer: {
      heading_text: 'Footer Title',
      subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
      copyright_text: 'All rights reserved.',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#475569',
    },
    'why-choose-us': {
      heading_text: 'Why Choose Us?',
      subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#475569',
    },
    testimonial: {
      heading_text: 'What Our Users Say',
      subheading_text: 'Discover how seekers and employers have found success using our platform.',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#475569',
    },
    'ready-to-get-started': {
      heading_text: 'Ready to Get Started?',
      subheading_text: 'Join thousands of professionals and top employers.',
      button_text: 'Create Free Account',
      bg_color: '#0284c7',
      heading_color: '#ffffff',
      subheading_color: '#e0f2fe',
      button_bg_color: '#ffffff',
      button_text_color: '#0369a1',
    },
    'featured-companies': {
      heading_text: 'Featured Companies',
      subheading_text: 'Work with industry leaders who are actively hiring.',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#475569',
    },
    'employee-login': {
      heading_text: 'Candidate Sign In',
      subheading_text: 'Enter your credentials to access your account',
      button_text: 'Sign In',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#475569',
      button_bg_color: '#0284c7',
      button_text_color: '#ffffff',
    },
    'employee-registration': {
      heading_text: 'Candidate Registration',
      subheading_text: 'Join our platform and unlock top job opportunities',
      button_text: 'Create Account',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#475569',
      button_bg_color: '#0284c7',
      button_text_color: '#ffffff',
    },
    'employee-dashboard': {
      heading_text: 'Candidate Dashboard',
      subheading_text: 'Manage your applications, saved jobs, and profile',
      button_text: 'Update Profile',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#475569',
    },
    navigation: {
      heading_text: 'Navigation',
      subheading_text: 'Quick Links',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#475569',
    },
  },
  'corporate-theme': {
    'banner-with-search-job-form': {
      heading_text: 'Find Your Dream Job Today',
      subheading_text: 'Connect with top employers and discover opportunities tailored for you',
      button_text: 'Search Jobs',
      bg_color: '#ffffff',
      heading_color: '#1e3a8a',
      subheading_color: '#475569',
      button_bg_color: '#1d4ed8',
      button_text_color: '#ffffff',
    },
    header: {
      heading_text: 'Company Portal',
      button_text: 'Get Started',
      secondary_button_text: 'Login',
      bg_color: '#ffffff',
      heading_color: '#1e3a8a',
      button_bg_color: '#1d4ed8',
      button_text_color: '#ffffff',
    },
    footer: {
      heading_text: 'Footer Title',
      subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
      copyright_text: 'All rights reserved.',
      bg_color: '#f1f5f9',
      heading_color: '#1e3a8a',
      subheading_color: '#475569',
    },
    'why-choose-us': {
      heading_text: 'Why Choose Us?',
      subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
      bg_color: '#ffffff',
      heading_color: '#1e3a8a',
      subheading_color: '#475569',
    },
    testimonial: {
      heading_text: 'What Our Users Say',
      subheading_text: 'Discover how seekers and employers have found success using our platform.',
      bg_color: '#f8fafc',
      heading_color: '#1e3a8a',
      subheading_color: '#475569',
    },
    'ready-to-get-started': {
      heading_text: 'Ready to Get Started?',
      subheading_text: 'Join thousands of professionals and top employers.',
      button_text: 'Create Free Account',
      bg_color: '#1d4ed8',
      heading_color: '#ffffff',
      subheading_color: '#dbeafe',
      button_bg_color: '#ffffff',
      button_text_color: '#1e3a8a',
    },
    'featured-companies': {
      heading_text: 'Featured Companies',
      subheading_text: 'Work with industry leaders who are actively hiring.',
      bg_color: '#ffffff',
      heading_color: '#1e3a8a',
      subheading_color: '#475569',
    },
    'employee-login': {
      heading_text: 'Candidate Sign In',
      subheading_text: 'Enter your credentials to access your account',
      button_text: 'Sign In',
      bg_color: '#eef2f7',
      heading_color: '#1e3a8a',
      subheading_color: '#475569',
      button_bg_color: '#1d4ed8',
      button_text_color: '#ffffff',
    },
    'employee-registration': {
      heading_text: 'Candidate Registration',
      subheading_text: 'Join our platform and unlock top job opportunities',
      button_text: 'Create Account',
      bg_color: '#eef2f7',
      heading_color: '#1e3a8a',
      subheading_color: '#475569',
      button_bg_color: '#1d4ed8',
      button_text_color: '#ffffff',
    },
    'employee-dashboard': {
      heading_text: 'Candidate Dashboard',
      subheading_text: 'Manage your applications, saved jobs, and profile',
      button_text: 'Update Profile',
      bg_color: '#eef2f7',
      heading_color: '#1e3a8a',
      subheading_color: '#475569',
    },
    navigation: {
      heading_text: 'Navigation',
      subheading_text: 'Quick Links',
      bg_color: '#ffffff',
      heading_color: '#1e3a8a',
      subheading_color: '#475569',
    },
  },
  modern: {
    'banner-with-search-job-form': {
      heading_text: 'Find Your Dream Job Today',
      subheading_text: 'Connect with top employers and discover opportunities tailored for you',
      button_text: 'Search Jobs',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#64748b',
      button_bg_color: '#6366f1',
      button_text_color: '#ffffff',
    },
    header: {
      heading_text: 'Company Portal',
      button_text: 'Get Started',
      secondary_button_text: 'Login',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      button_bg_color: '#6366f1',
      button_text_color: '#ffffff',
    },
    footer: {
      heading_text: 'Footer Title',
      subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
      copyright_text: 'All rights reserved.',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#64748b',
    },
    'why-choose-us': {
      heading_text: 'Why Choose Us?',
      subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#64748b',
    },
    testimonial: {
      heading_text: 'What Our Users Say',
      subheading_text: 'Discover how seekers and employers have found success using our platform.',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#64748b',
    },
    'ready-to-get-started': {
      heading_text: 'Ready to Get Started?',
      subheading_text: 'Join thousands of professionals and top employers.',
      button_text: 'Create Free Account',
      bg_color: '#6366f1',
      heading_color: '#ffffff',
      subheading_color: '#e0e7ff',
      button_bg_color: '#ffffff',
      button_text_color: '#312e81',
    },
    'featured-companies': {
      heading_text: 'Featured Companies',
      subheading_text: 'Work with industry leaders who are actively hiring.',
      bg_color: '#ffffff',
      heading_color: '#0f172a',
      subheading_color: '#64748b',
    },
    'employee-login': {
      heading_text: 'Candidate Sign In',
      subheading_text: 'Enter your credentials to access your account',
      button_text: 'Sign In',
      bg_color: '#f1f5f9',
      heading_color: '#0f172a',
      subheading_color: '#64748b',
      button_bg_color: '#6366f1',
      button_text_color: '#ffffff',
    },
    'employee-registration': {
      heading_text: 'Candidate Registration',
      subheading_text: 'Join our platform and unlock top job opportunities',
      button_text: 'Create Account',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#64748b',
      button_bg_color: '#6366f1',
      button_text_color: '#ffffff',
    },
    'employee-dashboard': {
      heading_text: 'Candidate Dashboard',
      subheading_text: 'Manage your applications, saved jobs, and profile',
      button_text: 'Update Profile',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#64748b',
    },
    navigation: {
      heading_text: 'Navigation',
      subheading_text: 'Quick Links',
      bg_color: '#f8fafc',
      heading_color: '#0f172a',
      subheading_color: '#64748b',
    },
  },
  classic: {
    'banner-with-search-job-form': {
      heading_text: 'Find Your Dream Job Today',
      subheading_text: 'Connect with top employers and discover opportunities tailored for you',
      button_text: 'Search Jobs',
      bg_color: '#fafaf9',
      heading_color: '#1c1917',
      subheading_color: '#57534e',
      button_bg_color: '#b45309',
      button_text_color: '#ffffff',
    },
    header: {
      heading_text: 'Company Portal',
      button_text: 'Get Started',
      secondary_button_text: 'Login',
      bg_color: '#fafaf9',
      heading_color: '#1c1917',
      button_bg_color: '#b45309',
      button_text_color: '#ffffff',
    },
    footer: {
      heading_text: 'Footer Title',
      subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
      copyright_text: 'All rights reserved.',
      bg_color: '#f5f5f4',
      heading_color: '#1c1917',
      subheading_color: '#57534e',
    },
    'why-choose-us': {
      heading_text: 'Why Choose Us?',
      subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
      bg_color: '#ffffff',
      heading_color: '#1c1917',
      subheading_color: '#57534e',
    },
    testimonial: {
      heading_text: 'What Our Users Say',
      subheading_text: 'Discover how seekers and employers have found success using our platform.',
      bg_color: '#fafaf9',
      heading_color: '#1c1917',
      subheading_color: '#57534e',
    },
    'ready-to-get-started': {
      heading_text: 'Ready to Get Started?',
      subheading_text: 'Join thousands of professionals and top employers.',
      button_text: 'Create Free Account',
      bg_color: '#b45309',
      heading_color: '#ffffff',
      subheading_color: '#fef3c7',
      button_bg_color: '#ffffff',
      button_text_color: '#78350f',
    },
    'featured-companies': {
      heading_text: 'Featured Companies',
      subheading_text: 'Work with industry leaders who are actively hiring.',
      bg_color: '#ffffff',
      heading_color: '#1c1917',
      subheading_color: '#57534e',
    },
    'employee-login': {
      heading_text: 'Candidate Sign In',
      subheading_text: 'Enter your credentials to access your account',
      button_text: 'Sign In',
      bg_color: '#fafaf9',
      heading_color: '#1c1917',
      subheading_color: '#57534e',
      button_bg_color: '#b45309',
      button_text_color: '#ffffff',
    },
    'employee-registration': {
      heading_text: 'Candidate Registration',
      subheading_text: 'Join our platform and unlock top job opportunities',
      button_text: 'Create Account',
      bg_color: '#fafaf9',
      heading_color: '#1c1917',
      subheading_color: '#57534e',
      button_bg_color: '#b45309',
      button_text_color: '#ffffff',
    },
    'employee-dashboard': {
      heading_text: 'Candidate Dashboard',
      subheading_text: 'Manage your applications, saved jobs, and profile',
      button_text: 'Update Profile',
      bg_color: '#fafaf9',
      heading_color: '#1c1917',
      subheading_color: '#57534e',
    },
    navigation: {
      heading_text: 'Navigation',
      subheading_text: 'Quick Links',
      bg_color: '#fafaf9',
      heading_color: '#1c1917',
      subheading_color: '#57534e',
    },
  },
  professional: {
    'banner-with-search-job-form': {
      heading_text: 'Find Your Dream Job Today',
      subheading_text: 'Connect with top employers and discover opportunities tailored for you',
      button_text: 'Search Jobs',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
      button_bg_color: '#2563eb',
      button_text_color: '#ffffff',
    },
    header: {
      heading_text: 'Company Portal',
      button_text: 'Get Started',
      secondary_button_text: 'Login',
      bg_color: '#ffffff',
      heading_color: '#111827',
      button_bg_color: '#2563eb',
      button_text_color: '#ffffff',
    },
    footer: {
      heading_text: 'Footer Title',
      subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
      copyright_text: 'All rights reserved.',
      bg_color: '#f9fafb',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    'why-choose-us': {
      heading_text: 'Why Choose Us?',
      subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    testimonial: {
      heading_text: 'What Our Users Say',
      subheading_text: 'Discover how seekers and employers have found success using our platform.',
      bg_color: '#f9fafb',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    'ready-to-get-started': {
      heading_text: 'Ready to Get Started?',
      subheading_text: 'Join thousands of professionals and top employers.',
      button_text: 'Create Free Account',
      bg_color: '#2563eb',
      heading_color: '#ffffff',
      subheading_color: '#dbeafe',
      button_bg_color: '#ffffff',
      button_text_color: '#1e3a8a',
    },
    'featured-companies': {
      heading_text: 'Featured Companies',
      subheading_text: 'Work with industry leaders who are actively hiring.',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    'employee-login': {
      heading_text: 'Candidate Sign In',
      subheading_text: 'Enter your credentials to access your account',
      button_text: 'Sign In',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
      button_bg_color: '#2563eb',
      button_text_color: '#ffffff',
    },
    'employee-registration': {
      heading_text: 'Candidate Registration',
      subheading_text: 'Join our platform and unlock top job opportunities',
      button_text: 'Create Account',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
      button_bg_color: '#2563eb',
      button_text_color: '#ffffff',
    },
    'employee-dashboard': {
      heading_text: 'Candidate Dashboard',
      subheading_text: 'Manage your applications, saved jobs, and profile',
      button_text: 'Update Profile',
      bg_color: '#f9fafb',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    navigation: {
      heading_text: 'Navigation',
      subheading_text: 'Quick Links',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
  },
  'default-theme': {
    'banner-with-search-job-form': {
      heading_text: 'Find Your Dream Job Today',
      subheading_text: 'Connect with top employers and discover opportunities tailored for you',
      button_text: 'Search Jobs',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
      button_bg_color: '#2563eb',
      button_text_color: '#ffffff',
    },
    header: {
      heading_text: 'Company Portal',
      button_text: 'Get Started',
      secondary_button_text: 'Login',
      bg_color: '#ffffff',
      heading_color: '#111827',
      button_bg_color: '#2563eb',
      button_text_color: '#ffffff',
    },
    footer: {
      heading_text: 'Footer Title',
      subheading_text: 'Your trusted partner in finding the perfect career opportunity.',
      copyright_text: 'All rights reserved.',
      bg_color: '#f9fafb',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    'why-choose-us': {
      heading_text: 'Why Choose Us?',
      subheading_text: 'We provide a simplified, transparent, and direct job searching experience.',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    testimonial: {
      heading_text: 'What Our Users Say',
      subheading_text: 'Discover how seekers and employers have found success using our platform.',
      bg_color: '#f9fafb',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    'ready-to-get-started': {
      heading_text: 'Ready to Get Started?',
      subheading_text: 'Join thousands of professionals and top employers.',
      button_text: 'Create Free Account',
      bg_color: '#2563eb',
      heading_color: '#ffffff',
      subheading_color: '#dbeafe',
      button_bg_color: '#ffffff',
      button_text_color: '#1e3a8a',
    },
    'featured-companies': {
      heading_text: 'Featured Companies',
      subheading_text: 'Work with industry leaders who are actively hiring.',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    'employee-login': {
      heading_text: 'Candidate Sign In',
      subheading_text: 'Enter your credentials to access your account',
      button_text: 'Sign In',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
      button_bg_color: '#2563eb',
      button_text_color: '#ffffff',
    },
    'employee-registration': {
      heading_text: 'Candidate Registration',
      subheading_text: 'Join our platform and unlock top job opportunities',
      button_text: 'Create Account',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
      button_bg_color: '#2563eb',
      button_text_color: '#ffffff',
    },
    'employee-dashboard': {
      heading_text: 'Candidate Dashboard',
      subheading_text: 'Manage your applications, saved jobs, and profile',
      button_text: 'Update Profile',
      bg_color: '#f9fafb',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
    navigation: {
      heading_text: 'Navigation',
      subheading_text: 'Quick Links',
      bg_color: '#ffffff',
      heading_color: '#111827',
      subheading_color: '#4b5563',
    },
  },
};

// Standard defaults per component slug
const defaultComponentSettings = {
  header: {
    heading_text: 'Company Portal',
    subheading_text: 'Welcome back',
    button_text: 'Get Started',
    secondary_button_text: 'Login',
    is_visible: true,
  },
  footer: {
    heading_text: 'Footer Title',
    subheading_text: 'Connecting talent with opportunity',
    copyright_text: 'All rights reserved.',
    button_text: 'Subscribe',
    is_visible: true,
  },
  sidebar: {
    heading_text: 'Sidebar',
    subheading_text: 'Menu Options',
    button_text: 'Expand',
    is_visible: true,
  },
  navigation: {
    heading_text: 'Navigation',
    subheading_text: 'Quick Links',
    button_text: 'Menu',
    is_visible: true,
  },
  'hero-section': {
    heading_text: 'Find Your Dream Job',
    subheading_text: 'Discover thousands of career opportunities',
    button_text: 'Explore Jobs',
    search_placeholder: 'Job title, keywords, or company',
    location_placeholder: 'City, state, or remote',
    is_visible: true,
  },
  hero: {
    heading_text: 'Find Your Dream Job Today',
    subheading_text: 'Discover thousands of job opportunities from top companies around the world',
    button_text: 'Search Jobs',
    search_placeholder: 'Job title, keywords, or company',
    location_placeholder: 'City, state, or remote',
    is_visible: true,
  },
  'employee-login': {
    heading_text: 'Candidate Sign In',
    subheading_text: 'Enter your credentials to access your account',
    button_text: 'Sign In',
    is_visible: true,
  },
  'employee-registration': {
    heading_text: 'Candidate Registration',
    subheading_text: 'Join our platform and unlock top job opportunities',
    button_text: 'Create Account',
    is_visible: true,
  },
  'employee-dashboard': {
    heading_text: 'Candidate Dashboard',
    subheading_text: 'Manage your applications, saved jobs, and profile',
    button_text: 'Update Profile',
    is_visible: true,
  },
  'banner-with-search-job-form': {
    heading_text: 'Find Your Dream Job Today',
    subheading_text: 'Connect with top employers and discover opportunities tailored for you',
    button_text: 'Search Jobs',
    search_placeholder: 'Job title, keywords, or company',
    location_placeholder: 'City, state, or remote',
    is_visible: true,
  },
  'why-choose-us': {
    heading_text: 'Why Choose Us',
    subheading_text: 'Discover why thousands of job seekers trust our platform',
    button_text: 'Learn More',
    is_visible: true,
  },
  testimonial: {
    heading_text: 'What Candidates Say',
    subheading_text: 'Read stories from people who found their career path',
    button_text: 'View All',
    is_visible: true,
  },
  'ready-to-get-started': {
    heading_text: 'Ready to Get Started?',
    subheading_text: 'Create your account today and start applying for your dream job',
    button_text: 'Register Now',
    is_visible: true,
  },
  'featured-companies': {
    heading_text: 'Top Hiring Companies',
    subheading_text: 'Explore leading organizations hiring right now',
    button_text: 'Explore Companies',
    is_visible: true,
  },
};

// Setup Initial State
const internalSelectedComponents = ref({});
const internalComponentSettings = ref({});
const expandedComponents = ref({});
const internalPrimaryColor = ref(props.primaryColor);
const internalSecondaryColor = ref(props.secondaryColor);
const internalSelectedThemeId = ref(null);
const internalFontFamily = ref('Plus Jakarta Sans');
const internalLayoutStructure = ref('default');
const internalFaviconUrl = ref('');
const internalHeaderConfig = ref({
  show_employer_menu: true,
  show_referral_menu: true,
  sticky_header: true,
});
const internalFooterConfig = ref({
  tagline: '',
});
const internalRegistrationConfig = ref({
  show_profile_label: true,
  show_social_login: false,
  consent_note: '',
});
const internalPageMappings = ref({
  job_list: 'standard',
  job_details: 'standard',
  blog_list: 'cards',
  blog_details: 'standard',
  pages_details: 'standard',
  pricing_list: 'cards',
  resume_writing_service: 'cards',
});

const pageMappingKeys = [
  { key: 'job_list', label: 'Jobs Directory' },
  { key: 'job_details', label: 'Job Detail Page' },
  { key: 'blog_list', label: 'Blog Index' },
  { key: 'blog_details', label: 'Blog Article' },
  { key: 'pages_details', label: 'CMS Custom Page' },
  { key: 'pricing_list', label: 'Pricing Showcase' },
  { key: 'resume_writing_service', label: 'Resume Services' },
];

const getThemeSlugById = (themeId) => {
  if (!themeId) return 'default-theme';
  const found = props.themes.find((t) => t.id === themeId || String(t.id) === String(themeId));
  return found?.slug || 'default-theme';
};

const getDefaultSettings = (slug, themeId = null) => {
  const compDefaults = defaultComponentSettings[slug] || {};

  return {
    heading_text: compDefaults.heading_text || '',
    subheading_text: compDefaults.subheading_text || '',
    button_text: compDefaults.button_text || '',
    secondary_button_text: compDefaults.secondary_button_text || '',
    search_placeholder: compDefaults.search_placeholder || '',
    location_placeholder: compDefaults.location_placeholder || '',
    copyright_text: compDefaults.copyright_text || '',
    is_visible: compDefaults.is_visible ?? true,
    bg_color: '',
    text_color: '',
    heading_color: '',
    subheading_color: '',
    button_bg_color: '',
    button_text_color: '',
  };
};

const getColorPickerValue = (val, fallback = '#ffffff') => {
  if (
    val &&
    typeof val === 'string' &&
    val.startsWith('#') &&
    (val.length === 7 || val.length === 4)
  ) {
    if (val.length === 4) {
      return `#${val[1]}${val[1]}${val[2]}${val[2]}${val[3]}${val[3]}`;
    }
    return val;
  }
  return fallback;
};

const toggleAccordion = (componentId) => {
  expandedComponents.value[componentId] = !expandedComponents.value[componentId];
};

const getThemeComponentDefaults = (slug, themeId = null) => {
  const themeSlug = getThemeSlugById(themeId);
  const themeDict =
    themeComponentDefaults[themeSlug] || themeComponentDefaults['default-theme'] || {};
  const compThemeDefaults = themeDict[slug] || {};
  const compGeneralDefaults = defaultComponentSettings[slug] || {};

  return {
    heading_text: compThemeDefaults.heading_text ?? compGeneralDefaults.heading_text ?? '',
    subheading_text: compThemeDefaults.subheading_text ?? compGeneralDefaults.subheading_text ?? '',
    button_text: compThemeDefaults.button_text ?? compGeneralDefaults.button_text ?? '',
    secondary_button_text:
      compThemeDefaults.secondary_button_text ?? compGeneralDefaults.secondary_button_text ?? '',
    search_placeholder:
      compThemeDefaults.search_placeholder ?? compGeneralDefaults.search_placeholder ?? '',
    location_placeholder:
      compThemeDefaults.location_placeholder ?? compGeneralDefaults.location_placeholder ?? '',
    copyright_text: compThemeDefaults.copyright_text ?? compGeneralDefaults.copyright_text ?? '',
    is_visible: compThemeDefaults.is_visible ?? compGeneralDefaults.is_visible ?? true,
    bg_color: compThemeDefaults.bg_color ?? '',
    text_color: compThemeDefaults.text_color ?? '',
    heading_color: compThemeDefaults.heading_color ?? '',
    subheading_color: compThemeDefaults.subheading_color ?? '',
    button_bg_color: compThemeDefaults.button_bg_color ?? '',
    button_text_color: compThemeDefaults.button_text_color ?? '',
  };
};

// Modal Popups & Saved Snapshots
const showApplyDefaultsModal = ref(false);
const showRevertModal = ref(false);
const savedSelectedComponents = ref({});
const savedComponentSettings = ref({});

const takeSnapshot = () => {
  savedSelectedComponents.value = JSON.parse(JSON.stringify(internalSelectedComponents.value));
  savedComponentSettings.value = JSON.parse(JSON.stringify(internalComponentSettings.value));
};

const openApplyDefaultsModal = () => {
  showApplyDefaultsModal.value = true;
};

const confirmApplyDefaults = () => {
  applyAllThemeDefaults();
  showApplyDefaultsModal.value = false;
};

const openRevertModal = () => {
  showRevertModal.value = true;
};

const confirmRevert = () => {
  if (savedSelectedComponents.value && Object.keys(savedSelectedComponents.value).length > 0) {
    internalSelectedComponents.value = JSON.parse(JSON.stringify(savedSelectedComponents.value));
  }
  if (savedComponentSettings.value && Object.keys(savedComponentSettings.value).length > 0) {
    internalComponentSettings.value = JSON.parse(JSON.stringify(savedComponentSettings.value));
  }
  showRevertModal.value = false;
};

const applyAllThemeDefaults = () => {
  props.components.forEach((c) => {
    const selectedThemeId = internalSelectedComponents.value[c.id];
    internalComponentSettings.value[c.id] = getThemeComponentDefaults(c.slug, selectedThemeId);
  });
};

const resetComponentDefaults = (component) => {
  const selectedThemeId = internalSelectedComponents.value[component.id];
  const defaults = getThemeComponentDefaults(component.slug, selectedThemeId);
  internalComponentSettings.value[component.id] = { ...defaults };
};

// Initialize selected components mapping & settings
onMounted(() => {
  internalSelectedThemeId.value = props.selectedTheme ? Number(props.selectedTheme) : null;
  internalFontFamily.value = props.tenantSetting?.font_family || 'Plus Jakarta Sans';
  internalLayoutStructure.value = props.tenantSetting?.layout_structure || 'default';
  internalFaviconUrl.value = props.faviconPreviewUrl || '';

  if (props.tenantSetting?.header_config && typeof props.tenantSetting.header_config === 'object') {
    internalHeaderConfig.value = {
      ...internalHeaderConfig.value,
      ...props.tenantSetting.header_config,
    };
  }
  if (props.tenantSetting?.footer_config && typeof props.tenantSetting.footer_config === 'object') {
    internalFooterConfig.value = {
      ...internalFooterConfig.value,
      ...props.tenantSetting.footer_config,
    };
  }
  if (
    props.tenantSetting?.registration_form_config &&
    typeof props.tenantSetting.registration_form_config === 'object'
  ) {
    internalRegistrationConfig.value = {
      ...internalRegistrationConfig.value,
      ...props.tenantSetting.registration_form_config,
    };
  }
  if (
    props.tenantSetting?.theme_page_mappings &&
    typeof props.tenantSetting.theme_page_mappings === 'object'
  ) {
    internalPageMappings.value = {
      ...internalPageMappings.value,
      ...props.tenantSetting.theme_page_mappings,
    };
  }

  // First set defaults
  props.components.forEach((c) => {
    internalSelectedComponents.value[c.id] = null;
    expandedComponents.value[c.id] = false;

    const saved =
      props.componentSettings && !Array.isArray(props.componentSettings)
        ? props.componentSettings[c.id]
        : null;
    const defaults = getDefaultSettings(c.slug);

    internalComponentSettings.value[c.id] = {
      heading_text: saved?.heading_text ?? defaults.heading_text,
      subheading_text: saved?.subheading_text ?? defaults.subheading_text,
      button_text: saved?.button_text ?? defaults.button_text,
      secondary_button_text: saved?.secondary_button_text ?? defaults.secondary_button_text,
      search_placeholder: saved?.search_placeholder ?? defaults.search_placeholder,
      location_placeholder: saved?.location_placeholder ?? defaults.location_placeholder,
      copyright_text: saved?.copyright_text ?? defaults.copyright_text,
      is_visible: saved?.is_visible ?? defaults.is_visible ?? true,
      bg_color: saved?.bg_color ?? defaults.bg_color ?? '',
      text_color: saved?.text_color ?? defaults.text_color ?? '',
      heading_color: saved?.heading_color ?? defaults.heading_color ?? '',
      subheading_color: saved?.subheading_color ?? defaults.subheading_color ?? '',
      button_bg_color: saved?.button_bg_color ?? defaults.button_bg_color ?? '',
      button_text_color: saved?.button_text_color ?? defaults.button_text_color ?? '',
    };
  });

  // Then override theme selections from props
  if (props.selectedComponents && !Array.isArray(props.selectedComponents)) {
    for (const [componentId, themeId] of Object.entries(props.selectedComponents)) {
      internalSelectedComponents.value[componentId] = themeId;
    }
  }

  // Take initial snapshot for Revert functionality
  takeSnapshot();
});

// Apply to All function
const applyToAll = (themeId) => {
  internalSelectedThemeId.value = themeId;
  props.components.forEach((c) => {
    internalSelectedComponents.value[c.id] = themeId;
  });
};

const { isPending: isUploadingFavicon, mutate: uploadFavicon } = useMutation({
  mutationFn: async (file) => {
    const formData = new FormData();
    formData.append('favicon', file);
    const response = await api.post(props.faviconUploadUrl, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return response.data;
  },
  onSuccess: (data) => {
    if (data?.favicon_url) {
      internalFaviconUrl.value = data.favicon_url;
    }
  },
});

const onFaviconSelected = (event) => {
  const file = event.target?.files?.[0];
  if (file && props.faviconUploadUrl) {
    uploadFavicon(file);
  }
};

// TanStack Vue Query Mutation
const { isPending, isError, isSuccess, error, mutate, reset } = useMutation({
  mutationFn: async (payload) => {
    const response = await api.put(props.submitUrl, payload);
    return response.data;
  },
  onSuccess: () => {
    takeSnapshot();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    setTimeout(() => {
      reset();
    }, 5000);
  },
  onError: () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  },
});

// Actions
const dismissAlerts = () => {
  reset();
};

const savePreferences = () => {
  const componentsPayload = {};
  const settingsPayload = {};

  props.components.forEach((c) => {
    const themeId = internalSelectedComponents.value[c.id];
    if (themeId !== null && themeId !== undefined) {
      componentsPayload[c.id] = themeId;
    }
    if (internalComponentSettings.value[c.id]) {
      settingsPayload[c.id] = internalComponentSettings.value[c.id];
    }
  });

  mutate({
    theme_id: internalSelectedThemeId.value,
    primary_color: internalPrimaryColor.value,
    secondary_color: internalSecondaryColor.value,
    font_family: internalFontFamily.value,
    layout_structure: internalLayoutStructure.value,
    header_config: internalHeaderConfig.value,
    footer_config: internalFooterConfig.value,
    registration_form_config: internalRegistrationConfig.value,
    theme_page_mappings: internalPageMappings.value,
    components: componentsPayload,
    component_settings: settingsPayload,
  });
};
</script>
