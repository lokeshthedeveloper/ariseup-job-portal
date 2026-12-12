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
        class="text-emerald-600 hover:text-emerald-800 cursor-pointer"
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
        class="text-red-600 hover:text-red-800 cursor-pointer"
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
        class="text-slate-500 hover:text-slate-800 cursor-pointer"
        @click="faviconNotice = ''"
      >
        &times;
      </button>
    </div>

    <form @submit.prevent="savePreferences">
      <!-- Global Branding, Base Theme, Typography & Layout Structure -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6 space-y-6">
        <div
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100"
        >
          <div>
            <h3 class="text-base font-bold text-slate-800 m-0">Portal Typography &amp; Branding</h3>
            <p class="text-sm text-slate-500 m-0 mt-1">
              Configure portal font family, brand colors, company logo, favicon, and home banner.
            </p>
          </div>
          <span class="text-xs font-mono text-slate-500 bg-slate-100 px-2.5 py-1 rounded">
            {{ companyHost }}
          </span>
        </div>

        <!-- Portal Font Family -->
        <div
          class="bg-slate-50 border border-slate-200 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
        >
          <div>
            <label for="font_family" class="block text-sm font-bold text-slate-800">
              Portal Font Family
            </label>
            <span class="text-xs text-slate-500">
              Applied across navigation, cards, body copy, and interactive controls on your portal.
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
              class="px-3 py-1.5 rounded-md bg-white border border-slate-200 text-xs font-semibold text-slate-700"
              :style="{ fontFamily: `${internalFontFamily}, sans-serif` }"
            >
              Aa Bb Cc &mdash; {{ internalFontFamily }}
            </span>
          </div>
        </div>

        <!-- Favicon Upload & Remove -->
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
          class="bg-slate-50 border border-slate-200 rounded-lg p-4 space-y-4"
        >
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
              <div
                class="min-w-16 h-16 px-3 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden"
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
                  Upload your company mark (PNG, JPG, SVG, WEBP, max 2MB) and pick header/company
                  card scale.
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
            <div class="inline-flex rounded-lg border border-slate-300 bg-white p-0.5">
              <button
                v-for="sizeOpt in logoSizeOptions"
                :key="sizeOpt.value"
                type="button"
                :disabled="!canEdit"
                class="px-3 py-1.5 text-xs font-semibold rounded-md transition cursor-pointer"
                :class="
                  internalLogoSize === sizeOpt.value
                    ? 'bg-indigo-600 text-white shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
                "
                @click="internalLogoSize = sizeOpt.value"
              >
                {{ sizeOpt.label }}
              </button>
            </div>
          </div>
        </div>

        <!-- Home Banner Image & Primary/Secondary Color Pattern Fallback -->
        <div
          v-if="homeBannerUploadUrl"
          class="bg-slate-50 border border-slate-200 rounded-lg p-4 space-y-4"
        >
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
                <span class="block text-sm font-bold text-slate-800">
                  Home Hero Banner Image &amp; Pattern Fallback
                </span>
                <span class="text-xs text-slate-500">
                  Upload a hero banner photo (max 4MB). When no image is uploaded, the selected
                  pattern uses your Primary &amp; Secondary colors automatically.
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

          <div class="pt-3 border-t border-slate-200 space-y-2">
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
                class="text-left rounded-lg border p-2 transition cursor-pointer bg-white"
                :class="
                  internalHomeBannerPattern === pat.value
                    ? 'border-indigo-600 ring-2 ring-indigo-600/20'
                    : 'border-slate-200 hover:border-slate-300'
                "
                @click="internalHomeBannerPattern = pat.value"
              >
                <div
                  class="h-10 rounded-md mb-1.5 border border-slate-900/10"
                  :style="getPatternPreviewStyle(pat.value)"
                />
                <span class="block text-xs font-bold text-slate-800 truncate">{{ pat.label }}</span>
                <span class="block text-[10px] text-slate-500 truncate">{{ pat.desc }}</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Primary & Secondary Brand Colors -->
        <div class="flex flex-col md:flex-row gap-6">
          <div class="flex-1 bg-slate-50 border border-slate-100 rounded-lg p-4 flex items-center">
            <div class="mr-4">
              <label for="primary_color" class="block text-base font-bold text-slate-700 mb-1">
                Primary Color
              </label>
              <p class="text-sm text-slate-500 m-0">
                Used for primary buttons, active tabs &amp; highlights
              </p>
            </div>
            <div class="ml-auto flex items-center gap-3">
              <input
                v-model="internalPrimaryColor"
                type="text"
                :disabled="!canEdit"
                class="w-24 text-sm font-mono text-slate-700 bg-white px-2 py-1 border border-slate-200 rounded"
              />
              <div
                class="relative w-10 h-10 rounded-full overflow-hidden shadow-sm border-2 border-white ring-1 ring-slate-200 cursor-pointer"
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

          <div class="flex-1 bg-slate-50 border border-slate-100 rounded-lg p-4 flex items-center">
            <div class="mr-4">
              <label for="secondary_color" class="block text-base font-bold text-slate-700 mb-1">
                Secondary Color
              </label>
              <p class="text-sm text-slate-500 m-0">
                Used for secondary buttons, badges &amp; accents
              </p>
            </div>
            <div class="ml-auto flex items-center gap-3">
              <input
                v-model="internalSecondaryColor"
                type="text"
                :disabled="!canEdit"
                class="w-24 text-sm font-mono text-slate-700 bg-white px-2 py-1 border border-slate-200 rounded"
              />
              <div
                class="relative w-10 h-10 rounded-full overflow-hidden shadow-sm border-2 border-white ring-1 ring-slate-200 cursor-pointer"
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

      <!-- Live Responsive Preview Panel -->
      <div
        v-if="previewTokenUrl"
        class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6 space-y-4"
      >
        <div
          class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100"
        >
          <div>
            <h3 class="text-base font-bold text-slate-800 m-0 flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block" />
              Live Responsive Website Preview
            </h3>
            <p class="text-xs text-slate-500 m-0 mt-1">
              Renders your actual Nuxt 3 tenant website in real time as you adjust themes, colors,
              or component options.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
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
                class="px-3 py-1 text-xs font-semibold rounded-md transition cursor-pointer"
                :class="
                  previewViewport === 'desktop'
                    ? 'bg-white text-indigo-700 shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
                "
                @click="previewViewport = 'desktop'"
              >
                Desktop
              </button>
              <button
                type="button"
                class="px-3 py-1 text-xs font-semibold rounded-md transition cursor-pointer"
                :class="
                  previewViewport === 'tablet'
                    ? 'bg-white text-indigo-700 shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
                "
                @click="previewViewport = 'tablet'"
              >
                Tablet
              </button>
              <button
                type="button"
                class="px-3 py-1 text-xs font-semibold rounded-md transition cursor-pointer"
                :class="
                  previewViewport === 'mobile'
                    ? 'bg-white text-indigo-700 shadow-xs'
                    : 'text-slate-600 hover:text-slate-900'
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
              class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer"
              @click="showLivePreview = !showLivePreview"
            >
              {{ showLivePreview ? 'Hide' : 'Show' }}
            </button>
          </div>
        </div>

        <div
          v-if="showLivePreview"
          class="bg-slate-100 border border-slate-200 rounded-xl p-4 overflow-x-auto"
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

      <!-- Component-Level Themes & Customize -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6">
        <div class="mb-6 pb-5 border-b border-slate-100 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h3 class="text-lg font-extrabold text-slate-800 m-0">
                Component Themes &amp; Customizations ({{ filteredComponents.length }} /
                {{ components.length }})
              </h3>
              <p class="text-sm text-slate-500 m-0 mt-1">
                Select independent layout themes, structural controls, copy, and colors per website
                component.
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
              <button
                type="button"
                :disabled="!canEdit"
                class="px-4 py-2 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-[13px] transition-all cursor-pointer disabled:opacity-50"
                @click="openApplyDefaultsModal"
              >
                Apply Theme Defaults
              </button>

              <button
                type="button"
                :disabled="!canEdit"
                class="px-4 py-2 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold text-[13px] transition-all cursor-pointer disabled:opacity-50"
                @click="openRevertModal"
              >
                Revert Changes
              </button>
            </div>
          </div>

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
                    <label class="block text-sm font-bold text-slate-800">Visible on Portal</label>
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

                <div v-if="getComponentSchema(component.slug).has_copyright" class="md:col-span-2">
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
                    <label
                      v-if="ctrl.type === 'checkbox'"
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
                      <label class="text-xs font-bold text-slate-700">{{ colorField.label }}</label>
                      <div class="flex items-center gap-1.5">
                        <button
                          v-if="
                            component.slug === 'header' && colorField.key === 'bg_color' && canEdit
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
                              String(internalComponentSettings[component.id][colorField.key] || '')
                                .trim()
                                .toLowerCase() === 'transparent'
                                ? ''
                                : 'transparent'
                          "
                        >
                          Transparent
                        </button>
                        <button
                          v-if="internalComponentSettings[component.id][colorField.key] && canEdit"
                          type="button"
                          class="text-[11px] text-rose-600 hover:underline cursor-pointer"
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
                  class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-xs cursor-pointer disabled:opacity-60"
                >
                  {{ isPending ? 'Saving...' : 'Save Changes' }}
                </button>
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

      <!-- Submit Bar -->
      <div class="flex justify-end mb-8">
        <button
          v-if="canEdit"
          type="submit"
          :disabled="isPending"
          class="inline-flex items-center justify-center px-6 py-2.5 text-sm font-semibold text-white transition-all bg-indigo-600 rounded-lg shadow-sm hover:bg-indigo-700 cursor-pointer disabled:opacity-60"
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
              class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 cursor-pointer"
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
              class="px-4 py-2 text-sm font-semibold text-white bg-amber-600 rounded-lg hover:bg-amber-700 cursor-pointer"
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

const getPatternPreviewStyle = (patternKey) => {
  const p = internalPrimaryColor.value || '#2563eb';
  const s = internalSecondaryColor.value || '#4f46e5';
  switch (patternKey) {
    case 'geometric-grid':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: `linear-gradient(${p}22 1px, transparent 1px), linear-gradient(90deg, ${s}22 1px, transparent 1px), radial-gradient(circle at 85% 20%, ${p}35, transparent 60%)`,
        backgroundSize: '14px 14px, 14px 14px, 100% 100%',
      };
    case 'diagonal-stripes':
      return {
        backgroundColor: p,
        backgroundImage: `repeating-linear-gradient(135deg, ${s}55 0px, ${s}55 6px, transparent 6px, transparent 16px), linear-gradient(120deg, ${p}, ${s})`,
      };
    case 'dot-matrix':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: `radial-gradient(${p}45 1.3px, transparent 1.3px), radial-gradient(circle at 90% 15%, ${s}35, transparent 55%)`,
        backgroundSize: '10px 10px, 100% 100%',
      };
    case 'topographic-waves':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: `radial-gradient(ellipse at 10% 90%, ${p}40 0%, transparent 55%), radial-gradient(ellipse at 90% 10%, ${s}45 0%, transparent 55%), repeating-radial-gradient(circle at 30% 120%, transparent 0, transparent 10px, ${p}25 11px, transparent 12px)`,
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

// Live Preview State
const showLivePreview = ref(true);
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
