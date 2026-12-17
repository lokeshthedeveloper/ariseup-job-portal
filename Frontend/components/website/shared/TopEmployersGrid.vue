<template>
  <div class="space-y-8">
    <!-- Optional Industry Filter Tabs (active in light-theme showcase or whenever multiple industries exist) -->
    <div
      v-if="
        showIndustryPills &&
        industryFilterOptions.length > 0 &&
        (normalizedSlug === 'light-theme' || isSliderActive)
      "
      class="flex flex-wrap items-center justify-center gap-2"
    >
      <button
        type="button"
        class="cursor-pointer transition"
        :class="!selectedIndustry ? filterPillClass.active : filterPillClass.inactive"
        @click="setIndustryFilter('')"
      >
        All
      </button>
      <button
        v-for="ind in industryFilterOptions"
        :key="ind"
        type="button"
        class="cursor-pointer transition"
        :class="selectedIndustry === ind ? filterPillClass.active : filterPillClass.inactive"
        @click="setIndustryFilter(ind)"
      >
        {{ ind }}
      </button>
    </div>

    <div v-if="pending" class="grid gap-5" :class="fallbackGridClass">
      <div v-for="i in 4" :key="i" class="p-6 animate-pulse space-y-3" :class="cardClass">
        <div class="flex items-center gap-3">
          <div
            class="rounded-xl bg-current opacity-15 shrink-0"
            :class="logoSizeTokens.cardBoxClass"
          />
          <div class="flex-1 space-y-2">
            <div class="h-4 w-2/3 rounded bg-current opacity-15" />
            <div class="h-3 w-1/2 rounded bg-current opacity-10" />
          </div>
        </div>
        <div class="h-3 w-1/3 rounded bg-current opacity-10" />
      </div>
    </div>

    <div
      v-else-if="filteredCompanies.length === 0"
      class="p-10 text-center space-y-3"
      :class="cardClass"
    >
      <p class="text-base font-bold" :class="profile.headingClass">Hiring Employers Coming Soon</p>
      <p class="text-sm max-w-md mx-auto" :class="profile.mutedTextClass">
        Are you hiring? Register an employer workspace to feature your company logo and open roles.
      </p>
      <NuxtLink
        to="/employer/register"
        class="inline-block px-5 py-2.5 text-sm"
        :class="profile.primaryBtnClass"
      >
        Post Company Profile
      </NuxtLink>
    </div>

    <!-- SLIDER CAROUSEL MODE (Light-theme Naukri Showcase OR when enable_slider checkbox is enabled) -->
    <div v-else-if="isSliderActive" class="relative group/slider space-y-6">
      <div class="relative">
        <button
          type="button"
          aria-label="Previous companies"
          :disabled="filteredCompanies.length <= 1"
          class="hidden sm:flex absolute left-0 top-1/2 -translate-y-1/2 -translate-x-3 z-10 cursor-pointer transition disabled:opacity-35 disabled:cursor-default"
          :class="sliderArrowClass"
          @click="stepSlider(-1)"
        >
          &lsaquo;
        </button>

        <div
          ref="sliderTrackRef"
          class="flex gap-5 overflow-x-auto scroll-smooth snap-x snap-mandatory pb-3"
          :class="filteredCompanies.length <= 2 ? 'justify-center' : ''"
        >
          <NuxtLink
            v-for="(emp, idx) in filteredCompanies"
            :key="emp.id"
            :to="`/jobs?employer_id=${emp.id}`"
            class="snap-start shrink-0 group transition-all"
            :class="[sliderCardWidthClass, sliderCardShellClass, cardFrameClass]"
            :style="cardSurfaceStyle"
          >
            <!-- Light Theme & Tinted Centered Showcase Anatomy -->
            <template
              v-if="
                normalizedSlug === 'light-theme' ||
                normalizedSlug === 'default-theme' ||
                normalizedSlug === 'creative'
              "
            >
              <div class="flex flex-col items-center text-center justify-between gap-4 h-full">
                <div class="flex items-center justify-center">
                  <img
                    v-if="emp.logo_url"
                    :src="emp.logo_url"
                    :alt="emp.company_name"
                    class="object-contain"
                    :class="logoSizeTokens.cardBoxClass"
                  />
                  <div
                    v-else
                    class="rounded-2xl flex items-center justify-center font-extrabold"
                    :class="[
                      logoSizeTokens.cardBoxClass,
                      logoSizeTokens.cardTextClass,
                      normalizedSlug === 'creative'
                        ? 'bg-gradient-to-br from-primary-600 to-secondary-600 text-white'
                        : 'bg-primary-50 text-primary-700 border border-primary-100',
                    ]"
                  >
                    {{ emp.company_name.slice(0, 2).toUpperCase() }}
                  </div>
                </div>

                <div
                  class="w-full rounded-xl px-4 py-3.5 space-y-1 transition"
                  :class="idx % 2 === 0 ? 'bg-rose-50/80' : 'bg-sky-50/80'"
                >
                  <h3 class="text-sm font-bold text-slate-900 truncate">
                    {{ emp.company_name }}
                  </h3>
                  <p class="text-xs text-slate-600 inline-flex items-center justify-center gap-1.5">
                    <span class="text-amber-500">&#9733;</span>
                    <span class="font-semibold text-slate-700">
                      {{ emp.active_jobs_count || 0 }} open jobs
                    </span>
                    <span v-if="showBadges && emp.is_verified" class="text-slate-400">
                      | Verified
                    </span>
                  </p>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed line-clamp-2 min-h-[2rem]">
                  {{
                    emp.description ||
                    emp.location ||
                    emp.industry?.name ||
                    'Actively hiring verified professionals across roles.'
                  }}
                </p>

                <span
                  class="inline-flex items-center justify-center px-5 py-2 rounded-full bg-primary-50 group-hover:bg-primary-600 text-primary-700 group-hover:text-white text-xs font-bold transition"
                >
                  View jobs
                </span>
              </div>
            </template>

            <!-- Other Theme Cards inside Slider -->
            <template v-else>
              <div class="flex flex-col items-center text-center justify-between gap-4 h-full">
                <img
                  v-if="emp.logo_url"
                  :src="emp.logo_url"
                  :alt="emp.company_name"
                  class="object-contain bg-white p-1 border border-current/15"
                  :class="logoSizeTokens.cardBoxClass"
                />
                <div
                  v-else
                  class="flex items-center justify-center font-bold"
                  :class="[
                    profile.badgeClass,
                    logoSizeTokens.cardBoxClass,
                    logoSizeTokens.cardTextClass,
                  ]"
                >
                  {{ emp.company_name.slice(0, 2).toUpperCase() }}
                </div>
                <div class="min-w-0 w-full space-y-1">
                  <h3 class="text-sm font-bold truncate" :class="profile.headingClass">
                    {{ emp.company_name }}
                  </h3>
                  <p class="text-xs truncate" :class="profile.mutedTextClass">
                    {{ emp.location || emp.industry?.name || 'Hiring Partner' }}
                  </p>
                </div>
                <span class="text-xs font-bold text-primary-600">
                  {{ emp.active_jobs_count || 0 }} open jobs &rarr;
                </span>
              </div>
            </template>
          </NuxtLink>
        </div>

        <button
          type="button"
          aria-label="Next companies"
          :disabled="filteredCompanies.length <= 1"
          class="hidden sm:flex absolute right-0 top-1/2 -translate-y-1/2 translate-x-3 z-10 cursor-pointer transition disabled:opacity-35 disabled:cursor-default"
          :class="sliderArrowClass"
          @click="stepSlider(1)"
        >
          &rsaquo;
        </button>
      </div>

      <div v-if="normalizedSlug === 'light-theme'" class="text-center">
        <NuxtLink
          to="/companies"
          class="inline-flex items-center justify-center px-6 py-2.5 rounded-full border border-primary-600 text-primary-600 hover:bg-primary-600 hover:text-white text-sm font-semibold transition"
        >
          View all companies
        </NuxtLink>
      </div>
    </div>

    <!-- STATIC THEME-SPECIFIC GRIDS (when Slider is OFF) -->
    <!-- 1. CORPORATE THEME: Hairline gap-px partner directory matrix -->
    <div
      v-else-if="normalizedSlug === 'corporate-theme'"
      class="grid bg-slate-300 border border-slate-300 gap-px"
      :class="balancedGridClass"
    >
      <NuxtLink
        v-for="(emp, idx) in filteredCompanies"
        :key="emp.id"
        :to="`/jobs?employer_id=${emp.id}`"
        class="group bg-white hover:bg-primary-50/40 p-5 flex items-center justify-between gap-4 border-l-4 border-l-transparent hover:border-l-primary-700 transition"
        :class="cardFrameClass"
        :style="cardSurfaceStyle"
      >
        <div class="flex items-center gap-3.5 min-w-0">
          <img
            v-if="emp.logo_url"
            :src="emp.logo_url"
            :alt="emp.company_name"
            class="object-contain bg-white p-1 border border-slate-300 shrink-0 rounded-none"
            :class="logoSizeTokens.cardBoxClass"
          />
          <div
            v-else
            class="flex items-center justify-center shrink-0 bg-slate-100 border border-slate-300 text-primary-800 font-bold rounded-none"
            :class="[logoSizeTokens.cardBoxClass, logoSizeTokens.cardTextClass]"
          >
            {{ emp.company_name.slice(0, 2).toUpperCase() }}
          </div>
          <div class="min-w-0">
            <span class="block text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">
              ORG-{{ String(idx + 1).padStart(2, '0') }}
            </span>
            <h3 class="text-sm font-bold text-slate-900 truncate">{{ emp.company_name }}</h3>
            <p class="text-xs text-slate-500 truncate">
              {{ emp.location || emp.industry?.name || 'Verified Partner' }}
            </p>
          </div>
        </div>
        <span class="px-2.5 py-1 bg-slate-100 text-xs font-bold text-primary-800 shrink-0">
          {{ emp.active_jobs_count || 0 }} Jobs
        </span>
      </NuxtLink>
    </div>

    <!-- 2. BOLD THEME: Brutalist black-bordered zine partner cards -->
    <div v-else-if="normalizedSlug === 'bold'" class="grid gap-5" :class="balancedGridClass">
      <NuxtLink
        v-for="emp in filteredCompanies"
        :key="emp.id"
        :to="`/jobs?employer_id=${emp.id}`"
        class="group bg-white border-4 border-slate-950 p-5 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] hover:translate-x-0.5 hover:translate-y-0.5 hover:shadow-none transition flex items-center justify-between gap-4"
        :class="cardFrameClass"
        :style="cardSurfaceStyle"
      >
        <div class="flex items-center gap-3.5 min-w-0">
          <img
            v-if="emp.logo_url"
            :src="emp.logo_url"
            :alt="emp.company_name"
            class="object-contain bg-white p-1 border-2 border-slate-950 shrink-0 rounded-none"
            :class="logoSizeTokens.cardBoxClass"
          />
          <div
            v-else
            class="flex items-center justify-center shrink-0 bg-amber-300 border-2 border-slate-950 text-slate-950 font-black rounded-none"
            :class="[logoSizeTokens.cardBoxClass, logoSizeTokens.cardTextClass]"
          >
            {{ emp.company_name.slice(0, 2).toUpperCase() }}
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-black uppercase text-slate-950 truncate">
              {{ emp.company_name }}
            </h3>
            <p class="text-xs font-bold text-slate-600 truncate">
              {{ emp.location || emp.industry?.name || 'Hiring Team' }}
            </p>
          </div>
        </div>
        <span class="px-2.5 py-1 bg-slate-950 text-amber-300 text-xs font-black uppercase shrink-0">
          {{ emp.active_jobs_count || 0 }}
        </span>
      </NuxtLink>
    </div>

    <!-- 3. CLASSIC THEME: Centered heritage employer plaques -->
    <div v-else-if="normalizedSlug === 'classic'" class="grid gap-5" :class="balancedGridClass">
      <NuxtLink
        v-for="emp in filteredCompanies"
        :key="emp.id"
        :to="`/jobs?employer_id=${emp.id}`"
        class="group bg-white border border-stone-200 rounded-lg p-6 shadow-sm hover:shadow-md hover:border-primary-700 transition text-center flex flex-col items-center gap-3"
        :class="cardFrameClass"
        :style="cardSurfaceStyle"
      >
        <img
          v-if="emp.logo_url"
          :src="emp.logo_url"
          :alt="emp.company_name"
          class="object-contain bg-stone-50 p-1.5 border border-stone-300 rounded-md"
          :class="logoSizeTokens.cardBoxClass"
        />
        <div
          v-else
          class="flex items-center justify-center bg-stone-100 border border-stone-300 text-primary-800 font-serif font-bold rounded-md group-hover:bg-primary-700 group-hover:text-white group-hover:border-primary-700 transition"
          :class="[logoSizeTokens.cardBoxClass, logoSizeTokens.cardTextClass]"
        >
          {{ emp.company_name.slice(0, 2).toUpperCase() }}
        </div>
        <div class="min-w-0 w-full">
          <h3 class="font-serif font-bold text-base text-stone-900 truncate">
            {{ emp.company_name }}
          </h3>
          <p class="text-xs font-serif italic text-stone-500 truncate mt-0.5">
            {{ emp.location || emp.industry?.name || 'Verified Organization' }}
          </p>
        </div>
        <span class="text-xs font-sans font-semibold text-primary-700 group-hover:underline">
          {{ emp.active_jobs_count || 0 }} Open Appointments &rarr;
        </span>
      </NuxtLink>
    </div>

    <!-- 4. DARK THEME: Cyber-glass partner telemetry tiles -->
    <div v-else-if="normalizedSlug === 'dark-theme'" class="grid gap-4" :class="balancedGridClass">
      <NuxtLink
        v-for="(emp, idx) in filteredCompanies"
        :key="emp.id"
        :to="`/jobs?employer_id=${emp.id}`"
        class="group rounded-2xl bg-slate-900/90 border border-slate-800 hover:border-primary-400 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition relative overflow-hidden"
        :class="cardFrameClass"
        :style="cardSurfaceStyle"
      >
        <div class="flex items-center gap-4 min-w-0">
          <img
            v-if="emp.logo_url"
            :src="emp.logo_url"
            :alt="emp.company_name"
            class="object-contain bg-white p-1.5 border border-slate-700 rounded-xl shrink-0"
            :class="logoSizeTokens.cardBoxClass"
          />
          <div
            v-else
            class="flex items-center justify-center bg-primary-500/15 border border-primary-500/30 text-primary-300 font-mono font-bold rounded-xl shrink-0"
            :class="[logoSizeTokens.cardBoxClass, logoSizeTokens.cardTextClass]"
          >
            {{ emp.company_name.slice(0, 2).toUpperCase() }}
          </div>
          <div class="min-w-0 space-y-1">
            <div class="flex items-center gap-2">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" />
              <span class="text-[10px] font-mono text-primary-300 uppercase">
                NODE_{{ String(idx + 1).padStart(2, '0') }}
              </span>
            </div>
            <h3 class="text-base font-bold text-white truncate">{{ emp.company_name }}</h3>
            <p class="text-xs text-slate-400 truncate">
              {{ emp.location || emp.industry?.name || 'Verified Hiring Team' }}
            </p>
          </div>
        </div>
        <div class="flex items-center gap-3 shrink-0 self-end sm:self-center">
          <span
            class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-mono text-primary-300"
          >
            {{ emp.active_jobs_count || 0 }} roles
          </span>
          <span
            class="w-9 h-9 rounded-xl bg-primary-600/20 text-primary-300 group-hover:bg-primary-600 group-hover:text-white flex items-center justify-center text-sm font-bold transition"
          >
            &rarr;
          </span>
        </div>
      </NuxtLink>
    </div>

    <!-- 5. CREATIVE THEME: Gradient studio bento cards -->
    <div v-else-if="normalizedSlug === 'creative'" class="grid gap-6" :class="balancedGridClass">
      <NuxtLink
        v-for="emp in filteredCompanies"
        :key="emp.id"
        :to="`/jobs?employer_id=${emp.id}`"
        class="group relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-white via-white to-primary-50/50 border-2 border-primary-100 hover:border-secondary-400 p-6 shadow-md hover:-translate-y-1 hover:shadow-xl transition flex flex-col justify-between gap-5"
        :class="cardFrameClass"
        :style="cardSurfaceStyle"
      >
        <div
          class="h-1.5 absolute top-0 inset-x-0 bg-gradient-to-r from-primary-500 via-secondary-500 to-primary-600"
        />
        <div class="flex items-center justify-between gap-3 pt-1">
          <img
            v-if="emp.logo_url"
            :src="emp.logo_url"
            :alt="emp.company_name"
            class="object-contain bg-white p-1.5 border border-primary-100 rounded-2xl shrink-0"
            :class="logoSizeTokens.cardBoxClass"
          />
          <div
            v-else
            class="flex items-center justify-center bg-gradient-to-tr from-primary-600 to-secondary-600 text-white font-extrabold rounded-2xl shadow-sm shrink-0"
            :class="[logoSizeTokens.cardBoxClass, logoSizeTokens.cardTextClass]"
          >
            {{ emp.company_name.slice(0, 2).toUpperCase() }}
          </div>
          <span
            class="px-3 py-1 rounded-full bg-gradient-to-r from-primary-100 to-secondary-100 text-primary-800 text-[11px] font-extrabold uppercase tracking-wider"
          >
            {{ emp.active_jobs_count || 0 }} open
          </span>
        </div>
        <div class="space-y-1 min-w-0">
          <h3 class="text-base font-extrabold text-slate-950 truncate">{{ emp.company_name }}</h3>
          <p class="text-xs text-slate-600 truncate">
            {{ emp.location || emp.industry?.name || 'Hiring Collaborators' }}
          </p>
        </div>
        <div class="pt-3 border-t border-primary-100 flex items-center justify-between text-xs">
          <span class="font-bold text-slate-500">{{ emp.company_type || 'Partner' }}</span>
          <span class="font-extrabold text-primary-700 group-hover:translate-x-0.5 transition">
            Discover Roles &rarr;
          </span>
        </div>
      </NuxtLink>
    </div>

    <!-- 6. MODERN THEME: Minimalist zinc-to-white cards with floating action arrow -->
    <div v-else-if="normalizedSlug === 'modern'" class="grid gap-5" :class="balancedGridClass">
      <NuxtLink
        v-for="emp in filteredCompanies"
        :key="emp.id"
        :to="`/jobs?employer_id=${emp.id}`"
        class="group rounded-2xl bg-zinc-50 hover:bg-white border border-zinc-200 hover:border-zinc-950 p-6 transition flex flex-col justify-between gap-6"
        :class="cardFrameClass"
        :style="cardSurfaceStyle"
      >
        <div class="flex items-start justify-between gap-3">
          <img
            v-if="emp.logo_url"
            :src="emp.logo_url"
            :alt="emp.company_name"
            class="object-contain bg-white p-1.5 border border-zinc-200 rounded-xl shrink-0"
            :class="logoSizeTokens.cardBoxClass"
          />
          <div
            v-else
            class="flex items-center justify-center bg-zinc-950 text-white font-bold rounded-xl shrink-0"
            :class="[logoSizeTokens.cardBoxClass, logoSizeTokens.cardTextClass]"
          >
            {{ emp.company_name.slice(0, 2).toUpperCase() }}
          </div>
          <span
            class="w-9 h-9 rounded-full bg-white border border-zinc-200 text-zinc-600 group-hover:bg-zinc-950 group-hover:text-white group-hover:border-zinc-950 flex items-center justify-center text-xs font-bold transition"
          >
            &#8599;
          </span>
        </div>
        <div class="min-w-0 space-y-2">
          <h3 class="text-base font-extrabold tracking-tight text-zinc-950 truncate">
            {{ emp.company_name }}
          </h3>
          <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="px-2.5 py-0.5 rounded-full bg-zinc-200/70 text-zinc-700 font-medium">
              {{ emp.location || emp.industry?.name || 'Verified' }}
            </span>
            <span class="font-bold text-primary-600"> {{ emp.active_jobs_count || 0 }} roles </span>
          </div>
        </div>
      </NuxtLink>
    </div>

    <!-- 7. PROFESSIONAL THEME: Executive left-bordered brief cards -->
    <div
      v-else-if="normalizedSlug === 'professional'"
      class="grid gap-5"
      :class="balancedGridClass"
    >
      <NuxtLink
        v-for="emp in filteredCompanies"
        :key="emp.id"
        :to="`/jobs?employer_id=${emp.id}`"
        class="group rounded-r-xl bg-white border border-slate-200 border-l-4 border-l-primary-600 p-6 shadow-xs hover:shadow-md transition flex flex-col justify-between gap-4"
        :class="cardFrameClass"
        :style="cardSurfaceStyle"
      >
        <div class="flex items-center gap-3.5 min-w-0">
          <img
            v-if="emp.logo_url"
            :src="emp.logo_url"
            :alt="emp.company_name"
            class="object-contain bg-white p-1 border border-slate-200 rounded-lg shrink-0"
            :class="logoSizeTokens.cardBoxClass"
          />
          <div
            v-else
            class="flex items-center justify-center bg-slate-900 text-white font-bold rounded-lg shrink-0"
            :class="[logoSizeTokens.cardBoxClass, logoSizeTokens.cardTextClass]"
          >
            {{ emp.company_name.slice(0, 2).toUpperCase() }}
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-bold text-slate-900 truncate">{{ emp.company_name }}</h3>
            <p class="text-xs text-slate-500 truncate mt-0.5">
              {{ emp.location || emp.industry?.name || 'Executive Hiring Partner' }}
            </p>
          </div>
        </div>
        <div
          class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold"
        >
          <span class="text-slate-500">Direct Desk</span>
          <span class="text-primary-700 group-hover:underline">
            {{ emp.active_jobs_count || 0 }} Openings &rarr;
          </span>
        </div>
      </NuxtLink>
    </div>

    <!-- 8. LIGHT & DEFAULT THEME STATIC GRIDS -->
    <div v-else class="space-y-6">
      <div class="grid gap-4" :class="balancedGridClass">
        <NuxtLink
          v-for="(emp, idx) in filteredCompanies"
          :key="emp.id"
          :to="`/jobs?employer_id=${emp.id}`"
          class="transition-all group"
          :class="[compactTileClass, cardFrameClass]"
          :style="cardSurfaceStyle"
        >
          <template v-if="normalizedSlug === 'light-theme'">
            <div class="flex flex-col items-center text-center justify-between gap-4 h-full">
              <img
                v-if="emp.logo_url"
                :src="emp.logo_url"
                :alt="emp.company_name"
                class="object-contain"
                :class="logoSizeTokens.cardBoxClass"
              />
              <div
                v-else
                class="rounded-2xl bg-sky-50 border border-sky-100 text-primary-700 font-bold flex items-center justify-center"
                :class="[logoSizeTokens.cardBoxClass, logoSizeTokens.cardTextClass]"
              >
                {{ emp.company_name.slice(0, 2).toUpperCase() }}
              </div>
              <div
                class="w-full rounded-xl px-4 py-3 space-y-1"
                :class="idx % 2 === 0 ? 'bg-rose-50/80' : 'bg-sky-50/80'"
              >
                <h3 class="text-sm font-bold text-slate-900 truncate">{{ emp.company_name }}</h3>
                <p class="text-xs text-slate-600 inline-flex items-center gap-1">
                  <span class="text-amber-500">&#9733;</span>
                  <span>{{ emp.active_jobs_count || 0 }} open jobs</span>
                </p>
              </div>
              <p class="text-xs text-slate-600 line-clamp-2">
                {{
                  emp.description || emp.location || emp.industry?.name || 'Active hiring partner'
                }}
              </p>
              <span
                class="px-5 py-2 rounded-full bg-primary-50 group-hover:bg-primary-600 text-primary-700 group-hover:text-white text-xs font-bold transition"
              >
                View jobs
              </span>
            </div>
          </template>

          <template v-else>
            <div class="flex items-center justify-between gap-3.5">
              <div class="flex items-center gap-3.5 min-w-0">
                <img
                  v-if="emp.logo_url"
                  :src="emp.logo_url"
                  :alt="emp.company_name"
                  class="object-contain bg-white p-1 border border-slate-200 rounded-xl shrink-0"
                  :class="logoSizeTokens.cardBoxClass"
                />
                <div
                  v-else
                  class="flex items-center justify-center shrink-0"
                  :class="[
                    profile.badgeClass,
                    logoSizeTokens.cardBoxClass,
                    logoSizeTokens.cardTextClass,
                  ]"
                >
                  {{ emp.company_name.slice(0, 2).toUpperCase() }}
                </div>

                <div class="min-w-0">
                  <h3
                    class="text-sm font-bold truncate flex items-center gap-1"
                    :class="profile.headingClass"
                  >
                    <span class="truncate">{{ emp.company_name }}</span>
                    <svg
                      v-if="showBadges && emp.is_verified"
                      class="w-4 h-4 text-primary-600 shrink-0"
                      fill="currentColor"
                      viewBox="0 0 20 20"
                      aria-label="Verified"
                    >
                      <path
                        fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                        clip-rule="evenodd"
                      />
                    </svg>
                  </h3>
                  <p class="text-xs truncate mt-0.5" :class="profile.mutedTextClass">
                    {{ emp.location || emp.industry?.name || 'Hiring Partner' }}
                  </p>
                  <p class="text-[11px] font-semibold text-primary-600 mt-1">
                    {{ emp.active_jobs_count || 0 }} open job(s) &rarr;
                  </p>
                </div>
              </div>
            </div>
          </template>
        </NuxtLink>
      </div>

      <div v-if="normalizedSlug === 'light-theme'" class="text-center">
        <NuxtLink
          to="/companies"
          class="inline-flex items-center justify-center px-6 py-2.5 rounded-full border border-primary-600 text-primary-600 hover:bg-primary-600 hover:text-white text-sm font-semibold transition"
        >
          View all companies
        </NuxtLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, toRef } from 'vue';
import type { LogoSizeTokens } from '~/utils/themePatterns';
import {
  getCardVariantClass,
  getGridColumnsClass,
  getThemeProfile,
  normalizeThemeSlug,
} from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    themeSlug?: string;
    columns?: string | number;
    cardStyle?: string;
    cardSurfaceStyle?: Record<string, string>;
    cardFrameClass?: string;
    showBadges?: boolean;
    showIndustryPills?: boolean;
    enableSlider?: boolean;
    logoSizeTokens: LogoSizeTokens;
    limit?: number;
  }>(),
  {
    themeSlug: 'default-theme',
    columns: '4',
    cardStyle: '',
    cardSurfaceStyle: () => ({}),
    cardFrameClass: '',
    showBadges: true,
    showIndustryPills: true,
    enableSlider: false,
    limit: 8,
  },
);

const normalizedSlug = computed(() => normalizeThemeSlug(props.themeSlug));
const profile = computed(() => getThemeProfile(normalizedSlug.value));
const cardClass = computed(() => getCardVariantClass(props.cardStyle, normalizedSlug.value));
const limitRef = toRef(props, 'limit');
const { companies, pending } = usePortalCompanies(limitRef);

const selectedIndustry = ref('');
const sliderTrackRef = ref<HTMLElement | null>(null);

const formatCompanyCategory = (emp: any): string => {
  if (emp?.industry?.name) return String(emp.industry.name);
  const rawType = String(emp?.company_type || '').trim();
  if (!rawType) return '';
  return rawType.replace(/_/g, ' ').replace(/\b\w/g, (ch) => ch.toUpperCase());
};

const industryFilterOptions = computed(() => {
  const names = new Set<string>();
  companies.value.forEach((emp: any) => {
    const label = formatCompanyCategory(emp);
    if (label) names.add(label);
  });
  return Array.from(names).slice(0, 6);
});

const filteredCompanies = computed(() => {
  if (!selectedIndustry.value) return companies.value;
  return companies.value.filter(
    (emp: any) => formatCompanyCategory(emp) === selectedIndustry.value,
  );
});

const isSliderActive = computed(() => {
  if (props.enableSlider) return true;
  return normalizedSlug.value === 'light-theme' && filteredCompanies.value.length > 3;
});

const setIndustryFilter = (val: string) => {
  selectedIndustry.value = val;
  if (sliderTrackRef.value) {
    sliderTrackRef.value.scrollTo({ left: 0, behavior: 'smooth' });
  }
};

const stepSlider = (dir: -1 | 1) => {
  const track = sliderTrackRef.value;
  if (!track) return;
  const step = Math.max(280, track.clientWidth * 0.72);
  track.scrollBy({ left: dir * step, behavior: 'smooth' });
};

const fallbackGridClass = computed(() => getGridColumnsClass(String(props.columns || '4')));

const balancedGridClass = computed(() => {
  if (!pending.value && filteredCompanies.value.length === 1) {
    if (
      normalizedSlug.value === 'dark-theme' ||
      normalizedSlug.value === 'corporate-theme' ||
      normalizedSlug.value === 'professional'
    ) {
      return 'grid-cols-1 max-w-2xl mx-auto';
    }
    return 'grid-cols-1 max-w-md mx-auto';
  }
  if (!pending.value && filteredCompanies.value.length === 2) {
    return 'grid-cols-1 sm:grid-cols-2 max-w-4xl mx-auto';
  }
  return getGridColumnsClass(String(props.columns || '4'));
});

const sliderCardWidthClass = computed(() => {
  const cols = String(props.columns || '4');
  if (cols === '2') return 'w-[82%] sm:w-[60%] md:w-[calc(50%-0.625rem)]';
  if (cols === '3') return 'w-[82%] sm:w-[46%] lg:w-[calc(33.333%-0.834rem)]';
  return 'w-[78%] sm:w-[46%] md:w-[31%] lg:w-[calc(25%-0.9375rem)]';
});

const sliderCardShellClass = computed(() => {
  if (props.cardStyle && props.cardStyle !== 'auto') {
    return `${cardClass.value} ${profile.value.cardHoverClass} p-5`;
  }
  switch (normalizedSlug.value) {
    case 'bold':
      return 'bg-white border-4 border-slate-950 p-5 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]';
    case 'dark-theme':
      return 'rounded-2xl bg-slate-900/90 border border-slate-800 hover:border-primary-400 p-5';
    case 'corporate-theme':
      return 'bg-white border border-slate-300 border-t-4 border-t-primary-700 p-5 rounded-none';
    case 'classic':
      return 'bg-white border border-stone-200 rounded-lg p-6 shadow-sm hover:border-primary-700';
    case 'creative':
      return 'rounded-3xl bg-white border-2 border-primary-100 hover:border-primary-400 p-6 shadow-sm';
    case 'modern':
      return 'rounded-2xl bg-zinc-50 hover:bg-white border border-zinc-200 hover:border-zinc-950 p-5';
    case 'professional':
      return 'rounded-r-xl bg-white border border-slate-200 border-l-4 border-l-primary-600 p-5';
    case 'light-theme':
      return 'rounded-2xl bg-white border border-slate-200 hover:border-primary-300 hover:shadow-lg p-5';
    default:
      return 'rounded-2xl bg-white border border-slate-200 hover:border-primary-400 hover:shadow-lg p-5';
  }
});

const sliderArrowClass = computed(() => {
  if (normalizedSlug.value === 'dark-theme') {
    return 'w-10 h-10 rounded-full bg-slate-900 border border-slate-700 text-white text-xl items-center justify-center shadow-lg hover:border-primary-400';
  }
  if (normalizedSlug.value === 'bold') {
    return 'w-10 h-10 rounded-none bg-amber-300 border-4 border-slate-950 text-slate-950 text-xl font-black items-center justify-center';
  }
  return 'w-10 h-10 rounded-full bg-white border border-slate-200 text-slate-700 text-xl items-center justify-center shadow-md hover:border-primary-500 hover:text-primary-600';
});

const filterPillClass = computed(() => {
  if (normalizedSlug.value === 'dark-theme') {
    return {
      active: 'px-4 py-1.5 rounded-full bg-primary-600 text-white text-xs font-bold',
      inactive:
        'px-4 py-1.5 rounded-full bg-slate-900 border border-slate-700 text-slate-300 text-xs font-semibold',
    };
  }
  return {
    active:
      'px-4 py-1.5 rounded-full border border-slate-800 bg-slate-100 text-slate-900 text-xs font-bold',
    inactive:
      'px-4 py-1.5 rounded-full border border-slate-200 bg-white hover:border-slate-400 text-slate-600 text-xs font-medium',
  };
});

const compactTileClass = computed(() => {
  if (props.cardStyle && props.cardStyle !== 'auto') {
    return `${cardClass.value} ${profile.value.cardHoverClass} p-5`;
  }
  switch (normalizedSlug.value) {
    case 'light-theme':
      return 'rounded-2xl bg-white border border-slate-200 hover:border-primary-300 hover:shadow-lg p-5';
    case 'creative':
      return 'rounded-3xl bg-white border-2 border-primary-100 hover:border-primary-400 p-4 shadow-sm hover:-translate-y-0.5';
    case 'modern':
      return 'rounded-2xl bg-zinc-50 hover:bg-white border border-zinc-200 hover:border-zinc-950 p-4';
    case 'professional':
      return 'rounded-r-xl bg-white border border-slate-200 border-l-4 border-l-primary-600 hover:shadow-md p-4';
    default:
      return 'rounded-xl bg-white border border-slate-200 hover:border-primary-400 hover:shadow-md p-4';
  }
});
</script>
