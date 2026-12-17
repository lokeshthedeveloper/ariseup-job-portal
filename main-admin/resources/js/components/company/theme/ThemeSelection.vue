<template>
  <div class="theme-customizer w-full font-sans">
    <!-- Read-Only RBAC Notice -->
    <div
      v-if="!canEdit"
      class="bg-amber-50 border border-amber-200 text-amber-900 rounded-lg p-3.5 mb-4 text-sm flex items-center gap-2"
    >
      <svg
        class="w-4 h-4 text-amber-600 shrink-0"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
        />
      </svg>
      <span>
        You have view-only access to theme configuration. Ask your Company Admin for
        <strong>theme_branding.edit</strong> permission to save changes.
      </span>
    </div>

    <!-- Save Status Alerts -->
    <div
      v-if="isSuccess"
      class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 flex items-center justify-between mb-4 shadow-sm text-sm"
    >
      <div class="flex items-center gap-2">
        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
          />
        </svg>
        <span>Theme preferences saved and live portal cache cleared!</span>
      </div>
      <button
        type="button"
        class="border-0 bg-transparent text-emerald-600 hover:text-emerald-800 cursor-pointer"
        @click="dismissAlerts"
      >
        &times;
      </button>
    </div>

    <div
      v-if="isError"
      class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-3 flex items-center justify-between mb-4 shadow-sm text-sm"
    >
      <span>{{
        error?.response?.data?.message || 'Failed to save preferences. Please try again.'
      }}</span>
      <button
        type="button"
        class="border-0 bg-transparent text-red-600 hover:text-red-800 cursor-pointer"
        @click="dismissAlerts"
      >
        &times;
      </button>
    </div>

    <div
      v-if="faviconNotice"
      class="bg-slate-50 border border-slate-200 text-slate-800 rounded-lg p-3 flex items-center justify-between mb-4 text-sm"
    >
      <span>{{ faviconNotice }}</span>
      <button
        type="button"
        class="border-0 bg-transparent text-slate-500 hover:text-slate-800 cursor-pointer"
        @click="faviconNotice = ''"
      >
        &times;
      </button>
    </div>

    <form @submit.prevent="savePreferences">
      <!-- Accordion Toolbar -->
      <div
        class="bg-white rounded-xl border border-slate-200 shadow-xs px-4 py-3 mb-4 flex flex-wrap items-center justify-between gap-3"
      >
        <div class="flex flex-wrap items-center gap-2.5">
          <span class="text-xs font-semibold text-slate-600">
            Configure branding, layout themes, navigation, and live preview
          </span>
          <span
            class="text-[11px] font-mono font-semibold text-slate-600 bg-slate-100 border border-slate-200 px-2.5 py-0.5 rounded-md"
          >
            {{ companyHost }}
          </span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 transition cursor-pointer"
            @click="expandAllSections"
          >
            Expand All
          </button>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 transition cursor-pointer"
            @click="collapseAllSections"
          >
            Collapse All
          </button>
        </div>
      </div>

      <!-- Accordion 1: Portal Typography & Branding (Single Unified Accordion) -->
      <div
        class="bg-white rounded-xl border transition-all duration-200 overflow-hidden mb-4"
        :class="
          sectionAccordions.branding
            ? 'border-indigo-200 shadow-sm ring-1 ring-indigo-500/10'
            : 'border-slate-200 shadow-xs hover:border-slate-300'
        "
      >
        <div
          role="button"
          tabindex="0"
          :aria-expanded="sectionAccordions.branding ? 'true' : 'false'"
          class="w-full px-5 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 cursor-pointer select-none transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40"
          :class="
            sectionAccordions.branding
              ? 'bg-gradient-to-r from-indigo-50/50 via-white to-white'
              : 'bg-white hover:bg-slate-50/80'
          "
          @click="toggleSectionAccordion('branding')"
          @keydown.enter.prevent="toggleSectionAccordion('branding')"
          @keydown.space.prevent="toggleSectionAccordion('branding')"
        >
          <div class="flex items-start sm:items-center gap-3.5 min-w-0">
            <div
              class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 overflow-hidden transition-colors"
              :class="
                sectionAccordions.branding
                  ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                  : 'bg-indigo-50/70 border-indigo-100 text-indigo-600'
              "
            >
              <img
                v-if="internalLogoUrl || internalFaviconUrl"
                :src="internalLogoUrl || internalFaviconUrl"
                alt="Portal Brand"
                class="w-7 h-7 object-contain bg-white rounded-md p-0.5"
              />
              <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="1.8"
                  d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"
                />
              </svg>
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-[15px] font-bold text-slate-900 m-0">
                  Portal Typography &amp; Branding
                </h3>
                <span
                  class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200/80"
                >
                  {{ internalFontFamily }}
                </span>
              </div>
              <p class="text-xs text-slate-500 m-0 mt-0.5">
                Configure portal font family, brand colors, company logo, favicon, and home banner.
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <div
              class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-600"
            >
              <span
                class="w-3 h-3 rounded-full border border-black/15 shrink-0"
                :style="{ backgroundColor: internalPrimaryColor || '#3e3c44' }"
                :title="`Primary: ${internalPrimaryColor}`"
              />
              <span
                class="w-3 h-3 rounded-full border border-black/15 shrink-0"
                :style="{ backgroundColor: internalSecondaryColor || '#033291' }"
                :title="`Secondary: ${internalSecondaryColor}`"
              />
              <span v-if="faviconUploadUrl || logoUploadUrl" class="text-slate-600">
                Logo: {{ internalLogoUrl ? internalLogoSize : 'Default' }}
              </span>
              <span v-if="homeBannerUploadUrl" class="text-slate-400">&bull;</span>
              <span v-if="homeBannerUploadUrl" class="text-slate-600">
                {{ internalHomeBannerUrl ? 'Custom Banner' : activePatternLabel }}
              </span>
            </div>

            <span
              class="w-8 h-8 rounded-lg border flex items-center justify-center shrink-0 transition-all duration-200"
              :class="
                sectionAccordions.branding
                  ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                  : 'bg-slate-50 border-slate-200 text-slate-500'
              "
            >
              <svg
                class="w-4 h-4 transition-transform duration-200"
                :class="sectionAccordions.branding ? 'rotate-180' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M19 9l-7 7-7-7"
                />
              </svg>
            </span>
          </div>
        </div>

        <div
          v-show="sectionAccordions.branding"
          class="px-5 pb-5 pt-4 border-t border-slate-100 bg-slate-50/40 space-y-5"
        >
          <!-- Font Family & Brand Palette Card -->
          <div class="bg-white border border-slate-200/90 rounded-xl p-4 space-y-4 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div>
                <label for="font_family" class="block text-sm font-bold text-slate-800">
                  Portal Font Family
                </label>
                <span class="text-xs text-slate-500">
                  Applied across navigation, cards, body copy, and interactive controls on your
                  portal.
                </span>
              </div>

              <div class="flex flex-wrap items-center gap-3 shrink-0">
                <select
                  id="font_family"
                  v-model="internalFontFamily"
                  :disabled="!canEdit"
                  class="w-56 px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600 disabled:bg-slate-100"
                >
                  <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
                  <option value="Inter">Inter</option>
                  <option value="Poppins">Poppins</option>
                  <option value="Roboto">Roboto</option>
                  <option value="Merriweather">Merriweather</option>
                </select>
                <span
                  class="px-3 py-1.5 rounded-md bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700"
                  :style="{ fontFamily: `${internalFontFamily}, sans-serif` }"
                >
                  Aa Bb Cc &mdash; {{ internalFontFamily }}
                </span>
              </div>
            </div>

            <!-- Primary & Secondary Brand Colors -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
              <div
                class="bg-slate-50/80 border border-slate-200/80 rounded-lg p-3.5 flex items-center gap-4"
              >
                <div class="min-w-0 flex-1">
                  <label for="primary_color" class="block text-sm font-bold text-slate-800 mb-0.5">
                    Primary Color
                  </label>
                  <p class="text-xs text-slate-500 m-0">
                    Used for primary buttons, active tabs &amp; highlights
                  </p>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                  <input
                    v-model="internalPrimaryColor"
                    type="text"
                    :disabled="!canEdit"
                    class="w-24 text-xs font-mono text-slate-700 bg-white px-2.5 py-1.5 border border-slate-200 rounded-md"
                  />
                  <div
                    class="relative w-9 h-9 rounded-full overflow-hidden shadow-xs border-2 border-white ring-1 ring-slate-200 cursor-pointer shrink-0"
                  >
                    <input
                      id="primary_color"
                      v-model="internalPrimaryColor"
                      type="color"
                      :disabled="!canEdit"
                      class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0"
                    />
                  </div>
                </div>
              </div>

              <div
                class="bg-slate-50/80 border border-slate-200/80 rounded-lg p-3.5 flex items-center gap-4"
              >
                <div class="min-w-0 flex-1">
                  <label
                    for="secondary_color"
                    class="block text-sm font-bold text-slate-800 mb-0.5"
                  >
                    Secondary Color
                  </label>
                  <p class="text-xs text-slate-500 m-0">
                    Used for secondary buttons, badges &amp; accents
                  </p>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                  <input
                    v-model="internalSecondaryColor"
                    type="text"
                    :disabled="!canEdit"
                    class="w-24 text-xs font-mono text-slate-700 bg-white px-2.5 py-1.5 border border-slate-200 rounded-md"
                  />
                  <div
                    class="relative w-9 h-9 rounded-full overflow-hidden shadow-xs border-2 border-white ring-1 ring-slate-200 cursor-pointer shrink-0"
                  >
                    <input
                      id="secondary_color"
                      v-model="internalSecondaryColor"
                      type="color"
                      :disabled="!canEdit"
                      class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0"
                    />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Favicon & Company Logo Subsection -->
          <div
            v-if="faviconUploadUrl || logoUploadUrl"
            class="bg-white border border-slate-200/90 rounded-xl p-4 space-y-4 shadow-2xs"
          >
            <div
              class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100"
            >
              <div>
                <h4 class="text-sm font-bold text-slate-800 m-0">Favicon &amp; Company Logo</h4>
                <p class="text-xs text-slate-500 m-0 mt-0.5">
                  Browser tab favicon, header logo mark, and display size (Small / Medium / Large).
                </p>
              </div>
              <span
                class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-50 border border-slate-200 text-slate-600"
              >
                Favicon: {{ internalFaviconUrl ? 'Set' : 'Default' }} &bull; Logo:
                {{ internalLogoUrl ? internalLogoSize : 'Default' }}
              </span>
            </div>

            <!-- Favicon Upload & Remove -->
            <div
              v-if="faviconUploadUrl"
              class="bg-slate-50/80 border border-slate-200/80 rounded-lg p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
              <div class="flex items-center gap-3">
                <div
                  class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0"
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
                  <span class="text-xs text-slate-500">
                    PNG, ICO, or SVG (max 1MB) rendered in browser tabs.
                  </span>
                </div>
              </div>
              <div class="flex flex-wrap items-center gap-3">
                <input
                  type="file"
                  accept="image/png,image/x-icon,image/jpeg,image/svg+xml"
                  :disabled="!canEdit || isUploadingFavicon"
                  class="text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100"
                  @change="onFaviconSelected"
                />
                <button
                  v-if="internalFaviconUrl && faviconDeleteUrl && canEdit"
                  type="button"
                  :disabled="isDeletingFavicon"
                  class="px-3 py-1.5 rounded-md border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer"
                  @click="deleteFavicon()"
                >
                  {{ isDeletingFavicon ? 'Removing...' : 'Remove Favicon' }}
                </button>
                <span v-if="isUploadingFavicon" class="text-xs font-semibold text-indigo-600">
                  Uploading...
                </span>
              </div>
            </div>

            <!-- Company Logo Upload & Size (Small / Medium / Large) -->
            <div
              v-if="logoUploadUrl"
              class="bg-slate-50/80 border border-slate-200/80 rounded-lg p-3.5 space-y-4"
            >
              <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                  <div
                    class="min-w-16 h-16 px-3 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0"
                  >
                    <img
                      v-if="internalLogoUrl"
                      :src="internalLogoUrl"
                      :alt="companyName"
                      class="w-auto object-contain transition-all"
                      :class="
                        internalLogoSize === 'small'
                          ? 'h-7'
                          : internalLogoSize === 'large'
                            ? 'h-14'
                            : 'h-10'
                      "
                    />
                    <span v-else class="text-xs font-bold text-slate-400">LOGO</span>
                  </div>
                  <div>
                    <span class="block text-sm font-bold text-slate-800">
                      Company Logo &amp; Display Size
                    </span>
                    <span class="text-xs text-slate-500">
                      Upload your company mark (PNG, JPG, SVG, WEBP, max 2MB) and pick
                      header/company card scale.
                    </span>
                  </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                  <input
                    type="file"
                    accept="image/png,image/jpeg,image/gif,image/svg+xml,image/webp"
                    :disabled="!canEdit || isUploadingLogo"
                    class="text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100"
                    @change="onLogoSelected"
                  />
                  <button
                    v-if="internalLogoUrl && logoDeleteUrl && canEdit"
                    type="button"
                    :disabled="isDeletingLogo"
                    class="px-3 py-1.5 rounded-md border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer"
                    @click="deleteLogo()"
                  >
                    {{ isDeletingLogo ? 'Removing...' : 'Remove Logo' }}
                  </button>
                  <span v-if="isUploadingLogo" class="text-xs font-semibold text-indigo-600">
                    Uploading...
                  </span>
                </div>
              </div>

              <div
                class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200"
              >
                <div>
                  <span class="block text-xs font-bold text-slate-700">
                    Default Company Logo Size
                  </span>
                  <span class="text-[11px] text-slate-500">
                    Applies across navigation header, footer, and company branding sections.
                  </span>
                </div>
                <div class="inline-flex rounded-lg border border-slate-300 bg-slate-100/70 p-0.5">
                  <button
                    v-for="sizeOpt in logoSizeOptions"
                    :key="sizeOpt.value"
                    type="button"
                    :disabled="!canEdit"
                    class="border-0 px-3 py-1.5 text-xs font-semibold rounded-md transition cursor-pointer"
                    :class="
                      internalLogoSize === sizeOpt.value
                        ? 'bg-indigo-600 text-white shadow-xs'
                        : 'bg-transparent text-slate-600 hover:text-slate-900'
                    "
                    @click="internalLogoSize = sizeOpt.value"
                  >
                    {{ sizeOpt.label }}
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Home Banner Image & Primary/Secondary Color Pattern Fallback Subsection -->
          <div
            v-if="homeBannerUploadUrl"
            class="bg-white border border-slate-200/90 rounded-xl p-4 space-y-4 shadow-2xs"
          >
            <div
              class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100"
            >
              <div>
                <h4 class="text-sm font-bold text-slate-800 m-0">
                  Home Hero Banner Image &amp; Pattern Fallback
                </h4>
                <p class="text-xs text-slate-500 m-0 mt-0.5">
                  Upload a hero banner photo (max 4MB). When no image is uploaded, the selected
                  pattern uses your Primary &amp; Secondary colors automatically.
                </p>
              </div>
              <span
                class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-50 border border-slate-200 text-slate-600"
              >
                {{
                  internalHomeBannerUrl ? 'Custom Banner Image' : `Pattern: ${activePatternLabel}`
                }}
              </span>
            </div>

            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
              <div class="flex items-center gap-4">
                <div
                  class="w-28 h-16 rounded-lg border border-slate-300 overflow-hidden shrink-0 flex items-center justify-center"
                  :style="
                    internalHomeBannerUrl
                      ? {
                          backgroundImage: `url(${internalHomeBannerUrl})`,
                          backgroundSize: 'cover',
                          backgroundPosition: 'center',
                        }
                      : getPatternPreviewStyle(internalHomeBannerPattern)
                  "
                >
                  <span
                    v-if="!internalHomeBannerUrl"
                    class="px-1.5 py-0.5 rounded bg-black/40 text-[10px] font-bold text-white uppercase tracking-wider"
                  >
                    Pattern
                  </span>
                </div>
                <div>
                  <span class="block text-xs font-bold text-slate-700">Banner Upload</span>
                  <span class="text-xs text-slate-500">
                    Recommended wide 16:9 JPG, PNG, or WEBP image.
                  </span>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-3">
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp"
                  :disabled="!canEdit || isUploadingBanner"
                  class="text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100"
                  @change="onBannerSelected"
                />
                <button
                  v-if="internalHomeBannerUrl && homeBannerDeleteUrl && canEdit"
                  type="button"
                  :disabled="isDeletingBanner"
                  class="px-3 py-1.5 rounded-md border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer"
                  @click="deleteHomeBanner()"
                >
                  {{ isDeletingBanner ? 'Removing...' : 'Use Pattern Instead' }}
                </button>
                <span v-if="isUploadingBanner" class="text-xs font-semibold text-indigo-600">
                  Uploading...
                </span>
              </div>
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-2.5">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-slate-700">
                  Home Fallback Background Pattern (Primary + Secondary Colors)
                </span>
                <span
                  v-if="internalHomeBannerUrl"
                  class="text-[11px] font-medium text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded"
                >
                  Custom image active — remove image above to display pattern
                </span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <button
                  v-for="pat in homeBannerPatterns"
                  :key="pat.value"
                  type="button"
                  :disabled="!canEdit"
                  class="group text-left rounded-lg border p-2 transition cursor-pointer bg-white"
                  :class="
                    internalHomeBannerPattern === pat.value
                      ? 'border-indigo-600 ring-2 ring-indigo-600/20'
                      : 'border-slate-200 hover:border-slate-300'
                  "
                  @click="internalHomeBannerPattern = pat.value"
                >
                  <div
                    class="relative h-12 rounded-md mb-1.5 border border-slate-900/10 overflow-hidden"
                    :style="getPatternPreviewStyle(pat.value)"
                  >
                    <!-- Auto Floating Bubbles Preview -->
                    <template
                      v-if="pat.value === 'floating-bubbles' || pat.value === 'fluid-blobs'"
                    >
                      <span
                        class="swatch-bubble absolute bottom-0 left-[18%] w-3 h-3 rounded-full bg-white/75 border border-white"
                        style="--sb-dur: 4.2s; --sb-delay: 0s"
                      />
                      <span
                        class="swatch-bubble absolute bottom-0 left-[48%] w-2 h-2 rounded-full bg-white/80"
                        style="--sb-dur: 3.6s; --sb-delay: 1.1s"
                      />
                      <span
                        class="swatch-bubble absolute bottom-0 left-[74%] w-3.5 h-3.5 rounded-full bg-white/60 border border-white/70"
                        style="--sb-dur: 4.8s; --sb-delay: 0.5s"
                      />
                    </template>
                    <!-- Orbiting Bokeh Preview -->
                    <template v-else-if="pat.value === 'orbital-bokeh'">
                      <span
                        class="swatch-orbit absolute top-1.5 left-4 w-5 h-5 rounded-full blur-[1px] opacity-75"
                        :style="{ backgroundColor: internalPrimaryColor || '#2563eb' }"
                        style="--so-dur: 4.5s; --so-delay: 0s"
                      />
                      <span
                        class="swatch-orbit absolute bottom-1 right-6 w-6 h-6 rounded-full blur-[2px] opacity-75"
                        :style="{ backgroundColor: internalSecondaryColor || '#4f46e5' }"
                        style="--so-dur: 5.5s; --so-delay: 1.2s"
                      />
                    </template>
                    <!-- Interactive Mouse Hover Spotlight Swatch Preview -->
                    <template v-else-if="pat.value === 'hover-spotlight'">
                      <span
                        class="absolute -top-3 left-2 w-14 h-14 rounded-full blur-md opacity-70 transition-all duration-500 group-hover:translate-x-16 group-hover:scale-125"
                        :style="{ backgroundColor: internalPrimaryColor || '#2563eb' }"
                      />
                    </template>
                    <!-- Hover Parallax Swatch Preview -->
                    <template v-else-if="pat.value === 'parallax-waves'">
                      <span
                        class="absolute inset-x-0 bottom-0 h-3 rounded-t-[100%] opacity-60 transition-transform duration-500 group-hover:-translate-x-3"
                        :style="{ backgroundColor: internalPrimaryColor || '#2563eb' }"
                      />
                      <span
                        class="absolute inset-x-0 bottom-0 h-2 rounded-t-[100%] opacity-80 transition-transform duration-500 group-hover:translate-x-4"
                        :style="{ backgroundColor: internalSecondaryColor || '#4f46e5' }"
                      />
                    </template>
                    <!-- Rotating Spiral Swatch Highlight -->
                    <template v-else-if="pat.value === 'spiral-vortex'">
                      <span
                        class="swatch-spin absolute -right-4 -top-4 w-16 h-16 rounded-full border border-dashed opacity-70"
                        :style="{ borderColor: internalPrimaryColor || '#2563eb' }"
                      />
                    </template>
                    <!-- Interactive Spider Web Hover Glow -->
                    <template v-else-if="pat.value === 'spider-web'">
                      <span
                        class="absolute inset-0 opacity-0 group-hover:opacity-65 transition-opacity duration-300"
                        :style="{
                          backgroundImage: `radial-gradient(circle at 75% 40%, ${internalPrimaryColor || '#2563eb'}55 0%, transparent 65%)`,
                        }"
                      />
                    </template>
                  </div>
                  <div class="flex items-center justify-between gap-1">
                    <span class="block text-xs font-bold text-slate-800 truncate">{{
                      pat.label
                    }}</span>
                    <span
                      v-if="pat.badge"
                      class="px-1.5 py-0.5 rounded bg-indigo-50 text-[9px] font-bold text-indigo-700 shrink-0"
                    >
                      {{ pat.badge }}
                    </span>
                  </div>
                  <span class="block text-[10px] text-slate-500 truncate">{{ pat.desc }}</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Accordion 2: Component-Level Themes & Customize -->
      <div
        class="bg-white rounded-xl border transition-all duration-200 overflow-hidden mb-4"
        :class="
          sectionAccordions.theme
            ? 'border-indigo-200 shadow-sm ring-1 ring-indigo-500/10'
            : 'border-slate-200 shadow-xs hover:border-slate-300'
        "
      >
        <div
          role="button"
          tabindex="0"
          :aria-expanded="sectionAccordions.theme ? 'true' : 'false'"
          class="w-full px-5 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 cursor-pointer select-none transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40"
          :class="
            sectionAccordions.theme
              ? 'bg-gradient-to-r from-indigo-50/50 via-white to-white'
              : 'bg-white hover:bg-slate-50/80'
          "
          @click="toggleSectionAccordion('theme')"
          @keydown.enter.prevent="toggleSectionAccordion('theme')"
          @keydown.space.prevent="toggleSectionAccordion('theme')"
        >
          <div class="flex items-start sm:items-center gap-3.5 min-w-0">
            <div
              class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 transition-colors"
              :class="
                sectionAccordions.theme
                  ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                  : 'bg-indigo-50/70 border-indigo-100 text-indigo-600'
              "
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="1.8"
                  d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"
                />
              </svg>
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-[15px] font-bold text-slate-900 m-0">
                  Component Themes &amp; Customizations ({{ filteredComponents.length }} /
                  {{ components.length }})
                </h3>
                <span
                  class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/80"
                >
                  Base: {{ activeBaseThemeName }}
                </span>
              </div>
              <p class="text-xs text-slate-500 m-0 mt-0.5">
                Select independent layout themes, structural controls, copy, and colors per website
                component.
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2 shrink-0" @click.stop>
            <button
              type="button"
              :disabled="!canEdit"
              class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-xs transition-all cursor-pointer disabled:opacity-50"
              @click="openApplyDefaultsModal"
            >
              Apply Theme Defaults
            </button>

            <button
              type="button"
              :disabled="!canEdit"
              class="px-3 py-1.5 rounded-lg border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold text-xs transition-all cursor-pointer disabled:opacity-50"
              @click="openRevertModal"
            >
              Revert Changes
            </button>

            <button
              type="button"
              :aria-expanded="sectionAccordions.theme ? 'true' : 'false'"
              aria-label="Toggle Component Themes Accordion"
              class="w-8 h-8 rounded-lg border flex items-center justify-center transition-all duration-200 cursor-pointer"
              :class="
                sectionAccordions.theme
                  ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                  : 'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-500'
              "
              @click="toggleSectionAccordion('theme')"
            >
              <svg
                class="w-4 h-4 transition-transform duration-200"
                :class="sectionAccordions.theme ? 'rotate-180' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M19 9l-7 7-7-7"
                />
              </svg>
            </button>
          </div>
        </div>

        <div v-show="sectionAccordions.theme" class="px-5 pb-5 pt-4 border-t border-slate-100">
          <div class="mb-6 pb-5 border-b border-slate-100 space-y-4">
            <!-- Quick Apply Bar & Search Filter -->
            <div class="grid grid-cols-1 xl:grid-cols-[1fr_260px] gap-3 items-center">
              <div
                class="bg-slate-50/90 p-3 rounded-xl border border-slate-200/80 flex flex-wrap items-center gap-2"
              >
                <span class="text-xs font-bold text-slate-700 mr-1">Quick Apply Layout Theme:</span>
                <button
                  type="button"
                  :disabled="!canEdit"
                  class="px-3 py-1.5 rounded-md text-xs font-medium transition-all border cursor-pointer"
                  :class="
                    internalSelectedThemeId === null
                      ? 'bg-slate-800 text-white border-slate-800'
                      : 'bg-white text-slate-600 hover:bg-slate-100 border-slate-200'
                  "
                  @click="applyToAll(null)"
                >
                  None
                </button>
                <button
                  v-for="theme in themes"
                  :key="theme.id"
                  type="button"
                  :disabled="!canEdit"
                  class="px-3 py-1.5 rounded-md text-xs font-medium transition-all border cursor-pointer whitespace-nowrap"
                  :class="
                    internalSelectedThemeId === theme.id
                      ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs'
                      : 'bg-white text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 border-slate-200'
                  "
                  @click="applyToAll(theme.id)"
                >
                  {{ theme.name }}
                </button>
              </div>

              <input
                v-model="componentSearch"
                type="search"
                placeholder="Filter components by name or slug..."
                class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-600"
              />
            </div>
          </div>

          <!-- Individual Component List -->
          <div class="space-y-4">
            <div
              v-if="filteredComponents.length === 0"
              class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center"
            >
              <p class="text-sm font-semibold text-slate-700 m-0">
                No components match &ldquo;{{ componentSearch }}&rdquo;
              </p>
              <button
                type="button"
                class="mt-2 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-md hover:bg-indigo-100 cursor-pointer"
                @click="componentSearch = ''"
              >
                Clear Search
              </button>
            </div>

            <div
              v-for="component in filteredComponents"
              :key="component.id"
              class="rounded-xl border border-slate-200 bg-slate-50/70 overflow-hidden transition-all"
            >
              <div
                class="flex flex-col md:flex-row md:items-center justify-between p-3.5 bg-slate-50 hover:bg-slate-100/90 transition-colors gap-3"
              >
                <div class="flex items-center gap-3 w-64 shrink-0">
                  <div
                    class="w-9 h-9 rounded-lg bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0 text-xs font-bold text-indigo-600"
                  >
                    {{ component.name.slice(0, 2).toUpperCase() }}
                  </div>
                  <div class="flex flex-col min-w-0">
                    <span class="font-bold text-slate-800 text-[14px] leading-tight truncate">
                      {{ component.name }}
                    </span>
                    <span
                      class="text-[11px] font-mono text-slate-500 bg-slate-200/60 px-1.5 py-0.5 rounded w-fit mt-1"
                    >
                      {{ component.slug }}
                    </span>
                  </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 md:flex-1 md:justify-end">
                  <label class="cursor-pointer m-0 flex items-center">
                    <input
                      v-model="internalSelectedComponents[component.id]"
                      type="radio"
                      :name="'component_' + component.id"
                      :value="null"
                      :disabled="!canEdit"
                      class="sr-only"
                    />
                    <div
                      class="px-2.5 py-1.5 rounded-md text-xs font-medium transition-all"
                      :class="
                        internalSelectedComponents[component.id] === null
                          ? 'bg-slate-200 text-slate-900 ring-1 ring-slate-400'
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
                      v-model="internalSelectedComponents[component.id]"
                      type="radio"
                      :name="'component_' + component.id"
                      :value="theme.id"
                      :disabled="!canEdit"
                      class="sr-only"
                    />
                    <div
                      class="px-2.5 py-1.5 rounded-md text-xs font-medium transition-all whitespace-nowrap"
                      :class="
                        internalSelectedComponents[component.id] === theme.id
                          ? 'bg-indigo-600 text-white shadow-sm ring-1 ring-indigo-700'
                          : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200'
                      "
                    >
                      {{ theme.name }}
                    </div>
                  </label>

                  <button
                    type="button"
                    class="ml-2 px-3.5 py-1.5 rounded-lg border transition-all flex items-center gap-1.5 text-xs font-bold cursor-pointer"
                    :class="
                      expandedComponents[component.id]
                        ? 'bg-indigo-600 border-indigo-600 text-white shadow-sm'
                        : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100'
                    "
                    @click="toggleAccordion(component.id)"
                  >
                    <span>Customize</span>
                    <svg
                      class="w-3.5 h-3.5 transition-transform duration-200"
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
                      />
                    </svg>
                  </button>
                </div>
              </div>

              <!-- Accordion Customization Panel -->
              <div
                v-if="expandedComponents[component.id]"
                class="border-t border-slate-200 bg-white p-6 space-y-6"
              >
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                  <span
                    class="text-xs font-bold uppercase tracking-wider text-indigo-800 bg-indigo-50 px-3 py-1 rounded-lg border border-indigo-200"
                  >
                    Custom Options: {{ component.name }}
                  </span>
                  <button
                    type="button"
                    :disabled="!canEdit"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-indigo-50 text-xs font-bold text-slate-700 cursor-pointer disabled:opacity-50"
                    @click="resetComponentDefaults(component)"
                  >
                    Reset Component Defaults
                  </button>
                </div>

                <!-- Visibility & Content Copy -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div
                    class="col-span-1 md:col-span-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200 flex items-center justify-between"
                  >
                    <div>
                      <label class="block text-sm font-bold text-slate-800"
                        >Visible on Portal</label
                      >
                      <p class="text-xs text-slate-500 m-0">
                        Show or hide this section on the public company website.
                      </p>
                    </div>
                    <input
                      v-model="internalComponentSettings[component.id].is_visible"
                      type="checkbox"
                      :disabled="!canEdit"
                      class="h-5 w-5 rounded border-slate-300 text-indigo-600 cursor-pointer"
                    />
                  </div>

                  <div v-if="getComponentSchema(component.slug).has_heading">
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                      {{ getComponentSchema(component.slug).heading_label || 'Heading Text' }}
                    </label>
                    <input
                      v-model="internalComponentSettings[component.id].heading_text"
                      type="text"
                      :disabled="!canEdit"
                      class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    />
                  </div>

                  <div v-if="getComponentSchema(component.slug).has_subheading">
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                      {{ getComponentSchema(component.slug).subheading_label || 'Subheading Text' }}
                    </label>
                    <input
                      v-model="internalComponentSettings[component.id].subheading_text"
                      type="text"
                      :disabled="!canEdit"
                      class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    />
                  </div>

                  <div v-if="getComponentSchema(component.slug).has_button">
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                      {{ getComponentSchema(component.slug).button_label || 'Button Text' }}
                    </label>
                    <input
                      v-model="internalComponentSettings[component.id].button_text"
                      type="text"
                      :disabled="!canEdit"
                      class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    />
                  </div>

                  <div v-if="getComponentSchema(component.slug).has_secondary_button">
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                      {{
                        getComponentSchema(component.slug).secondary_button_label ||
                        'Secondary Button Text'
                      }}
                    </label>
                    <input
                      v-model="internalComponentSettings[component.id].secondary_button_text"
                      type="text"
                      :disabled="!canEdit"
                      class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    />
                  </div>

                  <template v-if="getComponentSchema(component.slug).has_search_inputs">
                    <div>
                      <label class="block text-xs font-bold text-slate-700 mb-1"
                        >Search Keyword Placeholder</label
                      >
                      <input
                        v-model="internalComponentSettings[component.id].search_placeholder"
                        type="text"
                        :disabled="!canEdit"
                        class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                      />
                    </div>
                    <div>
                      <label class="block text-xs font-bold text-slate-700 mb-1"
                        >Location Placeholder</label
                      >
                      <input
                        v-model="internalComponentSettings[component.id].location_placeholder"
                        type="text"
                        :disabled="!canEdit"
                        class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                      />
                    </div>
                  </template>

                  <div
                    v-if="getComponentSchema(component.slug).has_copyright"
                    class="md:col-span-2"
                  >
                    <label class="block text-xs font-bold text-slate-700 mb-1"
                      >Copyright Line Text</label
                    >
                    <input
                      v-model="internalComponentSettings[component.id].copyright_text"
                      type="text"
                      :disabled="!canEdit"
                      class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    />
                  </div>
                </div>

                <!-- Component-Specific Layout & Structure Controls -->
                <div class="pt-3 border-t border-slate-100">
                  <span
                    class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-3"
                  >
                    Layout &amp; Structure Controls
                  </span>
                  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div
                      v-for="ctrl in getStructuralControls(component.slug)"
                      :key="ctrl.key"
                      class="bg-slate-50/90 p-3 rounded-xl border border-slate-200/80"
                    >
                      <div v-if="ctrl.type === 'visibility_toggle'" class="space-y-2">
                        <span class="block text-xs font-bold text-slate-700">{{ ctrl.label }}</span>
                        <div class="grid grid-cols-3 gap-1 bg-slate-200/70 p-1 rounded-lg">
                          <button
                            v-for="modeOpt in [
                              { value: 'auto', label: 'Auto' },
                              { value: 'show', label: 'Show' },
                              { value: 'hide', label: 'Hide' },
                            ]"
                            :key="modeOpt.value"
                            type="button"
                            :disabled="!canEdit"
                            class="border-0 py-1 text-[11px] font-bold rounded-md transition cursor-pointer disabled:opacity-50"
                            :class="
                              (internalComponentSettings[component.id][ctrl.key] || 'auto') ===
                              modeOpt.value
                                ? modeOpt.value === 'hide'
                                  ? 'bg-rose-600 text-white shadow-xs'
                                  : modeOpt.value === 'show'
                                    ? 'bg-emerald-600 text-white shadow-xs'
                                    : 'bg-white text-slate-900 shadow-xs'
                                : 'text-slate-600 hover:text-slate-900'
                            "
                            @click="
                              internalComponentSettings[component.id][ctrl.key] = modeOpt.value
                            "
                          >
                            {{ modeOpt.label }}
                          </button>
                        </div>
                      </div>
                      <label
                        v-else-if="ctrl.type === 'checkbox'"
                        class="flex items-center justify-between gap-2 text-xs font-bold text-slate-700 cursor-pointer h-full"
                      >
                        <span>{{ ctrl.label }}</span>
                        <input
                          v-model="internalComponentSettings[component.id][ctrl.key]"
                          type="checkbox"
                          :disabled="!canEdit"
                          class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                        />
                      </label>
                      <div v-else-if="ctrl.type === 'number'">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                          {{ ctrl.label }}
                        </label>
                        <input
                          v-model.number="internalComponentSettings[component.id][ctrl.key]"
                          type="number"
                          :min="ctrl.min ?? 1"
                          :max="ctrl.max ?? 24"
                          :disabled="!canEdit"
                          class="w-full px-2.5 py-1.5 text-xs font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                        />
                      </div>
                      <div v-else>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                          {{ ctrl.label }}
                        </label>
                        <select
                          v-model="internalComponentSettings[component.id][ctrl.key]"
                          :disabled="!canEdit"
                          class="w-full px-2.5 py-1.5 text-xs font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-600"
                        >
                          <option
                            v-for="opt in ctrl.options"
                            :key="String(opt.value)"
                            :value="opt.value"
                          >
                            {{ opt.label }}
                          </option>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Optional Color Overrides (Empty = Theme Native Palette) -->
                <div class="pt-3 border-t border-slate-100">
                  <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                      Color Overrides (Optional — leave blank to keep theme palette)
                    </span>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                    <div
                      v-for="colorField in activeColorFields(component.slug)"
                      :key="colorField.key"
                      class="bg-slate-50 p-3 rounded-xl border border-slate-200"
                    >
                      <div class="flex items-center justify-between mb-1 gap-1.5">
                        <label class="text-xs font-bold text-slate-700">{{
                          colorField.label
                        }}</label>
                        <div class="flex items-center gap-1.5">
                          <button
                            v-if="
                              component.slug === 'header' &&
                              colorField.key === 'bg_color' &&
                              canEdit
                            "
                            type="button"
                            class="text-[11px] font-semibold px-1.5 py-0.5 rounded border transition cursor-pointer"
                            :class="
                              String(internalComponentSettings[component.id][colorField.key] || '')
                                .trim()
                                .toLowerCase() === 'transparent'
                                ? 'bg-indigo-600 text-white border-indigo-600'
                                : 'bg-white text-indigo-700 border-indigo-200 hover:bg-indigo-50'
                            "
                            @click="
                              internalComponentSettings[component.id][colorField.key] =
                                String(
                                  internalComponentSettings[component.id][colorField.key] || '',
                                )
                                  .trim()
                                  .toLowerCase() === 'transparent'
                                  ? ''
                                  : 'transparent'
                            "
                          >
                            Transparent
                          </button>
                          <button
                            v-if="
                              internalComponentSettings[component.id][colorField.key] && canEdit
                            "
                            type="button"
                            class="border-0 bg-transparent text-[11px] text-rose-600 hover:underline cursor-pointer"
                            @click="internalComponentSettings[component.id][colorField.key] = ''"
                          >
                            Clear
                          </button>
                        </div>
                      </div>
                      <div class="flex items-center gap-2">
                        <input
                          v-model="internalComponentSettings[component.id][colorField.key]"
                          type="text"
                          placeholder="Auto"
                          :disabled="!canEdit"
                          class="w-full px-2 py-1 text-xs font-mono text-slate-900 bg-white border border-slate-300 rounded"
                        />
                        <div
                          class="relative w-7 h-7 rounded border border-slate-300 shrink-0 overflow-hidden"
                        >
                          <input
                            type="color"
                            :disabled="!canEdit"
                            :value="
                              getColorPickerValue(
                                internalComponentSettings[component.id][colorField.key],
                                colorField.fallback,
                              )
                            "
                            class="absolute -top-2 -left-2 w-12 h-12 cursor-pointer border-0 p-0"
                            @input="
                              internalComponentSettings[component.id][colorField.key] =
                                $event.target.value
                            "
                          />
                        </div>
                      </div>
                      <p
                        v-if="
                          component.slug === 'header' &&
                          colorField.key === 'bg_color' &&
                          String(internalComponentSettings[component.id][colorField.key] || '')
                            .trim()
                            .toLowerCase() === 'transparent'
                        "
                        class="mt-1 text-[10px] font-medium text-indigo-700"
                      >
                        Uses Hero Section background color
                      </p>
                    </div>
                  </div>
                </div>

                <div
                  v-if="canEdit"
                  class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-3"
                >
                  <button
                    type="submit"
                    :disabled="isPending"
                    class="border-0 px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-xs cursor-pointer disabled:opacity-60"
                  >
                    {{ isPending ? 'Saving...' : 'Save Changes' }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Accordion 3: Header, Footer, Forms & Page Mappings Configuration -->
      <div
        class="bg-white rounded-xl border transition-all duration-200 overflow-hidden mb-4"
        :class="
          sectionAccordions.navigationMappings
            ? 'border-indigo-200 shadow-sm ring-1 ring-indigo-500/10'
            : 'border-slate-200 shadow-xs hover:border-slate-300'
        "
      >
        <div
          role="button"
          tabindex="0"
          :aria-expanded="sectionAccordions.navigationMappings ? 'true' : 'false'"
          class="w-full px-5 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 cursor-pointer select-none transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40"
          :class="
            sectionAccordions.navigationMappings
              ? 'bg-gradient-to-r from-indigo-50/50 via-white to-white'
              : 'bg-white hover:bg-slate-50/80'
          "
          @click="toggleSectionAccordion('navigationMappings')"
          @keydown.enter.prevent="toggleSectionAccordion('navigationMappings')"
          @keydown.space.prevent="toggleSectionAccordion('navigationMappings')"
        >
          <div class="flex items-start sm:items-center gap-3.5 min-w-0">
            <div
              class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 transition-colors"
              :class="
                sectionAccordions.navigationMappings
                  ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                  : 'bg-indigo-50/70 border-indigo-100 text-indigo-600'
              "
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="1.8"
                  d="M4 6h16M4 12h10M4 18h16"
                />
              </svg>
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-[15px] font-bold text-slate-900 m-0">
                  Header, Footer, Registration Form &amp; Page Mappings
                </h3>
              </div>
              <p class="text-xs text-slate-500 m-0 mt-0.5">
                Control navigation visibility, registration form fields, and template styles for
                portal pages.
              </p>
            </div>
          </div>

          <div class="flex items-center gap-2.5 shrink-0">
            <span
              class="px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-50 border border-slate-200/80 text-slate-600"
            >
              Sticky: {{ internalHeaderConfig.sticky_header ? 'On' : 'Off' }} &bull;
              {{ pageMappingKeys.length }} Page Layouts
            </span>
            <span
              class="w-8 h-8 rounded-lg border flex items-center justify-center shrink-0 transition-all duration-200"
              :class="
                sectionAccordions.navigationMappings
                  ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                  : 'bg-slate-50 border-slate-200 text-slate-500'
              "
            >
              <svg
                class="w-4 h-4 transition-transform duration-200"
                :class="sectionAccordions.navigationMappings ? 'rotate-180' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M19 9l-7 7-7-7"
                />
              </svg>
            </span>
          </div>
        </div>

        <div
          v-show="sectionAccordions.navigationMappings"
          class="px-5 pb-5 pt-4 border-t border-slate-100 space-y-6"
        >
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 space-y-3">
              <h4 class="text-sm font-bold text-slate-800 m-0">Navigation &amp; Header Options</h4>
              <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input
                  v-model="internalHeaderConfig.show_employer_menu"
                  type="checkbox"
                  :disabled="!canEdit"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Show Employer Portal Menu in Header</span>
              </label>
              <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input
                  v-model="internalHeaderConfig.show_referral_menu"
                  type="checkbox"
                  :disabled="!canEdit"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Show Referral Partner Links</span>
              </label>
              <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input
                  v-model="internalHeaderConfig.sticky_header"
                  type="checkbox"
                  :disabled="!canEdit"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Enable Sticky Top Header</span>
              </label>
              <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1"
                  >Custom Footer Tagline</label
                >
                <input
                  v-model="internalFooterConfig.tagline"
                  type="text"
                  :disabled="!canEdit"
                  placeholder="Connecting talent with trusted employers"
                  class="w-full px-3 py-1.5 text-sm bg-white border border-slate-300 rounded-md"
                />
              </div>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 space-y-3">
              <div class="flex items-center justify-between gap-2">
                <h4 class="text-sm font-bold text-slate-800 m-0">
                  Candidate &amp; Employer Registration Form Options
                </h4>
                <span v-if="!canManageForms" class="text-[11px] font-semibold text-amber-700">
                  Requires manage_forms
                </span>
              </div>
              <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input
                  v-model="internalRegistrationConfig.show_profile_label"
                  type="checkbox"
                  :disabled="!canEdit || !canManageForms"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Allow Candidate Profile Role Label during Signup</span>
              </label>
              <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input
                  v-model="internalRegistrationConfig.show_social_login"
                  type="checkbox"
                  :disabled="!canEdit || !canManageForms"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Display Social Sign-In Buttons</span>
              </label>
              <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                  Custom Registration Consent Note
                </label>
                <input
                  v-model="internalRegistrationConfig.consent_note"
                  type="text"
                  :disabled="!canEdit || !canManageForms"
                  placeholder="Optional custom notice shown on signup form"
                  class="w-full px-3 py-1.5 text-sm bg-white border border-slate-300 rounded-md disabled:bg-slate-100"
                />
              </div>
            </div>
          </div>

          <div class="border-t border-slate-100 pt-4">
            <h4 class="text-sm font-bold text-slate-800 mb-3">Module Page Layout Styles</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <div v-for="pageKey in pageMappingKeys" :key="pageKey.key">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{
                  pageKey.label
                }}</label>
                <select
                  v-model="internalPageMappings[pageKey.key]"
                  :disabled="!canEdit"
                  class="w-full px-2.5 py-1.5 text-sm bg-white border border-slate-300 rounded-md"
                >
                  <option value="standard">Standard Layout</option>
                  <option value="cards">Grid Cards</option>
                  <option value="list">List Rows</option>
                  <option value="compact">Compact Split View</option>
                  <option value="minimal">Clean Minimal</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Accordion 4: Live Responsive Preview Panel -->
      <div
        v-if="previewTokenUrl"
        class="bg-white rounded-xl border transition-all duration-200 overflow-hidden mb-6"
        :class="
          sectionAccordions.preview
            ? 'border-indigo-200 shadow-sm ring-1 ring-indigo-500/10'
            : 'border-slate-200 shadow-xs hover:border-slate-300'
        "
      >
        <div
          role="button"
          tabindex="0"
          :aria-expanded="sectionAccordions.preview ? 'true' : 'false'"
          class="w-full px-5 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 cursor-pointer select-none transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40"
          :class="
            sectionAccordions.preview
              ? 'bg-gradient-to-r from-indigo-50/50 via-white to-white'
              : 'bg-white hover:bg-slate-50/80'
          "
          @click="toggleSectionAccordion('preview')"
          @keydown.enter.prevent="toggleSectionAccordion('preview')"
          @keydown.space.prevent="toggleSectionAccordion('preview')"
        >
          <div class="flex items-start sm:items-center gap-3.5 min-w-0">
            <div
              class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 transition-colors relative"
              :class="
                sectionAccordions.preview
                  ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                  : 'bg-emerald-50/80 border-emerald-200/80 text-emerald-600'
              "
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="1.8"
                  d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                />
              </svg>
              <span
                class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white"
              />
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-[15px] font-bold text-slate-900 m-0">
                  Live Responsive Website Preview
                </h3>
                <span
                  class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200/80 text-[11px] font-semibold text-slate-600 capitalize"
                >
                  {{ previewViewport }}
                </span>
              </div>
              <p class="text-xs text-slate-500 m-0 mt-0.5">
                Renders your actual Nuxt 3 tenant website in real time as you adjust themes, colors,
                or component options.
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2 shrink-0" @click.stop>
            <!-- Page Switcher -->
            <select
              v-model="previewRoute"
              class="px-3 py-1.5 text-xs font-semibold bg-slate-50 border border-slate-300 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-600"
              @change="navigatePreviewRoute"
            >
              <option v-for="rt in previewRouteOptions" :key="rt.path" :value="rt.path">
                {{ rt.label }}
              </option>
            </select>

            <!-- Viewport Toggle -->
            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5">
              <button
                type="button"
                class="border-0 px-3 py-1 text-xs font-semibold rounded-md transition cursor-pointer"
                :class="
                  previewViewport === 'desktop'
                    ? 'bg-white text-indigo-700 shadow-xs'
                    : 'bg-transparent text-slate-600 hover:text-slate-900'
                "
                @click="previewViewport = 'desktop'"
              >
                Desktop
              </button>
              <button
                type="button"
                class="border-0 px-3 py-1 text-xs font-semibold rounded-md transition cursor-pointer"
                :class="
                  previewViewport === 'tablet'
                    ? 'bg-white text-indigo-700 shadow-xs'
                    : 'bg-transparent text-slate-600 hover:text-slate-900'
                "
                @click="previewViewport = 'tablet'"
              >
                Tablet
              </button>
              <button
                type="button"
                class="border-0 px-3 py-1 text-xs font-semibold rounded-md transition cursor-pointer"
                :class="
                  previewViewport === 'mobile'
                    ? 'bg-white text-indigo-700 shadow-xs'
                    : 'bg-transparent text-slate-600 hover:text-slate-900'
                "
                @click="previewViewport = 'mobile'"
              >
                Mobile
              </button>
            </div>

            <button
              type="button"
              :disabled="isGeneratingPreview"
              class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100 cursor-pointer"
              @click="refreshLivePreview()"
            >
              {{ isGeneratingPreview ? 'Syncing...' : 'Refresh Preview' }}
            </button>

            <a
              v-if="previewIframeSrc"
              :href="previewIframeSrc"
              target="_blank"
              rel="noopener noreferrer"
              class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50"
            >
              Open Tab &nearr;
            </a>

            <button
              type="button"
              :aria-expanded="sectionAccordions.preview ? 'true' : 'false'"
              aria-label="Toggle Live Preview Accordion"
              class="w-8 h-8 rounded-lg border flex items-center justify-center transition-all duration-200 cursor-pointer"
              :class="
                sectionAccordions.preview
                  ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                  : 'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-500'
              "
              @click="toggleSectionAccordion('preview')"
            >
              <svg
                class="w-4 h-4 transition-transform duration-200"
                :class="sectionAccordions.preview ? 'rotate-180' : ''"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M19 9l-7 7-7-7"
                />
              </svg>
            </button>
          </div>
        </div>

        <div
          v-show="sectionAccordions.preview"
          class="bg-slate-100 border-t border-slate-200 p-4 overflow-x-auto"
        >
          <div
            v-if="previewError"
            class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3 mb-3"
          >
            {{ previewError }}
          </div>
          <div
            v-if="previewIframeSrc"
            class="mx-auto bg-white rounded-xl border border-slate-300 shadow-md overflow-hidden transition-all duration-300"
            :class="previewFrameWidthClass"
          >
            <iframe
              ref="previewIframeRef"
              :src="previewIframeSrc"
              title="Live Website Theme Preview"
              class="w-full h-[540px] border-0 bg-white"
              @load="pushPreviewDraft"
            />
          </div>
          <div v-else class="py-16 text-center text-sm text-slate-500">
            Click <strong>Refresh Preview</strong> to render your live website draft.
          </div>
        </div>
      </div>

      <!-- Bottom Save Bar -->
      <div v-if="canEdit" class="flex justify-end mb-8">
        <button
          type="submit"
          :disabled="isPending"
          class="border-0 inline-flex items-center justify-center px-6 py-2.5 text-sm font-semibold text-white transition-all bg-indigo-600 rounded-lg shadow-sm hover:bg-indigo-700 cursor-pointer disabled:opacity-60"
        >
          {{ isPending ? 'Saving Configuration...' : 'Save Configuration' }}
        </button>
      </div>

      <!-- Apply Defaults Modal -->
      <div
        v-if="showApplyDefaultsModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
        @click.self="showApplyDefaultsModal = false"
      >
        <div
          class="bg-white rounded-2xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden"
        >
          <div class="p-6 pb-4 border-b border-slate-100">
            <h3 class="text-lg font-bold text-slate-900 m-0">Apply Theme Defaults?</h3>
            <p class="text-sm text-slate-500 m-0 mt-1">
              Populates recommended text copy and structural defaults across all components while
              clearing conflicting manual color overrides.
            </p>
          </div>
          <div class="px-6 py-4 bg-slate-50 flex items-center justify-end gap-3">
            <button
              type="button"
              class="px-4 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg cursor-pointer"
              @click="showApplyDefaultsModal = false"
            >
              Cancel
            </button>
            <button
              type="button"
              class="border-0 px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 cursor-pointer"
              @click="confirmApplyDefaults"
            >
              Apply Defaults
            </button>
          </div>
        </div>
      </div>

      <!-- Revert Modal -->
      <div
        v-if="showRevertModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
        @click.self="showRevertModal = false"
      >
        <div
          class="bg-white rounded-2xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden"
        >
          <div class="p-6 pb-4 border-b border-slate-100">
            <h3 class="text-lg font-bold text-slate-900 m-0">Revert Unsaved Changes?</h3>
            <p class="text-sm text-slate-500 m-0 mt-1">
              Restores base theme, brand colors, component themes, and custom options to your last
              saved configuration.
            </p>
          </div>
          <div class="px-6 py-4 bg-slate-50 flex items-center justify-end gap-3">
            <button
              type="button"
              class="px-4 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg cursor-pointer"
              @click="showRevertModal = false"
            >
              Cancel
            </button>
            <button
              type="button"
              class="border-0 px-4 py-2 text-sm font-semibold text-white bg-amber-600 rounded-lg hover:bg-amber-700 cursor-pointer"
              @click="confirmRevert"
            >
              Confirm Revert
            </button>
          </div>
        </div>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useMutation } from '@tanstack/vue-query';
import api from '../../../utils/api';
import {
  HOME_BANNER_PATTERNS,
  LOGO_SIZE_OPTIONS,
  getComponentSchema,
  getDefaultSettings,
  getStructuralControls,
  pageMappingKeys,
  previewRouteOptions,
} from './themeSchemaConfig';

const props = defineProps({
  themes: { type: Array, required: false, default: () => [] },
  components: { type: Array, required: false, default: () => [] },
  selectedTheme: { type: [Number, String], default: null },
  selectedComponents: { type: [Array, Object], default: () => ({}) },
  componentSettings: { type: [Array, Object], default: () => ({}) },
  primaryColor: { type: String, default: '#2563eb' },
  secondaryColor: { type: String, default: '#4f46e5' },
  tenantSetting: { type: Object, default: () => ({}) },
  canEdit: { type: Boolean, default: true },
  canManageForms: { type: Boolean, default: true },
  faviconPreviewUrl: { type: String, default: '' },
  faviconUploadUrl: { type: String, default: '' },
  faviconDeleteUrl: { type: String, default: '' },
  logoPreviewUrl: { type: String, default: '' },
  logoUploadUrl: { type: String, default: '' },
  logoDeleteUrl: { type: String, default: '' },
  homeBannerPreviewUrl: { type: String, default: '' },
  homeBannerUploadUrl: { type: String, default: '' },
  homeBannerDeleteUrl: { type: String, default: '' },
  previewBaseUrl: { type: String, default: 'http://localhost' },
  previewTokenUrl: { type: String, default: '' },
  companyHost: { type: String, default: 'localhost' },
  companyName: { type: String, default: 'Company Portal' },
  submitUrl: { type: String, required: true },
});

const logoSizeOptions = LOGO_SIZE_OPTIONS;
const homeBannerPatterns = HOME_BANNER_PATTERNS;

const internalSelectedComponents = ref({});
const internalComponentSettings = ref({});
const expandedComponents = ref({});
const componentSearch = ref('');

const internalPrimaryColor = ref(props.primaryColor || '#2563eb');
const internalSecondaryColor = ref(props.secondaryColor || '#4f46e5');
const internalSelectedThemeId = ref(null);
const internalFontFamily = ref('Plus Jakarta Sans');
const internalLayoutStructure = ref('default');
const internalFaviconUrl = ref('');
const internalLogoUrl = ref('');
const internalLogoSize = ref('medium');
const internalHomeBannerUrl = ref('');
const internalHomeBannerPattern = ref('auto');
const faviconNotice = ref('');

const buildSvgWaveUrl = (svg) => `url("data:image/svg+xml;utf8,${encodeURIComponent(svg)}")`;

const getPatternPreviewStyle = (patternKey) => {
  const p = internalPrimaryColor.value || '#2563eb';
  const s = internalSecondaryColor.value || '#4f46e5';

  switch (patternKey) {
    case 'silk-sweep':
    case 'geometric-grid':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M230 0 C252 38 220 70 165 96 L192 96 C246 70 274 38 254 0 Z" fill="${p}" opacity="0.22"/><path d="M256 0 C276 38 248 70 202 96 L224 96 C268 70 294 38 274 0 Z" fill="${s}" opacity="0.58"/><path d="M278 0 C296 38 274 70 238 96" fill="none" stroke="${p}" stroke-width="1.4" opacity="0.85"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'layered-ocean':
    case 'diagonal-stripes':
      return {
        backgroundColor: '#eff6ff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 58 C60 44 114 70 176 56 C236 42 282 64 320 52 L320 96 L0 96 Z" fill="${p}" opacity="0.16"/><path d="M0 70 C65 82 122 56 188 68 C246 80 286 58 320 66 L320 96 L0 96 Z" fill="${s}" opacity="0.34"/><path d="M0 82 C72 68 134 90 202 78 C256 68 292 84 320 76 L320 96 L0 96 Z" fill="${p}" opacity="0.65"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'dual-crest':
    case 'dot-matrix':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 0 L150 0 C104 20 54 14 0 28 Z" fill="${p}" opacity="0.72"/><path d="M0 0 L108 0 C72 14 38 10 0 18 Z" fill="${s}" opacity="0.55"/><path d="M168 96 L320 96 L320 66 C268 82 218 78 168 96 Z" fill="${s}" opacity="0.72"/><path d="M214 96 L320 96 L320 78 C280 86 246 88 214 96 Z" fill="${p}" opacity="0.82"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'auroral-ribbons':
    case 'tidal-lines':
    case 'topographic-waves':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 82 C100 32 215 72 320 18 L320 28 C215 82 100 42 0 92 Z" fill="${p}" opacity="0.55"/><path d="M0 24 C108 68 212 28 320 78 L320 86 C212 36 108 76 0 32 Z" fill="${s}" opacity="0.45"/><path d="M0 58 C110 38 210 66 320 44" fill="none" stroke="${p}" stroke-width="1.2" opacity="0.6"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'pearl-crest':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 0 L84 0 C60 32 60 64 84 96 L0 96 Z" fill="${p}" opacity="0.78"/><path d="M0 0 L56 0 C38 32 38 64 56 96 L0 96 Z" fill="${s}" opacity="0.72"/><path d="M98 0 C74 32 74 64 98 96" fill="none" stroke="${p}" stroke-width="1.2" opacity="0.4"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'floating-bubbles':
      return {
        backgroundImage: `linear-gradient(135deg, ${p} 0%, ${s} 100%)`,
      };
    case 'fluid-blobs':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 70 C54 46 108 82 166 56 C220 32 270 68 320 48 L320 96 L0 96 Z" fill="${p}" opacity="0.6"/><path d="M0 82 C70 60 142 90 218 70 C266 58 294 74 320 66 L320 96 L0 96 Z" fill="${s}" opacity="0.72"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'spiral-vortex':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><g fill="none" transform="translate(220 48)"><path d="M0 0 C8 -8 18 0 14 12 C9 25 -12 24 -22 10 C-34 -8 -18 -34 6 -34 C34 -34 48 -4 38 24 C26 52 -16 56 -44 36 C-72 15 -68 -36 -30 -54" stroke="${p}" stroke-width="1.4" opacity="0.78"/><path d="M-4 2 C2 -4 10 2 6 9 C2 16 -8 15 -14 5 C-22 -8 -8 -24 8 -22 C24 -20 34 2 24 18" stroke="${s}" stroke-width="1.2" opacity="0.65"/></g></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'thin-flow':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><g fill="none"><path d="M0 68 C78 44 152 84 236 52 C272 38 298 44 320 34" stroke="${p}" stroke-width="1.4" opacity="0.82"/><path d="M0 75 C82 54 156 88 240 58 C275 46 300 50 320 42" stroke="${s}" stroke-width="1.2" opacity="0.65"/><path d="M0 82 C88 62 162 92 244 65 C278 54 302 58 320 50" stroke="${p}" stroke-width="0.9" opacity="0.45"/><path d="M0 89 C95 72 170 96 250 72 C282 62 304 66 320 59" stroke="${s}" stroke-width="0.8" opacity="0.3"/></g></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'spider-web':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><g stroke="${p}" fill="none" stroke-width="0.85" opacity="0.48"><line x1="242" y1="42" x2="110" y2="0"/><line x1="242" y1="42" x2="180" y2="0"/><line x1="242" y1="42" x2="260" y2="0"/><line x1="242" y1="42" x2="320" y2="12"/><line x1="242" y1="42" x2="320" y2="68"/><line x1="242" y1="42" x2="275" y2="96"/><line x1="242" y1="42" x2="175" y2="96"/><line x1="242" y1="42" x2="95" y2="82"/><polygon points="220,26 248,22 268,36 264,56 236,64 214,50" stroke="${s}" opacity="0.65"/><polygon points="194,10 256,4 294,28 286,70 230,84 182,58" opacity="0.45"/></g><circle cx="242" cy="42" r="2.2" fill="${p}" opacity="0.85"/><circle cx="220" cy="26" r="1.6" fill="${s}" opacity="0.75"/><circle cx="268" cy="36" r="1.6" fill="${s}" opacity="0.75"/><circle cx="214" cy="50" r="1.6" fill="${p}" opacity="0.75"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'leaf-waves':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M18 96 C26 54 68 24 128 22 C108 58 68 82 18 96 Z" fill="${p}" opacity="0.24"/><path d="M18 96 C54 68 86 44 128 22" fill="none" stroke="${p}" stroke-width="1" opacity="0.6"/><path d="M225 96 C236 50 274 22 316 14 C306 54 274 82 225 96 Z" fill="${s}" opacity="0.34"/><path d="M225 96 C258 68 286 42 316 14" fill="none" stroke="${s}" stroke-width="1.1" opacity="0.65"/><path d="M254 96 C266 70 292 52 320 44 C312 72 288 88 254 96 Z" fill="${p}" opacity="0.52"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'hover-spotlight':
      return {
        backgroundColor: '#0f172a',
        backgroundImage: `radial-gradient(circle at 30% 45%, ${p}cc 0%, ${s}44 45%, transparent 72%)`,
      };
    case 'parallax-waves':
    case 'prisma-fold':
      return {
        backgroundColor: '#f1f5f9',
        backgroundImage: `linear-gradient(125deg, ${p}25 0%, #ffffff 55%, ${s}25 100%)`,
      };
    case 'orbital-bokeh':
      return {
        backgroundColor: '#0b1120',
        backgroundImage: `radial-gradient(circle at 75% 35%, ${s}44 0%, transparent 55%)`,
      };
    case 'prism-beams':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><polygon points="0,96 72,0 104,0 32,96" fill="${p}" opacity="0.24"/><polygon points="108,96 184,0 220,0 144,96" fill="${s}" opacity="0.38"/><polygon points="218,96 292,0 320,0 264,96" fill="${p}" opacity="0.58"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'nordic-chevrons':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><polygon points="0,72 80,44 160,72 240,44 320,72 320,82 240,54 160,82 80,54 0,82" fill="${p}" opacity="0.45"/><polygon points="0,84 80,58 160,84 240,58 320,84 320,96 0,96" fill="${s}" opacity="0.65"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'duotone-rings':
      return {
        backgroundColor: '#0f172a',
        backgroundImage: `radial-gradient(circle at 20% 50%, ${p}55 0%, transparent 55%), radial-gradient(circle at 80% 30%, ${s}55 0%, transparent 50%), repeating-radial-gradient(circle at 75% 50%, transparent 0, transparent 9px, ${s}33 10px, transparent 11px)`,
      };
    case 'solid-minimal':
      return {
        backgroundImage: `linear-gradient(135deg, ${p}22 0%, #ffffff 55%, ${s}22 100%)`,
      };
    case 'mesh-glow':
    case 'auto':
    default:
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: `radial-gradient(circle at 18% 22%, ${p}50 0%, transparent 50%), radial-gradient(circle at 82% 78%, ${s}50 0%, transparent 52%), linear-gradient(135deg, ${p}12 0%, ${s}18 100%)`,
      };
  }
};

const internalHeaderConfig = ref({
  show_employer_menu: true,
  show_referral_menu: true,
  sticky_header: true,
});
const internalFooterConfig = ref({ tagline: '' });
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

// Top-Level Section Accordions & Live Preview State (all collapsed by default)
const sectionAccordions = ref({
  branding: false,
  theme: false,
  navigationMappings: false,
  preview: false,
});

const showLivePreview = computed({
  get: () => sectionAccordions.value.preview,
  set: (val) => {
    sectionAccordions.value.preview = Boolean(val);
  },
});

const toggleSectionAccordion = (key) => {
  sectionAccordions.value[key] = !sectionAccordions.value[key];
  if (
    key === 'preview' &&
    sectionAccordions.value.preview &&
    props.previewTokenUrl &&
    !previewIframeSrc.value
  ) {
    refreshLivePreview();
  }
};

const expandAllSections = () => {
  sectionAccordions.value = {
    branding: true,
    theme: true,
    navigationMappings: true,
    preview: true,
  };
  if (props.previewTokenUrl && !previewIframeSrc.value) {
    refreshLivePreview();
  }
};

const collapseAllSections = () => {
  sectionAccordions.value = {
    branding: false,
    theme: false,
    navigationMappings: false,
    preview: false,
  };
};

const activeBaseThemeName = computed(() => {
  const match = getThemeById(internalSelectedThemeId.value);
  return match ? match.name : 'None / Custom';
});

const activePatternLabel = computed(() => {
  const match = homeBannerPatterns.find((p) => p.value === internalHomeBannerPattern.value);
  return match ? match.label : internalHomeBannerPattern.value;
});
const previewViewport = ref('desktop');
const previewRoute = ref('/');
const previewIframeSrc = ref('');
const previewIframeRef = ref(null);
const previewError = ref('');
const previewCompanyData = ref(null);
const previewEnabledFeatures = ref([]);

const previewFrameWidthClass = computed(() => {
  if (previewViewport.value === 'mobile') return 'w-[390px] max-w-full';
  if (previewViewport.value === 'tablet') return 'w-[768px] max-w-full';
  return 'w-full';
});

const filteredComponents = computed(() => {
  const q = componentSearch.value.trim().toLowerCase();
  if (!q) return props.components;
  return props.components.filter(
    (c) =>
      String(c.name || '')
        .toLowerCase()
        .includes(q) ||
      String(c.slug || '')
        .toLowerCase()
        .includes(q),
  );
});

const activeColorFields = (slug) => {
  const schema = getComponentSchema(slug);
  const fields = [
    { key: 'bg_color', label: 'Background', fallback: '#ffffff' },
    { key: 'text_color', label: 'Body Text', fallback: '#334155' },
  ];
  if (schema.has_heading)
    fields.push({ key: 'heading_color', label: 'Heading', fallback: '#0f172a' });
  if (schema.has_subheading)
    fields.push({ key: 'subheading_color', label: 'Subtitle', fallback: '#475569' });
  if (schema.has_button) {
    fields.push({ key: 'button_bg_color', label: 'Button BG', fallback: '#2563eb' });
    fields.push({ key: 'button_text_color', label: 'Button Text', fallback: '#ffffff' });
  }
  if (schema.has_link_color)
    fields.push({ key: 'link_color', label: 'Links', fallback: '#2563eb' });
  return fields;
};

const getThemeById = (themeId) => {
  if (!themeId) return null;
  return props.themes.find((t) => Number(t.id) === Number(themeId)) || null;
};

const getColorPickerValue = (val, fallback = '#ffffff') => {
  if (
    val &&
    typeof val === 'string' &&
    val.startsWith('#') &&
    (val.length === 7 || val.length === 4)
  ) {
    if (val.length === 4) return `#${val[1]}${val[1]}${val[2]}${val[2]}${val[3]}${val[3]}`;
    return val;
  }
  return fallback;
};

const toggleAccordion = (componentId) => {
  expandedComponents.value[componentId] = !expandedComponents.value[componentId];
};

// Modals & Full Snapshot
const showApplyDefaultsModal = ref(false);
const showRevertModal = ref(false);
const lastSavedSnapshot = ref(null);

const takeSnapshot = () => {
  lastSavedSnapshot.value = JSON.parse(
    JSON.stringify({
      themeId: internalSelectedThemeId.value,
      primaryColor: internalPrimaryColor.value,
      secondaryColor: internalSecondaryColor.value,
      logoSize: internalLogoSize.value,
      homeBannerPattern: internalHomeBannerPattern.value,
      fontFamily: internalFontFamily.value,
      layoutStructure: internalLayoutStructure.value,
      headerConfig: internalHeaderConfig.value,
      footerConfig: internalFooterConfig.value,
      registrationConfig: internalRegistrationConfig.value,
      pageMappings: internalPageMappings.value,
      selectedComponents: internalSelectedComponents.value,
      componentSettings: internalComponentSettings.value,
    }),
  );
};

const confirmRevert = () => {
  if (lastSavedSnapshot.value) {
    const snap = JSON.parse(JSON.stringify(lastSavedSnapshot.value));
    internalSelectedThemeId.value = snap.themeId;
    internalPrimaryColor.value = snap.primaryColor;
    internalSecondaryColor.value = snap.secondaryColor;
    internalLogoSize.value = snap.logoSize || 'medium';
    internalHomeBannerPattern.value = snap.homeBannerPattern || 'auto';
    internalFontFamily.value = snap.fontFamily;
    internalLayoutStructure.value = snap.layoutStructure;
    internalHeaderConfig.value = snap.headerConfig;
    internalFooterConfig.value = snap.footerConfig;
    internalRegistrationConfig.value = snap.registrationConfig;
    internalPageMappings.value = snap.pageMappings;
    internalSelectedComponents.value = snap.selectedComponents;
    internalComponentSettings.value = snap.componentSettings;
  }
  showRevertModal.value = false;
};

const openApplyDefaultsModal = () => {
  showApplyDefaultsModal.value = true;
};

const openRevertModal = () => {
  showRevertModal.value = true;
};

const resetComponentDefaults = (component) => {
  internalComponentSettings.value[component.id] = getDefaultSettings(component.slug);
};

const confirmApplyDefaults = () => {
  props.components.forEach((c) => {
    resetComponentDefaults(c);
  });
  showApplyDefaultsModal.value = false;
};

const applyToAll = (themeId) => {
  if (!props.canEdit) return;
  internalSelectedThemeId.value = themeId;
  props.components.forEach((c) => {
    internalSelectedComponents.value[c.id] = themeId;
  });
};

const buildDraftRequestPayload = () => {
  const componentsPayload = {};
  const settingsPayload = {};

  props.components.forEach((c) => {
    const themeId = internalSelectedComponents.value[c.id];
    componentsPayload[c.id] = themeId !== null && themeId !== undefined ? Number(themeId) : null;
    if (internalComponentSettings.value[c.id]) {
      settingsPayload[c.id] = internalComponentSettings.value[c.id];
    }
  });

  const payload = {
    theme_id: internalSelectedThemeId.value ? Number(internalSelectedThemeId.value) : null,
    primary_color: internalPrimaryColor.value,
    secondary_color: internalSecondaryColor.value,
    logo_size: internalLogoSize.value,
    home_banner_pattern: internalHomeBannerPattern.value,
    font_family: internalFontFamily.value,
    layout_structure: internalLayoutStructure.value,
    header_config: internalHeaderConfig.value,
    footer_config: internalFooterConfig.value,
    theme_page_mappings: internalPageMappings.value,
    components: componentsPayload,
    component_settings: settingsPayload,
  };

  if (props.canManageForms) {
    payload.registration_form_config = internalRegistrationConfig.value;
  }

  return payload;
};

const buildLivePreviewConfigObject = () => {
  const baseTheme = getThemeById(internalSelectedThemeId.value) || {
    id: 0,
    name: 'Default Theme',
    slug: 'default-theme',
  };

  const componentsMap = {};
  props.components.forEach((c) => {
    const selectedId = internalSelectedComponents.value[c.id];
    const overrideTheme = selectedId ? getThemeById(selectedId) : null;
    const effectiveSlug = overrideTheme?.slug || baseTheme.slug || 'default-theme';

    componentsMap[c.slug] = {
      id: c.id,
      slug: c.slug,
      name: c.name,
      theme_id: selectedId ?? null,
      theme_slug: effectiveSlug,
      component_path: `${effectiveSlug}.components.${c.slug}`,
      settings: { ...(internalComponentSettings.value[c.id] || {}) },
    };
  });

  return {
    company: {
      ...(previewCompanyData.value || {}),
      name: previewCompanyData.value?.name || props.companyName,
      logo_url: internalLogoUrl.value || null,
      subdomain: previewCompanyData.value?.subdomain || props.companyHost,
      primary_color: internalPrimaryColor.value || '#2563eb',
      secondary_color: internalSecondaryColor.value || '#4f46e5',
    },
    tenant_settings: {
      favicon_path: internalFaviconUrl.value || null,
      logo_size: internalLogoSize.value || 'medium',
      home_banner_image: internalHomeBannerUrl.value || null,
      home_banner_pattern: internalHomeBannerPattern.value || 'auto',
      font_family: internalFontFamily.value,
      layout_structure: internalLayoutStructure.value,
      header_config: { ...internalHeaderConfig.value },
      footer_config: { ...internalFooterConfig.value },
      registration_form_config: { ...internalRegistrationConfig.value },
      theme_page_mappings: { ...internalPageMappings.value },
    },
    enabled_features: previewEnabledFeatures.value,
    theme: {
      id: baseTheme.id,
      name: baseTheme.name,
      slug: baseTheme.slug,
    },
    components: componentsMap,
    is_preview: true,
    cached_at: new Date().toISOString(),
  };
};

const pushPreviewDraft = () => {
  if (!previewIframeRef.value?.contentWindow) return;
  previewIframeRef.value.contentWindow.postMessage(
    {
      type: 'DEMO_PORTAL_THEME_PREVIEW',
      config: buildLivePreviewConfigObject(),
    },
    '*',
  );
};

const navigatePreviewRoute = () => {
  if (!previewIframeRef.value?.contentWindow) return;
  previewIframeRef.value.contentWindow.postMessage(
    {
      type: 'DEMO_PORTAL_NAVIGATE',
      path: previewRoute.value,
    },
    '*',
  );
};

const { isPending: isGeneratingPreview, mutate: refreshLivePreview } = useMutation({
  mutationFn: async () => {
    if (!props.previewTokenUrl) return null;
    const response = await api.post(props.previewTokenUrl, buildDraftRequestPayload());
    return response.data;
  },
  onSuccess: async (data) => {
    previewError.value = '';
    if (data?.preview_token) {
      try {
        const res = await api.get(`/api/company/config/preview/${data.preview_token}`);
        if (res?.data?.data) {
          previewCompanyData.value = res.data.data.company || null;
          previewEnabledFeatures.value = res.data.data.enabled_features || [];
        }
      } catch {
        // Optional hydration
      }
      const base = (props.previewBaseUrl || 'http://localhost').replace(/\/$/, '');
      const routePath = previewRoute.value === '/' ? '' : previewRoute.value;
      const hostParam = props.companyHost
        ? `&preview_host=${encodeURIComponent(props.companyHost)}`
        : '';
      previewIframeSrc.value = `${base}${routePath}?preview_token=${encodeURIComponent(data.preview_token)}${hostParam}`;
    }
  },
  onError: (err) => {
    previewError.value =
      err?.response?.data?.message || 'Unable to generate preview token right now.';
  },
});

let previewTimer = null;
watch(
  [
    internalSelectedThemeId,
    internalPrimaryColor,
    internalSecondaryColor,
    internalLogoUrl,
    internalLogoSize,
    internalHomeBannerUrl,
    internalHomeBannerPattern,
    internalFontFamily,
    internalLayoutStructure,
    internalFaviconUrl,
    internalHeaderConfig,
    internalFooterConfig,
    internalRegistrationConfig,
    internalPageMappings,
    internalSelectedComponents,
    internalComponentSettings,
  ],
  () => {
    if (!showLivePreview.value || !previewIframeSrc.value) return;
    clearTimeout(previewTimer);
    previewTimer = setTimeout(pushPreviewDraft, 160);
  },
  { deep: true },
);

onMounted(() => {
  internalSelectedThemeId.value = props.selectedTheme ? Number(props.selectedTheme) : null;
  internalFontFamily.value = props.tenantSetting?.font_family || 'Plus Jakarta Sans';
  internalLayoutStructure.value = 'default';
  internalFaviconUrl.value = props.faviconPreviewUrl || '';
  internalLogoUrl.value = props.logoPreviewUrl || '';
  internalLogoSize.value = props.tenantSetting?.logo_size || 'medium';
  internalHomeBannerUrl.value = props.homeBannerPreviewUrl || '';
  internalHomeBannerPattern.value = props.tenantSetting?.home_banner_pattern || 'auto';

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

  props.components.forEach((c) => {
    internalSelectedComponents.value[c.id] = null;
    expandedComponents.value[c.id] = false;

    const saved =
      props.componentSettings && !Array.isArray(props.componentSettings)
        ? props.componentSettings[c.id]
        : null;
    const defaults = getDefaultSettings(c.slug);

    internalComponentSettings.value[c.id] = {
      ...defaults,
      ...(saved && typeof saved === 'object' ? saved : {}),
    };
  });

  // Keep Header component sticky_header & global header_config.sticky_header synchronized
  const headerComp = props.components.find((c) => c.slug === 'header');
  if (headerComp && internalComponentSettings.value[headerComp.id]) {
    const initialSticky =
      props.tenantSetting?.header_config?.sticky_header !== false &&
      internalComponentSettings.value[headerComp.id].sticky_header !== false;
    internalHeaderConfig.value.sticky_header = initialSticky;
    internalComponentSettings.value[headerComp.id].sticky_header = initialSticky;
  }

  if (props.selectedComponents && !Array.isArray(props.selectedComponents)) {
    for (const [componentId, themeId] of Object.entries(props.selectedComponents)) {
      internalSelectedComponents.value[componentId] = themeId !== null ? Number(themeId) : null;
    }
  }

  takeSnapshot();
  if (props.previewTokenUrl) {
    refreshLivePreview();
  }
});

const headerComponentObj = computed(() => props.components.find((c) => c.slug === 'header'));
watch(
  () => internalHeaderConfig.value.sticky_header,
  (val) => {
    const comp = headerComponentObj.value;
    if (
      comp &&
      internalComponentSettings.value[comp.id] &&
      internalComponentSettings.value[comp.id].sticky_header !== Boolean(val)
    ) {
      internalComponentSettings.value[comp.id].sticky_header = Boolean(val);
    }
  },
);
watch(
  () => {
    const comp = headerComponentObj.value;
    return comp ? internalComponentSettings.value[comp.id]?.sticky_header : undefined;
  },
  (val) => {
    if (typeof val === 'boolean' && internalHeaderConfig.value.sticky_header !== val) {
      internalHeaderConfig.value.sticky_header = val;
    }
  },
);

// Favicon Upload & Delete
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
    faviconNotice.value = data?.message || 'Favicon updated successfully.';
  },
  onError: (err) => {
    faviconNotice.value = err?.response?.data?.message || 'Failed to upload favicon.';
  },
});

const { isPending: isDeletingFavicon, mutate: deleteFavicon } = useMutation({
  mutationFn: async () => {
    const response = await api.delete(props.faviconDeleteUrl);
    return response.data;
  },
  onSuccess: (data) => {
    internalFaviconUrl.value = '';
    faviconNotice.value = data?.message || 'Favicon removed.';
  },
  onError: (err) => {
    faviconNotice.value = err?.response?.data?.message || 'Failed to remove favicon.';
  },
});

const onFaviconSelected = (event) => {
  const file = event.target?.files?.[0];
  if (file && props.faviconUploadUrl) {
    uploadFavicon(file);
  }
  if (event?.target) event.target.value = '';
};

// Company Logo Upload & Delete
const { isPending: isUploadingLogo, mutate: uploadLogo } = useMutation({
  mutationFn: async (file) => {
    const formData = new FormData();
    formData.append('logo', file);
    const response = await api.post(props.logoUploadUrl, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return response.data;
  },
  onSuccess: (data) => {
    if (data?.logo_url) {
      internalLogoUrl.value = data.logo_url;
    }
    faviconNotice.value = data?.message || 'Company logo updated successfully.';
  },
  onError: (err) => {
    faviconNotice.value = err?.response?.data?.message || 'Failed to upload company logo.';
  },
});

const { isPending: isDeletingLogo, mutate: deleteLogo } = useMutation({
  mutationFn: async () => {
    const response = await api.delete(props.logoDeleteUrl);
    return response.data;
  },
  onSuccess: (data) => {
    internalLogoUrl.value = '';
    faviconNotice.value = data?.message || 'Company logo removed.';
  },
  onError: (err) => {
    faviconNotice.value = err?.response?.data?.message || 'Failed to remove company logo.';
  },
});

const onLogoSelected = (event) => {
  const file = event.target?.files?.[0];
  if (file && props.logoUploadUrl) {
    uploadLogo(file);
  }
  if (event?.target) event.target.value = '';
};

// Home Banner Image Upload & Delete
const { isPending: isUploadingBanner, mutate: uploadBanner } = useMutation({
  mutationFn: async (file) => {
    const formData = new FormData();
    formData.append('banner', file);
    const response = await api.post(props.homeBannerUploadUrl, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return response.data;
  },
  onSuccess: (data) => {
    if (data?.home_banner_url) {
      internalHomeBannerUrl.value = data.home_banner_url;
    }
    faviconNotice.value = data?.message || 'Home banner image updated successfully.';
  },
  onError: (err) => {
    faviconNotice.value = err?.response?.data?.message || 'Failed to upload home banner.';
  },
});

const { isPending: isDeletingBanner, mutate: deleteHomeBanner } = useMutation({
  mutationFn: async () => {
    const response = await api.delete(props.homeBannerDeleteUrl);
    return response.data;
  },
  onSuccess: (data) => {
    internalHomeBannerUrl.value = '';
    faviconNotice.value = data?.message || 'Home banner image removed — using color pattern.';
  },
  onError: (err) => {
    faviconNotice.value = err?.response?.data?.message || 'Failed to remove home banner.';
  },
});

const onBannerSelected = (event) => {
  const file = event.target?.files?.[0];
  if (file && props.homeBannerUploadUrl) {
    uploadBanner(file);
  }
  if (event?.target) event.target.value = '';
};

// Save Configuration Mutation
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

const dismissAlerts = () => {
  reset();
};

const savePreferences = () => {
  if (!props.canEdit) return;
  mutate(buildDraftRequestPayload());
};
</script>
