<template>
  <div
    class="h-screen w-screen flex flex-col bg-slate-100 text-slate-900 font-sans overflow-hidden"
  >
    <!-- Top Website Builder Toolbar -->
    <header
      class="h-14 shrink-0 bg-white border-b border-slate-200 px-3 sm:px-4 flex items-center justify-between gap-3 z-20"
    >
      <!-- Left: Exit & Brand Title + Global Base Theme -->
      <div class="flex items-center gap-2.5 min-w-0">
        <a
          :href="exitUrl"
          class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 transition shrink-0"
          title="Back to Theme &amp; Layout"
        >
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M15 19l-7-7 7-7"
            />
          </svg>
          <span class="hidden sm:inline">Exit</span>
        </a>

        <div class="h-5 w-px bg-slate-200 hidden sm:block shrink-0" />

        <div class="flex items-center gap-2 min-w-0">
          <span
            class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-2xs"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"
              />
            </svg>
          </span>
          <div class="hidden xl:block min-w-0">
            <span class="block text-xs font-extrabold text-slate-900 leading-tight truncate">
              Website Builder
            </span>
            <span class="block text-[10px] font-mono text-slate-500 truncate">
              {{ companyHost }}
            </span>
          </div>
        </div>

        <!-- Quick Base Theme Switcher -->
        <div class="hidden md:flex items-center gap-1.5 ml-1">
          <label for="wb-base-theme" class="text-[11px] font-semibold text-slate-500 shrink-0">
            Theme:
          </label>
          <select
            id="wb-base-theme"
            :value="internalSelectedThemeId ?? ''"
            :disabled="!canEdit"
            class="px-2.5 py-1 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer"
            @change="onBaseThemeSelect"
          >
            <option v-for="th in themes" :key="th.id" :value="th.id">{{ th.name }}</option>
          </select>
        </div>
      </div>

      <!-- Center: Top Page Selector + Responsive Viewport Toggle -->
      <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <div
          class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1"
        >
          <svg
            class="w-3.5 h-3.5 text-indigo-600 shrink-0"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
            />
          </svg>
          <label
            for="wb-page-select"
            class="text-[11px] font-bold text-slate-500 shrink-0 hidden sm:inline"
          >
            Page:
          </label>
          <select
            id="wb-page-select"
            v-model="previewRoute"
            class="border-0 bg-transparent text-xs font-bold text-slate-900 focus:outline-none pr-1 cursor-pointer max-w-[170px] sm:max-w-[230px]"
            @change="onPageChanged"
          >
            <optgroup label="Public Website Pages">
              <option v-for="pg in publicPageOptions" :key="pg.path" :value="pg.path">
                {{ pg.label }} ({{ pg.path }})
              </option>
            </optgroup>
            <optgroup label="Candidate &amp; Employer Portals">
              <option v-for="pg in portalPageOptions" :key="pg.path" :value="pg.path">
                {{ pg.label }} ({{ pg.path }})
              </option>
            </optgroup>
          </select>
        </div>

        <!-- Responsive Viewport Switcher -->
        <div
          class="hidden md:inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 shrink-0"
        >
          <button
            v-for="vp in viewportOptions"
            :key="vp.value"
            type="button"
            class="border-0 px-2.5 py-1 text-[11px] font-semibold rounded-md transition cursor-pointer"
            :class="
              previewViewport === vp.value
                ? 'bg-white text-indigo-700 shadow-2xs'
                : 'bg-transparent text-slate-600 hover:text-slate-900'
            "
            @click="previewViewport = vp.value"
          >
            {{ vp.label }}
          </button>
        </div>
      </div>

      <!-- Right: Sync Status + Actions + Save -->
      <div class="flex items-center gap-2 shrink-0">
        <span
          v-if="hasUnsavedChanges"
          class="hidden xl:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-[11px] font-semibold text-amber-800"
        >
          <span class="w-1.5 h-1.5 rounded-full bg-amber-500" />
          Unsaved draft
        </span>
        <span
          v-else
          class="hidden xl:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-semibold text-emerald-700"
        >
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500" />
          Published
        </span>

        <button
          v-if="canEdit"
          type="button"
          class="hidden sm:inline-flex px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer"
          title="Revert unsaved edits"
          @click="openRevertModal"
        >
          Revert
        </button>

        <button
          type="button"
          :disabled="isGeneratingPreview"
          class="hidden sm:inline-flex px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer"
          title="Reload live preview"
          @click="refreshLivePreview()"
        >
          {{ isGeneratingPreview ? 'Syncing...' : 'Refresh' }}
        </button>

        <a
          v-if="previewIframeSrc"
          :href="previewIframeSrc"
          target="_blank"
          rel="noopener noreferrer"
          class="hidden lg:inline-flex px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700"
          title="Open draft in new browser tab"
        >
          Preview &nearr;
        </a>

        <button
          v-if="canEdit"
          type="button"
          :disabled="isPending"
          class="border-0 inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-xs font-bold text-white shadow-xs transition cursor-pointer disabled:opacity-60"
          @click="savePreferences"
        >
          {{ isPending ? 'Saving...' : 'Save &amp; Publish' }}
        </button>
      </div>
    </header>

    <!-- Main Split Builder Area -->
    <div class="flex-1 min-h-0 flex flex-col lg:flex-row overflow-hidden">
      <!-- LEFT SIDEBAR: Customizer Inspector -->
      <aside
        class="w-full lg:w-[400px] xl:w-[420px] shrink-0 bg-white border-b lg:border-b-0 lg:border-r border-slate-200 flex flex-col min-h-0 h-[46vh] lg:h-full overflow-hidden"
      >
        <!-- Read-Only Notice -->
        <div
          v-if="!canEdit"
          class="bg-amber-50 border-b border-amber-200 px-4 py-2 text-[11px] font-medium text-amber-900 shrink-0"
        >
          View-only access (requires <strong>theme_branding.edit</strong> to save changes).
        </div>

        <!-- Inline Status / Toast Strip -->
        <div
          v-if="isSuccess"
          class="bg-emerald-50 border-b border-emerald-200 px-4 py-2 flex items-center justify-between gap-2 text-xs font-semibold text-emerald-800 shrink-0"
        >
          <span>Changes saved and live portal cache cleared!</span>
          <button
            type="button"
            class="border-0 bg-transparent text-emerald-700 cursor-pointer"
            @click="dismissAlerts"
          >
            &times;
          </button>
        </div>
        <div
          v-else-if="isError"
          class="bg-rose-50 border-b border-rose-200 px-4 py-2 flex items-center justify-between gap-2 text-xs font-semibold text-rose-800 shrink-0"
        >
          <span class="truncate">
            {{ error?.response?.data?.message || 'Failed to save changes. Please try again.' }}
          </span>
          <button
            type="button"
            class="border-0 bg-transparent text-rose-700 cursor-pointer"
            @click="dismissAlerts"
          >
            &times;
          </button>
        </div>
        <div
          v-else-if="faviconNotice"
          class="bg-indigo-50 border-b border-indigo-200 px-4 py-2 flex items-center justify-between gap-2 text-xs font-medium text-indigo-800 shrink-0"
        >
          <span class="truncate">{{ faviconNotice }}</span>
          <button
            type="button"
            class="border-0 bg-transparent text-indigo-700 cursor-pointer"
            @click="faviconNotice = ''"
          >
            &times;
          </button>
        </div>

        <!-- Top Mode Navigation (Only when not drilled into a section OR always accessible) -->
        <div class="grid grid-cols-3 border-b border-slate-200 bg-slate-50/70 shrink-0">
          <button
            v-for="tab in sidebarTabs"
            :key="tab.id"
            type="button"
            class="border-0 py-2.5 px-2 text-xs font-bold border-b-2 transition cursor-pointer"
            :class="
              activeSidebarTab === tab.id
                ? 'border-indigo-600 text-indigo-700 bg-white'
                : 'border-transparent bg-transparent text-slate-500 hover:text-slate-800'
            "
            @click="selectSidebarTab(tab.id)"
          >
            {{ tab.label }}
          </button>
        </div>

        <!-- Scrollable Inspector Body -->
        <div class="flex-1 min-h-0 overflow-y-auto">
          <!-- ==================== TAB 1: SECTIONS ==================== -->
          <template v-if="activeSidebarTab === 'sections'">
            <!-- A. SECTION LIST VIEW -->
            <div v-if="!selectedComponent" class="p-4 space-y-4">
              <!-- Active Page Banner -->
              <div class="rounded-xl bg-slate-50 border border-slate-200/90 p-3 space-y-2">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">
                    Active Page
                  </span>
                  <div class="inline-flex rounded-md border border-slate-200 bg-white p-0.5">
                    <button
                      type="button"
                      class="border-0 px-2 py-0.5 text-[11px] font-semibold rounded cursor-pointer"
                      :class="
                        sectionScope === 'page'
                          ? 'bg-indigo-600 text-white'
                          : 'bg-transparent text-slate-600 hover:text-slate-900'
                      "
                      @click="sectionScope = 'page'"
                    >
                      This Page ({{ currentPageComponents.length }})
                    </button>
                    <button
                      type="button"
                      class="border-0 px-2 py-0.5 text-[11px] font-semibold rounded cursor-pointer"
                      :class="
                        sectionScope === 'all'
                          ? 'bg-indigo-600 text-white'
                          : 'bg-transparent text-slate-600 hover:text-slate-900'
                      "
                      @click="sectionScope = 'all'"
                    >
                      All ({{ components.length }})
                    </button>
                  </div>
                </div>
                <div>
                  <h3 class="text-sm font-bold text-slate-900 m-0">
                    {{ activePageMeta?.label || previewRoute }}
                  </h3>
                  <p class="text-[11px] text-slate-500 m-0 mt-0.5">
                    {{ activePageMeta?.description }}
                  </p>
                </div>
                <input
                  v-model="componentSearch"
                  type="search"
                  placeholder="Search sections..."
                  class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>

              <!-- Page Sections Group -->
              <div v-if="pageBodyComponents.length > 0" class="space-y-1.5">
                <span
                  class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 px-1"
                >
                  {{ sectionScope === 'page' ? 'Page Sections' : 'Website Sections' }}
                </span>
                <div
                  v-for="comp in pageBodyComponents"
                  :key="comp.id"
                  class="group rounded-xl border border-slate-200 bg-white hover:border-indigo-300 hover:shadow-2xs transition flex items-center justify-between gap-2 p-2.5"
                >
                  <button
                    type="button"
                    class="border-0 bg-transparent flex items-center gap-2.5 min-w-0 flex-1 text-left cursor-pointer p-0"
                    @click="openSectionInspector(comp)"
                  >
                    <span
                      class="w-8 h-8 rounded-lg bg-indigo-50 border border-indigo-100 text-indigo-700 text-[11px] font-extrabold flex items-center justify-center shrink-0"
                    >
                      {{ comp.name.slice(0, 2).toUpperCase() }}
                    </span>
                    <span class="min-w-0 flex-1">
                      <span class="block text-xs font-bold text-slate-900 truncate">
                        {{ comp.name }}
                      </span>
                      <span class="flex items-center gap-1.5 mt-0.5">
                        <span
                          class="text-[10px] font-semibold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded"
                        >
                          {{ getComponentThemeLabel(comp.id) }}
                        </span>
                        <span
                          v-if="internalComponentSettings[comp.id]?.is_visible === false"
                          class="text-[10px] font-semibold text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded"
                        >
                          Hidden
                        </span>
                      </span>
                    </span>
                  </button>

                  <div class="flex items-center gap-1 shrink-0">
                    <button
                      type="button"
                      :disabled="!canEdit"
                      class="border-0 bg-transparent w-7 h-7 rounded-md hover:bg-slate-100 flex items-center justify-center cursor-pointer disabled:opacity-50"
                      :class="
                        internalComponentSettings[comp.id]?.is_visible === false
                          ? 'text-slate-400'
                          : 'text-emerald-600'
                      "
                      :title="
                        internalComponentSettings[comp.id]?.is_visible === false
                          ? 'Show section'
                          : 'Hide section'
                      "
                      @click="toggleComponentVisibility(comp.id)"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                          v-if="internalComponentSettings[comp.id]?.is_visible === false"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"
                        />
                        <template v-else>
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                          />
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                          />
                        </template>
                      </svg>
                    </button>
                    <button
                      type="button"
                      class="border-0 bg-transparent w-7 h-7 rounded-md hover:bg-slate-100 flex items-center justify-center text-slate-400 group-hover:text-indigo-600 cursor-pointer"
                      aria-label="Edit section"
                      @click="openSectionInspector(comp)"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M9 5l7 7-7 7"
                        />
                      </svg>
                    </button>
                  </div>
                </div>
              </div>

              <!-- Header, Nav & Footer Group -->
              <div v-if="chromeComponents.length > 0" class="space-y-1.5 pt-1">
                <span
                  class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 px-1"
                >
                  Global Header, Navigation &amp; Footer
                </span>
                <div
                  v-for="comp in chromeComponents"
                  :key="comp.id"
                  class="group rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-indigo-300 transition flex items-center justify-between gap-2 p-2.5"
                >
                  <button
                    type="button"
                    class="border-0 bg-transparent flex items-center gap-2.5 min-w-0 flex-1 text-left cursor-pointer p-0"
                    @click="openSectionInspector(comp)"
                  >
                    <span
                      class="w-8 h-8 rounded-lg bg-slate-200/70 border border-slate-300/60 text-slate-700 text-[11px] font-extrabold flex items-center justify-center shrink-0"
                    >
                      {{ comp.name.slice(0, 2).toUpperCase() }}
                    </span>
                    <span class="min-w-0 flex-1">
                      <span class="block text-xs font-bold text-slate-900 truncate">
                        {{ comp.name }}
                      </span>
                      <span class="flex items-center gap-1.5 mt-0.5">
                        <span
                          class="text-[10px] font-semibold text-slate-700 bg-white border border-slate-200 px-1.5 py-0.5 rounded"
                        >
                          {{ getComponentThemeLabel(comp.id) }}
                        </span>
                        <span
                          v-if="internalComponentSettings[comp.id]?.is_visible === false"
                          class="text-[10px] font-semibold text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded"
                        >
                          Hidden
                        </span>
                      </span>
                    </span>
                  </button>

                  <div class="flex items-center gap-1 shrink-0">
                    <button
                      type="button"
                      :disabled="!canEdit"
                      class="border-0 bg-transparent w-7 h-7 rounded-md hover:bg-slate-200/60 flex items-center justify-center cursor-pointer disabled:opacity-50"
                      :class="
                        internalComponentSettings[comp.id]?.is_visible === false
                          ? 'text-slate-400'
                          : 'text-emerald-600'
                      "
                      @click="toggleComponentVisibility(comp.id)"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                          v-if="internalComponentSettings[comp.id]?.is_visible === false"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"
                        />
                        <template v-else>
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                          />
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                          />
                        </template>
                      </svg>
                    </button>
                    <button
                      type="button"
                      class="border-0 bg-transparent w-7 h-7 rounded-md hover:bg-slate-200/60 flex items-center justify-center text-slate-400 group-hover:text-indigo-600 cursor-pointer"
                      @click="openSectionInspector(comp)"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M9 5l7 7-7 7"
                        />
                      </svg>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- B. SECTION DRILL-DOWN INSPECTOR (Content | Styles tabs like Website Builder) -->
            <div v-else class="flex flex-col min-h-full">
              <!-- Drill-down Header -->
              <div
                class="p-3.5 border-b border-slate-200 bg-slate-50/70 space-y-2.5 sticky top-0 z-10 backdrop-blur-xs"
              >
                <div class="flex items-center justify-between gap-2">
                  <button
                    type="button"
                    class="border-0 bg-transparent inline-flex items-center gap-1 text-xs font-bold text-indigo-700 hover:text-indigo-900 cursor-pointer p-0"
                    @click="selectedComponentId = null"
                  >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M15 19l-7-7 7-7"
                      />
                    </svg>
                    Back to Sections
                  </button>
                  <button
                    type="button"
                    :disabled="!canEdit"
                    class="px-2 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-600 cursor-pointer disabled:opacity-50"
                    @click="resetComponentDefaults(selectedComponent)"
                  >
                    Reset Defaults
                  </button>
                </div>

                <div class="flex items-center justify-between gap-2">
                  <div class="min-w-0">
                    <h3 class="text-sm font-extrabold text-slate-900 m-0 truncate">
                      {{ selectedComponent.name }}
                    </h3>
                    <span class="text-[10px] font-mono text-slate-500">
                      {{ selectedComponent.slug }}
                    </span>
                  </div>

                  <label
                    class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer shrink-0"
                  >
                    <input
                      v-model="internalComponentSettings[selectedComponent.id].is_visible"
                      type="checkbox"
                      :disabled="!canEdit"
                      class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                    />
                    <span class="text-slate-700">Show</span>
                  </label>
                </div>

                <!-- Inspector Sub-Tabs: Content | Styles -->
                <div class="grid grid-cols-2 gap-1 bg-slate-200/75 p-1 rounded-lg">
                  <button
                    type="button"
                    class="border-0 py-1.5 text-xs font-bold rounded-md transition cursor-pointer"
                    :class="
                      inspectorTab === 'content'
                        ? 'bg-white text-indigo-700 shadow-2xs'
                        : 'bg-transparent text-slate-600 hover:text-slate-900'
                    "
                    @click="inspectorTab = 'content'"
                  >
                    Content
                  </button>
                  <button
                    type="button"
                    class="border-0 py-1.5 text-xs font-bold rounded-md transition cursor-pointer"
                    :class="
                      inspectorTab === 'styles'
                        ? 'bg-white text-indigo-700 shadow-2xs'
                        : 'bg-transparent text-slate-600 hover:text-slate-900'
                    "
                    @click="inspectorTab = 'styles'"
                  >
                    Styles &amp; Layout
                  </button>
                </div>
              </div>

              <!-- Inspector Sub-Tab 1: CONTENT -->
              <div v-if="inspectorTab === 'content'" class="p-4 space-y-4">
                <div
                  v-if="getComponentSchema(selectedComponent.slug).has_heading"
                  class="space-y-1"
                >
                  <label class="block text-xs font-bold text-slate-700">
                    {{ getComponentSchema(selectedComponent.slug).heading_label || 'Heading' }}
                  </label>
                  <input
                    v-model="internalComponentSettings[selectedComponent.id].heading_text"
                    type="text"
                    :disabled="!canEdit"
                    class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>

                <div
                  v-if="getComponentSchema(selectedComponent.slug).has_subheading"
                  class="space-y-1"
                >
                  <label class="block text-xs font-bold text-slate-700">
                    {{
                      getComponentSchema(selectedComponent.slug).subheading_label || 'Subheading'
                    }}
                  </label>
                  <textarea
                    v-model="internalComponentSettings[selectedComponent.id].subheading_text"
                    rows="3"
                    :disabled="!canEdit"
                    class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>

                <div v-if="getComponentSchema(selectedComponent.slug).has_button" class="space-y-1">
                  <label class="block text-xs font-bold text-slate-700">
                    {{ getComponentSchema(selectedComponent.slug).button_label || 'Button Text' }}
                  </label>
                  <input
                    v-model="internalComponentSettings[selectedComponent.id].button_text"
                    type="text"
                    :disabled="!canEdit"
                    class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>

                <div
                  v-if="getComponentSchema(selectedComponent.slug).has_secondary_button"
                  class="space-y-1"
                >
                  <label class="block text-xs font-bold text-slate-700">
                    {{
                      getComponentSchema(selectedComponent.slug).secondary_button_label ||
                      'Secondary Button Text'
                    }}
                  </label>
                  <input
                    v-model="internalComponentSettings[selectedComponent.id].secondary_button_text"
                    type="text"
                    :disabled="!canEdit"
                    class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>

                <div
                  v-if="getComponentSchema(selectedComponent.slug).has_copyright"
                  class="space-y-1"
                >
                  <label class="block text-xs font-bold text-slate-700">Copyright Text</label>
                  <input
                    v-model="internalComponentSettings[selectedComponent.id].copyright_text"
                    type="text"
                    :disabled="!canEdit"
                    class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>

                <!-- Header Menu Quick Options -->
                <div
                  v-if="selectedComponent.slug === 'header'"
                  class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2"
                >
                  <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    Header Menu Options
                  </span>
                  <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input
                      v-model="internalHeaderConfig.show_employer_menu"
                      type="checkbox"
                      :disabled="!canEdit"
                      class="rounded border-slate-300 text-indigo-600"
                    />
                    <span>Show Employer Portal Menu</span>
                  </label>
                  <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input
                      v-model="internalHeaderConfig.show_referral_menu"
                      type="checkbox"
                      :disabled="!canEdit"
                      class="rounded border-slate-300 text-indigo-600"
                    />
                    <span>Show Referral Partner Links</span>
                  </label>
                </div>

                <!-- Footer Tagline -->
                <div v-if="selectedComponent.slug === 'footer'" class="space-y-1">
                  <label class="block text-xs font-bold text-slate-700">
                    Footer Bottom Tagline
                  </label>
                  <input
                    v-model="internalFooterConfig.tagline"
                    type="text"
                    :disabled="!canEdit"
                    placeholder="e.g. Connecting talent with verified teams."
                    class="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>

                <!-- Feature / Widget Toggles & Counts -->
                <div
                  v-if="selectedContentControls.length > 0"
                  class="pt-3 border-t border-slate-100 space-y-3"
                >
                  <span
                    class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-400"
                  >
                    Blocks, Counts &amp; Visibility
                  </span>

                  <div
                    v-for="ctrl in selectedContentControls"
                    :key="ctrl.key"
                    class="bg-slate-50 border border-slate-200/80 rounded-lg p-3"
                  >
                    <div v-if="ctrl.type === 'visibility_toggle'" class="space-y-1.5">
                      <span class="block text-xs font-bold text-slate-700">{{ ctrl.label }}</span>
                      <div class="grid grid-cols-3 gap-1 bg-slate-200/70 p-0.5 rounded-md">
                        <button
                          v-for="modeOpt in [
                            { value: 'auto', label: 'Auto' },
                            { value: 'show', label: 'Show' },
                            { value: 'hide', label: 'Hide' },
                          ]"
                          :key="modeOpt.value"
                          type="button"
                          :disabled="!canEdit"
                          class="border-0 py-1 text-[11px] font-bold rounded transition cursor-pointer disabled:opacity-50"
                          :class="
                            (internalComponentSettings[selectedComponent.id][ctrl.key] ||
                              'auto') === modeOpt.value
                              ? modeOpt.value === 'hide'
                                ? 'bg-rose-600 text-white'
                                : modeOpt.value === 'show'
                                  ? 'bg-emerald-600 text-white'
                                  : 'bg-white text-slate-900 shadow-2xs'
                              : 'bg-transparent text-slate-600 hover:text-slate-900'
                          "
                          @click="
                            internalComponentSettings[selectedComponent.id][ctrl.key] =
                              modeOpt.value
                          "
                        >
                          {{ modeOpt.label }}
                        </button>
                      </div>
                    </div>

                    <label
                      v-else-if="ctrl.type === 'checkbox'"
                      class="flex items-center justify-between gap-2 text-xs font-bold text-slate-700 cursor-pointer"
                    >
                      <span>{{ ctrl.label }}</span>
                      <input
                        v-model="internalComponentSettings[selectedComponent.id][ctrl.key]"
                        type="checkbox"
                        :disabled="!canEdit"
                        class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                      />
                    </label>

                    <div v-else-if="ctrl.type === 'number'">
                      <label class="block text-xs font-bold text-slate-700 mb-1">
                        {{ ctrl.label }}
                      </label>
                      <input
                        v-model.number="internalComponentSettings[selectedComponent.id][ctrl.key]"
                        type="number"
                        :min="ctrl.min ?? 1"
                        :max="ctrl.max ?? 24"
                        :disabled="!canEdit"
                        class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                      />
                    </div>
                  </div>
                </div>
              </div>

              <!-- Inspector Sub-Tab 2: STYLES & LAYOUT -->
              <div v-else class="p-4 space-y-4">
                <!-- Component Theme Selector -->
                <div class="space-y-2">
                  <span class="block text-xs font-bold text-slate-800"> Section Design Theme </span>
                  <div class="flex flex-wrap gap-1.5">
                    <button
                      type="button"
                      :disabled="!canEdit"
                      class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border transition cursor-pointer"
                      :class="
                        internalSelectedComponents[selectedComponent.id] === null
                          ? 'bg-slate-800 text-white border-slate-800'
                          : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                      "
                      @click="internalSelectedComponents[selectedComponent.id] = null"
                    >
                      None
                    </button>
                    <button
                      v-for="theme in themes"
                      :key="theme.id"
                      type="button"
                      :disabled="!canEdit"
                      class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border transition cursor-pointer"
                      :class="
                        internalSelectedComponents[selectedComponent.id] === theme.id
                          ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs'
                          : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/40'
                      "
                      @click="internalSelectedComponents[selectedComponent.id] = theme.id"
                    >
                      {{ theme.name }}
                    </button>
                  </div>
                </div>

                <!-- Structural Layout Dropdowns -->
                <div
                  v-if="selectedStyleControls.length > 0"
                  class="pt-3 border-t border-slate-100 space-y-3"
                >
                  <span
                    class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-400"
                  >
                    Layout &amp; Structure
                  </span>
                  <div v-for="ctrl in selectedStyleControls" :key="ctrl.key" class="space-y-1">
                    <label class="block text-xs font-bold text-slate-700">{{ ctrl.label }}</label>
                    <select
                      v-model="internalComponentSettings[selectedComponent.id][ctrl.key]"
                      :disabled="!canEdit"
                      class="w-full px-3 py-1.5 text-xs font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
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

                <!-- Color Overrides -->
                <div class="pt-3 border-t border-slate-100 space-y-2.5">
                  <span
                    class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-400"
                  >
                    Section Colors (Blank = Theme Auto)
                  </span>

                  <div class="grid grid-cols-2 gap-2.5">
                    <div
                      v-for="colorField in activeColorFields(selectedComponent.slug)"
                      :key="colorField.key"
                      class="bg-slate-50 border border-slate-200 rounded-lg p-2.5 space-y-1.5"
                    >
                      <div class="flex items-center justify-between gap-1">
                        <label class="text-[11px] font-bold text-slate-700 truncate">
                          {{ colorField.label }}
                        </label>
                        <button
                          v-if="
                            internalComponentSettings[selectedComponent.id][colorField.key] &&
                            canEdit
                          "
                          type="button"
                          class="border-0 bg-transparent text-[10px] font-semibold text-rose-600 hover:underline cursor-pointer p-0"
                          @click="
                            internalComponentSettings[selectedComponent.id][colorField.key] = ''
                          "
                        >
                          Clear
                        </button>
                      </div>
                      <div class="flex items-center gap-1.5">
                        <input
                          v-model="internalComponentSettings[selectedComponent.id][colorField.key]"
                          type="text"
                          placeholder="Auto"
                          :disabled="!canEdit"
                          class="w-full px-2 py-1 text-[11px] font-mono bg-white border border-slate-300 rounded"
                        />
                        <div
                          class="relative w-6 h-6 rounded border border-slate-300 shrink-0 overflow-hidden"
                        >
                          <input
                            type="color"
                            :disabled="!canEdit"
                            :value="
                              getColorPickerValue(
                                internalComponentSettings[selectedComponent.id][colorField.key],
                                colorField.fallback,
                              )
                            "
                            class="absolute -top-2 -left-2 w-10 h-10 cursor-pointer border-0 p-0"
                            @input="
                              internalComponentSettings[selectedComponent.id][colorField.key] =
                                $event.target.value
                            "
                          />
                        </div>
                      </div>
                      <button
                        v-if="
                          selectedComponent.slug === 'header' &&
                          colorField.key === 'bg_color' &&
                          canEdit
                        "
                        type="button"
                        class="w-full text-[10px] font-semibold py-0.5 rounded border transition cursor-pointer"
                        :class="
                          String(
                            internalComponentSettings[selectedComponent.id][colorField.key] || '',
                          )
                            .trim()
                            .toLowerCase() === 'transparent'
                            ? 'bg-indigo-600 text-white border-indigo-600'
                            : 'bg-white text-indigo-700 border-indigo-200 hover:bg-indigo-50'
                        "
                        @click="
                          internalComponentSettings[selectedComponent.id][colorField.key] =
                            String(
                              internalComponentSettings[selectedComponent.id][colorField.key] || '',
                            )
                              .trim()
                              .toLowerCase() === 'transparent'
                              ? ''
                              : 'transparent'
                        "
                      >
                        Transparent (Hero Overlay)
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </template>

          <!-- ==================== TAB 2: BRAND & THEME ==================== -->
          <div v-else-if="activeSidebarTab === 'brand'" class="p-4 space-y-5">
            <!-- Base Theme Presets -->
            <div class="space-y-2">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                  Global Base Theme
                </span>
                <button
                  v-if="canEdit"
                  type="button"
                  class="border-0 bg-transparent text-[11px] font-bold text-indigo-600 hover:underline cursor-pointer p-0"
                  @click="openApplyDefaultsModal"
                >
                  Apply Recommended Copy
                </button>
              </div>
              <div class="grid grid-cols-3 gap-1.5">
                <button
                  v-for="theme in themes"
                  :key="theme.id"
                  type="button"
                  :disabled="!canEdit"
                  class="px-2 py-2 rounded-lg border text-xs font-semibold text-center transition cursor-pointer"
                  :class="
                    internalSelectedThemeId === theme.id
                      ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs'
                      : 'bg-white border-slate-200 text-slate-700 hover:border-indigo-300'
                  "
                  @click="applyToAll(theme.id)"
                >
                  {{ theme.name }}
                </button>
              </div>
            </div>

            <!-- Brand Colors -->
            <div class="pt-4 border-t border-slate-200 space-y-2.5">
              <span class="block text-xs font-extrabold uppercase tracking-wider text-slate-700">
                Brand Palette
              </span>
              <div class="grid grid-cols-2 gap-2.5">
                <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5 space-y-1.5">
                  <label for="wb_primary_color" class="block text-[11px] font-bold text-slate-700">
                    Primary Color
                  </label>
                  <div class="flex items-center gap-2">
                    <input
                      v-model="internalPrimaryColor"
                      type="text"
                      :disabled="!canEdit"
                      class="w-full px-2 py-1 text-xs font-mono bg-white border border-slate-200 rounded"
                    />
                    <div
                      class="relative w-7 h-7 rounded-full overflow-hidden border border-slate-300 shrink-0"
                    >
                      <input
                        id="wb_primary_color"
                        v-model="internalPrimaryColor"
                        type="color"
                        :disabled="!canEdit"
                        class="absolute -top-2 -left-2 w-12 h-12 cursor-pointer border-0 p-0"
                      />
                    </div>
                  </div>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5 space-y-1.5">
                  <label
                    for="wb_secondary_color"
                    class="block text-[11px] font-bold text-slate-700"
                  >
                    Secondary Color
                  </label>
                  <div class="flex items-center gap-2">
                    <input
                      v-model="internalSecondaryColor"
                      type="text"
                      :disabled="!canEdit"
                      class="w-full px-2 py-1 text-xs font-mono bg-white border border-slate-200 rounded"
                    />
                    <div
                      class="relative w-7 h-7 rounded-full overflow-hidden border border-slate-300 shrink-0"
                    >
                      <input
                        id="wb_secondary_color"
                        v-model="internalSecondaryColor"
                        type="color"
                        :disabled="!canEdit"
                        class="absolute -top-2 -left-2 w-12 h-12 cursor-pointer border-0 p-0"
                      />
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Font Family -->
            <div class="pt-4 border-t border-slate-200 space-y-2">
              <label
                for="wb_font_family"
                class="block text-xs font-extrabold uppercase tracking-wider text-slate-700"
              >
                Typography
              </label>
              <select
                id="wb_font_family"
                v-model="internalFontFamily"
                :disabled="!canEdit"
                class="w-full px-3 py-2 text-xs font-semibold bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
                <option value="Inter">Inter</option>
                <option value="Poppins">Poppins</option>
                <option value="Roboto">Roboto</option>
                <option value="Merriweather">Merriweather</option>
              </select>
            </div>

            <!-- Logo & Favicon -->
            <div
              v-if="faviconUploadUrl || logoUploadUrl"
              class="pt-4 border-t border-slate-200 space-y-3"
            >
              <span class="block text-xs font-extrabold uppercase tracking-wider text-slate-700">
                Logo &amp; Favicon
              </span>

              <div
                v-if="logoUploadUrl"
                class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-3"
              >
                <div class="flex items-center gap-3">
                  <div
                    class="w-12 h-12 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0"
                  >
                    <img
                      v-if="internalLogoUrl"
                      :src="internalLogoUrl"
                      :alt="companyName"
                      class="w-10 h-10 object-contain"
                    />
                    <span v-else class="text-[10px] font-bold text-slate-400">LOGO</span>
                  </div>
                  <div class="min-w-0 flex-1 space-y-1">
                    <span class="block text-xs font-bold text-slate-800">Company Logo</span>
                    <input
                      type="file"
                      accept="image/png,image/jpeg,image/gif,image/svg+xml,image/webp"
                      :disabled="!canEdit || isUploadingLogo"
                      class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border file:border-slate-300 file:text-[11px] file:font-semibold file:bg-white"
                      @change="onLogoSelected"
                    />
                    <button
                      v-if="internalLogoUrl && logoDeleteUrl && canEdit"
                      type="button"
                      :disabled="isDeletingLogo"
                      class="border-0 bg-transparent text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer p-0"
                      @click="deleteLogo()"
                    >
                      {{ isDeletingLogo ? 'Removing...' : 'Remove Logo' }}
                    </button>
                  </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200">
                  <span class="text-[11px] font-bold text-slate-700">Logo Scale</span>
                  <div class="inline-flex rounded-md border border-slate-300 bg-white p-0.5">
                    <button
                      v-for="sizeOpt in logoSizeOptions"
                      :key="sizeOpt.value"
                      type="button"
                      :disabled="!canEdit"
                      class="border-0 px-2.5 py-1 text-[11px] font-semibold rounded transition cursor-pointer"
                      :class="
                        internalLogoSize === sizeOpt.value
                          ? 'bg-indigo-600 text-white'
                          : 'bg-transparent text-slate-600 hover:text-slate-900'
                      "
                      @click="internalLogoSize = sizeOpt.value"
                    >
                      {{ sizeOpt.label }}
                    </button>
                  </div>
                </div>
              </div>

              <div
                v-if="faviconUploadUrl"
                class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex items-center gap-3"
              >
                <div
                  class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0"
                >
                  <img
                    v-if="internalFaviconUrl"
                    :src="internalFaviconUrl"
                    alt="Favicon"
                    class="w-6 h-6 object-contain"
                  />
                  <span v-else class="text-[10px] font-bold text-slate-400">ICO</span>
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                  <span class="block text-xs font-bold text-slate-800">Favicon</span>
                  <input
                    type="file"
                    accept="image/png,image/x-icon,image/jpeg,image/svg+xml"
                    :disabled="!canEdit || isUploadingFavicon"
                    class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2 file:rounded file:border file:border-slate-300 file:text-[11px] file:font-semibold file:bg-white"
                    @change="onFaviconSelected"
                  />
                  <button
                    v-if="internalFaviconUrl && faviconDeleteUrl && canEdit"
                    type="button"
                    :disabled="isDeletingFavicon"
                    class="border-0 bg-transparent text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer p-0"
                    @click="deleteFavicon()"
                  >
                    {{ isDeletingFavicon ? 'Removing...' : 'Remove Favicon' }}
                  </button>
                </div>
              </div>
            </div>

            <!-- Hero Banner & Animated Pattern -->
            <div v-if="homeBannerUploadUrl" class="pt-4 border-t border-slate-200 space-y-3">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                  Home Banner &amp; Pattern
                </span>
                <button
                  v-if="internalHomeBannerUrl && homeBannerDeleteUrl && canEdit"
                  type="button"
                  :disabled="isDeletingBanner"
                  class="border-0 bg-transparent text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer p-0"
                  @click="deleteHomeBanner()"
                >
                  Use Pattern
                </button>
              </div>

              <input
                type="file"
                accept="image/png,image/jpeg,image/webp"
                :disabled="!canEdit || isUploadingBanner"
                class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-semibold file:bg-white"
                @change="onBannerSelected"
              />

              <div class="grid grid-cols-2 gap-2">
                <button
                  v-for="pat in homeBannerPatterns"
                  :key="pat.value"
                  type="button"
                  :disabled="!canEdit"
                  class="text-left rounded-lg border p-1.5 transition cursor-pointer bg-white"
                  :class="
                    internalHomeBannerPattern === pat.value
                      ? 'border-indigo-600 ring-2 ring-indigo-600/20'
                      : 'border-slate-200 hover:border-slate-300'
                  "
                  @click="internalHomeBannerPattern = pat.value"
                >
                  <div
                    class="h-9 rounded mb-1 border border-slate-900/10"
                    :style="patternStyleFor(pat.value)"
                  />
                  <span class="block text-[11px] font-bold text-slate-800 truncate">
                    {{ pat.label }}
                  </span>
                </button>
              </div>
            </div>
          </div>

          <!-- ==================== TAB 3: PAGES & MENUS ==================== -->
          <div v-else class="p-4 space-y-5">
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2.5">
              <span class="block text-xs font-extrabold uppercase tracking-wider text-slate-700">
                Header &amp; Navigation
              </span>
              <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input
                  v-model="internalHeaderConfig.show_employer_menu"
                  type="checkbox"
                  :disabled="!canEdit"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Show Employer Portal Menu</span>
              </label>
              <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input
                  v-model="internalHeaderConfig.show_referral_menu"
                  type="checkbox"
                  :disabled="!canEdit"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Show Referral Partner Links</span>
              </label>
              <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input
                  v-model="internalHeaderConfig.sticky_header"
                  type="checkbox"
                  :disabled="!canEdit"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Sticky Top Header Navigation</span>
              </label>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2">
              <span class="block text-xs font-extrabold uppercase tracking-wider text-slate-700">
                Footer Content
              </span>
              <label class="block text-[11px] font-bold text-slate-600">Footer Tagline</label>
              <input
                v-model="internalFooterConfig.tagline"
                type="text"
                :disabled="!canEdit"
                placeholder="e.g. Connecting talent with top employers."
                class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
              />
            </div>

            <div
              v-if="canManageForms"
              class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2.5"
            >
              <span class="block text-xs font-extrabold uppercase tracking-wider text-slate-700">
                Candidate Registration Form
              </span>
              <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input
                  v-model="internalRegistrationConfig.show_profile_label"
                  type="checkbox"
                  :disabled="!canEdit"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Allow Candidate Profile Labels</span>
              </label>
              <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input
                  v-model="internalRegistrationConfig.show_social_login"
                  type="checkbox"
                  :disabled="!canEdit"
                  class="rounded border-slate-300 text-indigo-600"
                />
                <span>Show Social Login Providers</span>
              </label>
              <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">
                  Privacy Consent Helper Note
                </label>
                <input
                  v-model="internalRegistrationConfig.consent_note"
                  type="text"
                  :disabled="!canEdit"
                  class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
                />
              </div>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2.5">
              <span class="block text-xs font-extrabold uppercase tracking-wider text-slate-700">
                Page Layout Mappings
              </span>
              <div v-for="mapping in pageMappingKeys" :key="mapping.key" class="space-y-1">
                <label class="block text-[11px] font-bold text-slate-700">{{
                  mapping.label
                }}</label>
                <select
                  v-model="internalPageMappings[mapping.key]"
                  :disabled="!canEdit"
                  class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
                >
                  <option value="standard">Standard Layout</option>
                  <option value="cards">Cards Grid</option>
                  <option value="compact">Compact Dense</option>
                  <option value="split">Split Panel</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </aside>

      <!-- RIGHT PANEL: Real-Time Responsive Website Canvas -->
      <main class="flex-1 min-w-0 flex flex-col p-3 sm:p-4 overflow-hidden bg-slate-100">
        <!-- Mini Browser Address Bar -->
        <div
          class="bg-white border border-slate-200 border-b-0 rounded-t-xl px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 shrink-0"
        >
          <div class="flex items-center gap-2 min-w-0">
            <span class="flex items-center gap-1 shrink-0" aria-hidden="true">
              <span class="w-2.5 h-2.5 rounded-full bg-rose-400" />
              <span class="w-2.5 h-2.5 rounded-full bg-amber-400" />
              <span class="w-2.5 h-2.5 rounded-full bg-emerald-400" />
            </span>
            <span
              class="ml-1 px-2.5 py-0.5 rounded-md bg-slate-100 border border-slate-200/80 text-[11px] font-mono text-slate-600 truncate max-w-[340px]"
            >
              https://{{ companyHost }}{{ previewRoute === '/' ? '' : previewRoute }}
            </span>
          </div>
          <div class="flex items-center gap-2 text-[11px] shrink-0">
            <span
              class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold border border-emerald-200/80"
            >
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse" />
              Real-time Sync
            </span>
            <span class="font-semibold text-slate-500 capitalize">
              {{ previewViewport }}
            </span>
          </div>
        </div>

        <div
          v-if="previewError"
          class="bg-amber-50 border-x border-amber-200 px-4 py-2 text-xs text-amber-800 shrink-0"
        >
          {{ previewError }}
        </div>

        <!-- Framed Website Preview Viewport -->
        <div
          class="flex-1 min-h-0 flex justify-center overflow-auto bg-slate-200/50 border border-slate-200 rounded-b-xl"
        >
          <div
            v-if="previewIframeSrc"
            class="h-full bg-white shadow-md overflow-hidden transition-all duration-300"
            :class="previewFrameWidthClass"
          >
            <iframe
              ref="previewIframeRef"
              :src="previewIframeSrc"
              title="Live Website Builder Canvas"
              class="w-full h-full border-0 bg-white"
              @load="pushPreviewDraft"
            />
          </div>
          <div v-else class="flex items-center justify-center h-full text-sm text-slate-500">
            Loading live website canvas...
          </div>
        </div>
      </main>
    </div>

    <!-- Apply Defaults Confirmation Modal -->
    <div
      v-if="showApplyDefaultsModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
      @click.self="showApplyDefaultsModal = false"
    >
      <div
        class="bg-white rounded-2xl shadow-2xl max-w-md w-full border border-slate-200 overflow-hidden"
      >
        <div class="p-5 border-b border-slate-100">
          <h3 class="text-base font-bold text-slate-900 m-0">Apply Recommended Defaults?</h3>
          <p class="text-xs text-slate-500 m-0 mt-1">
            Populates recommended headings and resets manual section color overrides while keeping
            your active theme intact.
          </p>
        </div>
        <div class="px-5 py-3.5 bg-slate-50 flex items-center justify-end gap-2">
          <button
            type="button"
            class="px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg cursor-pointer"
            @click="showApplyDefaultsModal = false"
          >
            Cancel
          </button>
          <button
            type="button"
            class="border-0 px-3.5 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 cursor-pointer"
            @click="confirmApplyDefaults"
          >
            Apply Defaults
          </button>
        </div>
      </div>
    </div>

    <!-- Revert Changes Confirmation Modal -->
    <div
      v-if="showRevertModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
      @click.self="showRevertModal = false"
    >
      <div
        class="bg-white rounded-2xl shadow-2xl max-w-md w-full border border-slate-200 overflow-hidden"
      >
        <div class="p-5 border-b border-slate-100">
          <h3 class="text-base font-bold text-slate-900 m-0">Revert Unsaved Draft?</h3>
          <p class="text-xs text-slate-500 m-0 mt-1">
            Restores base theme, brand colors, section settings, and page mappings to the last saved
            state.
          </p>
        </div>
        <div class="px-5 py-3.5 bg-slate-50 flex items-center justify-end gap-2">
          <button
            type="button"
            class="px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg cursor-pointer"
            @click="showRevertModal = false"
          >
            Cancel
          </button>
          <button
            type="button"
            class="border-0 px-3.5 py-1.5 text-xs font-semibold text-white bg-amber-600 rounded-lg hover:bg-amber-700 cursor-pointer"
            @click="confirmRevert"
          >
            Confirm Revert
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import {
  GLOBAL_CHROME_SLUGS,
  HOME_BANNER_PATTERNS,
  LOGO_SIZE_OPTIONS,
  getComponentSchema,
  getStructuralControls,
  pageBuilderRoutes,
  pageMappingKeys,
} from './themeSchemaConfig';
import { THEME_BUILDER_PROPS, useThemeBuilderState } from './useThemeBuilderState';

const props = defineProps({
  ...THEME_BUILDER_PROPS,
  exitUrl: { type: String, default: '/company/theme' },
  dashboardUrl: { type: String, default: '/company/dashboard' },
});

const logoSizeOptions = LOGO_SIZE_OPTIONS;
const homeBannerPatterns = HOME_BANNER_PATTERNS;

const sidebarTabs = [
  { id: 'sections', label: 'Sections' },
  { id: 'brand', label: 'Brand & Theme' },
  { id: 'pages', label: 'Menus & Pages' },
];

const viewportOptions = [
  { value: 'desktop', label: 'Desktop' },
  { value: 'tablet', label: 'Tablet' },
  { value: 'mobile', label: 'Mobile' },
];

const activeSidebarTab = ref('sections');
const sectionScope = ref('page');
const selectedComponentId = ref(null);
const inspectorTab = ref('content');
const componentSearch = ref('');

const showAlways = ref(true);

const {
  internalSelectedComponents,
  internalComponentSettings,
  internalPrimaryColor,
  internalSecondaryColor,
  internalSelectedThemeId,
  internalFontFamily,
  internalFaviconUrl,
  internalLogoUrl,
  internalLogoSize,
  internalHomeBannerUrl,
  internalHomeBannerPattern,
  faviconNotice,
  internalHeaderConfig,
  internalFooterConfig,
  internalRegistrationConfig,
  internalPageMappings,
  previewViewport,
  previewRoute,
  previewIframeSrc,
  previewIframeRef,
  previewError,
  previewFrameWidthClass,
  activeColorFields,
  getThemeById,
  getColorPickerValue,
  patternStyleFor,
  showApplyDefaultsModal,
  showRevertModal,
  hasUnsavedChanges,
  openApplyDefaultsModal,
  openRevertModal,
  confirmApplyDefaults,
  confirmRevert,
  resetComponentDefaults,
  applyToAll,
  pushPreviewDraft,
  navigatePreviewRoute,
  focusComponentInPreview,
  refreshLivePreview,
  isGeneratingPreview,
  isUploadingFavicon,
  isDeletingFavicon,
  onFaviconSelected,
  deleteFavicon,
  isUploadingLogo,
  isDeletingLogo,
  onLogoSelected,
  deleteLogo,
  isUploadingBanner,
  isDeletingBanner,
  onBannerSelected,
  deleteHomeBanner,
  isPending,
  isError,
  isSuccess,
  error,
  dismissAlerts,
  savePreferences,
} = useThemeBuilderState(props, {
  isPreviewOpen: showAlways,
  debounceMs: 50,
  scrollOnSave: false,
  onRouteSync: () => {
    selectedComponentId.value = null;
  },
});

const publicPageOptions = computed(() =>
  pageBuilderRoutes.filter((p) => p.group === 'Public Website'),
);
const portalPageOptions = computed(() =>
  pageBuilderRoutes.filter((p) => p.group === 'Auth Portals'),
);

const activePageMeta = computed(
  () => pageBuilderRoutes.find((p) => p.path === previewRoute.value) || pageBuilderRoutes[0],
);

const currentPageComponents = computed(() => {
  const allowedSlugs = new Set([
    ...GLOBAL_CHROME_SLUGS,
    ...(activePageMeta.value?.componentSlugs || []),
  ]);
  return props.components.filter((c) => allowedSlugs.has(c.slug));
});

const visibleComponentPool = computed(() => {
  const pool = sectionScope.value === 'page' ? currentPageComponents.value : props.components;
  const q = componentSearch.value.trim().toLowerCase();
  if (!q) return pool;
  return pool.filter(
    (c) =>
      String(c.name || '')
        .toLowerCase()
        .includes(q) ||
      String(c.slug || '')
        .toLowerCase()
        .includes(q),
  );
});

const pageBodyComponents = computed(() =>
  visibleComponentPool.value.filter((c) => !GLOBAL_CHROME_SLUGS.includes(c.slug)),
);

const chromeComponents = computed(() =>
  visibleComponentPool.value.filter((c) => GLOBAL_CHROME_SLUGS.includes(c.slug)),
);

const selectedComponent = computed(
  () => props.components.find((c) => Number(c.id) === Number(selectedComponentId.value)) || null,
);

const selectedContentControls = computed(() => {
  if (!selectedComponent.value) return [];
  return getStructuralControls(selectedComponent.value.slug).filter((ctrl) =>
    ['checkbox', 'visibility_toggle', 'number'].includes(ctrl.type),
  );
});

const selectedStyleControls = computed(() => {
  if (!selectedComponent.value) return [];
  return getStructuralControls(selectedComponent.value.slug).filter(
    (ctrl) => ctrl.type === 'select',
  );
});

const getComponentThemeLabel = (componentId) => {
  const themeId = internalSelectedComponents.value[componentId];
  if (!themeId) return 'None';
  return getThemeById(themeId)?.name || 'Custom';
};

const selectSidebarTab = (tabId) => {
  activeSidebarTab.value = tabId;
  if (tabId !== 'sections') {
    selectedComponentId.value = null;
  }
};

const openSectionInspector = (comp) => {
  selectedComponentId.value = comp.id;
  inspectorTab.value = 'content';
  focusComponentInPreview(comp.slug);
};

const toggleComponentVisibility = (componentId) => {
  if (!props.canEdit || !internalComponentSettings.value[componentId]) return;
  const current = internalComponentSettings.value[componentId].is_visible;
  internalComponentSettings.value[componentId].is_visible = current === false;
};

const onPageChanged = () => {
  selectedComponentId.value = null;
  navigatePreviewRoute(previewRoute.value);
};

const onBaseThemeSelect = (event) => {
  const raw = event.target?.value;
  if (!raw) return;
  applyToAll(Number(raw));
};
</script>
