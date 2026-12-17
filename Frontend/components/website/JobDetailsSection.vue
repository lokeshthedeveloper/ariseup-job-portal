<template>
  <section
    v-if="isVisible"
    data-component="job-details"
    :class="[sectionSurfaceClass, spacingClass, sectionFrameClass, 'min-h-[75vh]']"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <!-- Top Navigation Bar -->
      <div class="flex items-center justify-between gap-4">
        <ThemeBreadcrumb
          :theme-slug="normalizedSlug"
          :items="[
            { label: 'Home', to: '/' },
            { label: 'Jobs', to: '/jobs' },
            { label: job?.title || 'Role Details' },
          ]"
        />
        <NuxtLink
          to="/jobs"
          class="text-sm font-semibold shrink-0 transition"
          :class="
            normalizedSlug === 'bold'
              ? 'uppercase font-black text-slate-950 hover:underline'
              : normalizedSlug === 'dark-theme'
                ? 'font-mono text-xs text-primary-300 hover:underline'
                : 'text-primary-600 hover:underline'
          "
        >
          &larr; All Jobs
        </NuxtLink>
      </div>

      <!-- Loading Skeleton -->
      <div v-if="pending" class="p-8 animate-pulse space-y-4" :class="cardClass">
        <div class="h-8 bg-current opacity-15 rounded w-2/3" />
        <div class="h-4 bg-current opacity-10 rounded w-1/3" />
        <div class="h-32 bg-current opacity-10 rounded" />
      </div>

      <!-- Loaded Job Details -->
      <template v-else-if="job">
        <!-- HERO BANNER VARIATIONS (Theme-Specific Top Header Bands) -->
        <!-- 1. CREATIVE TOP HERO BANNER -->
        <div
          v-if="normalizedSlug === 'creative'"
          class="rounded-[2rem] bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white p-7 md:p-10 shadow-xl space-y-6"
        >
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="flex items-start gap-4">
              <img
                v-if="job.employer?.logo_url"
                :src="job.employer.logo_url"
                :alt="job.display_company_name"
                class="w-16 h-16 rounded-2xl object-contain bg-white p-1.5 border-2 border-white/30 shrink-0"
              />
              <div
                v-else
                class="w-16 h-16 rounded-2xl bg-white/20 border border-white/30 text-white font-extrabold text-lg flex items-center justify-center shrink-0"
              >
                {{ companyInitials }}
              </div>
              <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                  <span
                    class="px-3 py-0.5 rounded-full bg-white/20 text-white text-xs font-bold backdrop-blur-xs"
                  >
                    {{ job.industry?.name || 'Featured Role' }}
                  </span>
                  <span
                    v-if="job.is_urgent"
                    class="px-3 py-0.5 rounded-full bg-rose-500 text-white text-xs font-bold"
                  >
                    Urgent
                  </span>
                </div>
                <h1 class="text-2xl md:text-4xl font-extrabold text-white" :style="headingStyle">
                  {{ job.title }}
                </h1>
                <p class="text-sm text-white/85">
                  {{ job.display_company_name }} &bull; {{ formattedLocation }}
                </p>
              </div>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
              <span
                class="px-4 py-2 rounded-full bg-white/15 text-white text-xs font-bold backdrop-blur-xs"
              >
                {{ formattedSalary }}
              </span>
              <a
                href="#apply-panel"
                class="px-6 py-2.5 rounded-full bg-white text-slate-900 hover:bg-primary-50 text-xs font-extrabold transition"
              >
                Apply Now &rarr;
              </a>
            </div>
          </div>
        </div>

        <!-- 2. BOLD TOP BRUTALIST POSTER -->
        <div
          v-else-if="normalizedSlug === 'bold'"
          class="bg-amber-300 border-4 border-slate-950 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)] p-6 md:p-8 space-y-5"
        >
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2">
              <div class="flex flex-wrap gap-2">
                <span
                  class="px-2.5 py-0.5 bg-slate-950 text-amber-300 text-xs font-black uppercase"
                >
                  {{ job.industry?.name || 'OPEN ROLE' }}
                </span>
                <span
                  v-if="job.is_urgent"
                  class="px-2.5 py-0.5 bg-rose-600 text-white text-xs font-black uppercase"
                >
                  URGENT
                </span>
              </div>
              <h1
                class="text-3xl md:text-5xl font-black uppercase text-slate-950 leading-none"
                :style="headingStyle"
              >
                {{ job.title }}
              </h1>
              <p class="text-sm font-bold text-slate-900">
                {{ job.display_company_name }} // {{ formattedLocation }}
              </p>
            </div>
            <a
              href="#apply-panel"
              class="px-6 py-3 bg-slate-950 hover:bg-white text-amber-300 hover:text-slate-950 border-4 border-slate-950 text-xs font-black uppercase tracking-wider shrink-0 transition"
            >
              APPLY NOW &rarr;
            </a>
          </div>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 border-t-4 border-slate-950">
            <div class="bg-white border-2 border-slate-950 p-3">
              <span class="block text-[10px] font-black uppercase text-slate-500">Type</span>
              <span class="text-xs font-black uppercase text-slate-950">{{
                formattedJobType
              }}</span>
            </div>
            <div class="bg-white border-2 border-slate-950 p-3">
              <span class="block text-[10px] font-black uppercase text-slate-500">Experience</span>
              <span class="text-xs font-black uppercase text-slate-950">{{
                formattedExperience
              }}</span>
            </div>
            <div class="bg-white border-2 border-slate-950 p-3">
              <span class="block text-[10px] font-black uppercase text-slate-500">Salary</span>
              <span class="text-xs font-black uppercase text-slate-950">{{ formattedSalary }}</span>
            </div>
            <div class="bg-white border-2 border-slate-950 p-3">
              <span class="block text-[10px] font-black uppercase text-slate-500">Openings</span>
              <span class="text-xs font-black uppercase text-slate-950"
                >{{ job.vacancies || 1 }} Seat(s)</span
              >
            </div>
          </div>
        </div>

        <!-- 3. CLASSIC CENTERED BROADSHEET MASTHEAD -->
        <div
          v-else-if="normalizedSlug === 'classic'"
          class="bg-white border-y-2 border-stone-300 py-8 px-6 text-center space-y-4"
        >
          <div class="inline-flex items-center justify-center gap-3">
            <span class="w-8 h-px bg-primary-700/40" />
            <span class="text-xs font-sans uppercase tracking-[0.22em] text-primary-700 font-bold">
              {{ job.industry?.name || 'Appointment Brief' }}
            </span>
            <span class="w-8 h-px bg-primary-700/40" />
          </div>
          <h1
            class="text-3xl md:text-5xl font-serif font-bold text-stone-900"
            :style="headingStyle"
          >
            {{ job.title }}
          </h1>
          <p class="text-sm font-serif italic text-stone-600">
            Offered by {{ job.display_company_name }}
            <span v-if="job.employer?.is_verified"> &bull; Verified Organization</span>
          </p>
          <div
            class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 pt-3 border-t border-stone-200 text-xs font-sans text-stone-700"
          >
            <span><strong>Location:</strong> {{ formattedLocation }}</span>
            <span><strong>Experience:</strong> {{ formattedExperience }}</span>
            <span><strong>Format:</strong> {{ formattedJobType }}</span>
            <span><strong>Compensation:</strong> {{ formattedSalary }}</span>
          </div>
        </div>

        <!-- 4. LIGHT THEME CENTERED SKY CAPSULE HERO -->
        <div
          v-else-if="normalizedSlug === 'light-theme'"
          class="rounded-3xl bg-gradient-to-b from-sky-50 to-white border border-sky-100 p-7 md:p-9 text-center shadow-sm space-y-4"
        >
          <div class="flex justify-center">
            <img
              v-if="job.employer?.logo_url"
              :src="job.employer.logo_url"
              :alt="job.display_company_name"
              class="w-16 h-16 rounded-full object-contain bg-white p-1.5 border border-sky-100 shadow-xs"
            />
            <div
              v-else
              class="w-16 h-16 rounded-full bg-sky-100 text-primary-700 font-bold text-lg flex items-center justify-center"
            >
              {{ companyInitials }}
            </div>
          </div>
          <div>
            <span
              class="inline-block px-3 py-1 rounded-full bg-white border border-sky-100 text-xs font-semibold text-primary-600 mb-2"
            >
              {{ job.display_company_name }}
            </span>
            <h1 class="text-3xl md:text-4xl font-bold text-slate-900" :style="headingStyle">
              {{ job.title }}
            </h1>
          </div>
          <div class="flex flex-wrap justify-center gap-2 text-xs">
            <span class="px-3.5 py-1 rounded-full bg-white border border-sky-100 text-slate-700">
              {{ formattedLocation }}
            </span>
            <span class="px-3.5 py-1 rounded-full bg-white border border-sky-100 text-slate-700">
              {{ formattedExperience }}
            </span>
            <span class="px-3.5 py-1 rounded-full bg-white border border-sky-100 text-slate-700">
              {{ formattedJobType }}
            </span>
            <span class="px-3.5 py-1 rounded-full bg-sky-50 text-primary-700 font-bold">
              {{ formattedSalary }}
            </span>
          </div>
        </div>

        <!-- 5. DARK THEME TELEMETRY BANNER -->
        <div
          v-else-if="normalizedSlug === 'dark-theme'"
          class="rounded-2xl bg-slate-900/95 border border-slate-800 p-6 md:p-8 space-y-5"
        >
          <div
            class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-800"
          >
            <span class="inline-flex items-center gap-2 font-mono text-xs text-primary-300">
              <span class="w-2 h-2 rounded-full bg-emerald-400" />
              ROLE_SPEC_{{ String(job.id).padStart(3, '0') }}
            </span>
            <span class="font-mono text-xs text-slate-400">
              {{ job.vacancies || 1 }} openings &bull; {{ job.views_count || 0 }} views
            </span>
          </div>
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
              <img
                v-if="job.employer?.logo_url"
                :src="job.employer.logo_url"
                :alt="job.display_company_name"
                class="w-14 h-14 rounded-xl object-contain bg-white p-1 border border-slate-700 shrink-0"
              />
              <div
                v-else
                class="w-14 h-14 rounded-xl bg-primary-500/15 border border-primary-500/30 text-primary-300 font-mono font-bold flex items-center justify-center shrink-0"
              >
                {{ companyInitials }}
              </div>
              <div>
                <h1 class="text-2xl md:text-3xl font-bold text-white" :style="headingStyle">
                  {{ job.title }}
                </h1>
                <p class="text-sm text-slate-400 mt-0.5">{{ job.display_company_name }}</p>
              </div>
            </div>
            <a
              href="#apply-panel"
              class="px-5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-500 text-white text-xs font-mono font-bold shrink-0 text-center"
            >
              APPLY_NOW &rarr;
            </a>
          </div>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
            <div class="rounded-xl bg-slate-950/80 border border-slate-800 p-3 font-mono">
              <span class="block text-[10px] text-slate-500 uppercase">Location</span>
              <span class="text-xs text-slate-200">{{ formattedLocation }}</span>
            </div>
            <div class="rounded-xl bg-slate-950/80 border border-slate-800 p-3 font-mono">
              <span class="block text-[10px] text-slate-500 uppercase">Experience</span>
              <span class="text-xs text-slate-200">{{ formattedExperience }}</span>
            </div>
            <div class="rounded-xl bg-slate-950/80 border border-slate-800 p-3 font-mono">
              <span class="block text-[10px] text-slate-500 uppercase">Contract</span>
              <span class="text-xs text-slate-200">{{ formattedJobType }}</span>
            </div>
            <div class="rounded-xl bg-slate-950/80 border border-slate-800 p-3 font-mono">
              <span class="block text-[10px] text-slate-500 uppercase">Compensation</span>
              <span class="text-xs text-primary-300">{{ formattedSalary }}</span>
            </div>
          </div>
        </div>

        <!-- 6. CORPORATE THEME SHARP ENTERPRISE SPEC HEADER -->
        <div
          v-else-if="normalizedSlug === 'corporate-theme'"
          class="bg-white border border-slate-300 border-t-4 border-t-primary-700"
        >
          <div
            class="p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-300"
          >
            <div>
              <span class="block text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700">
                Requisition Dossier REQ-{{ String(job.id).padStart(3, '0') }}
              </span>
              <h1 class="text-2xl md:text-3xl font-bold text-slate-950 mt-1" :style="headingStyle">
                {{ job.title }}
              </h1>
              <p class="text-xs font-semibold text-slate-600 mt-1">
                {{ job.display_company_name }}
                <span v-if="job.industry?.name"> &bull; {{ job.industry.name }}</span>
              </p>
            </div>
            <span
              class="px-4 py-2 bg-slate-100 border border-slate-300 text-xs font-bold text-slate-900 shrink-0"
            >
              {{ formattedSalary }}
            </span>
          </div>
          <div class="grid grid-cols-2 sm:grid-cols-4 bg-slate-300 gap-px">
            <div class="bg-slate-50 p-3.5">
              <span class="block text-[10px] font-bold uppercase text-slate-500">Location</span>
              <span class="text-xs font-bold text-slate-900">{{ formattedLocation }}</span>
            </div>
            <div class="bg-slate-50 p-3.5">
              <span class="block text-[10px] font-bold uppercase text-slate-500">Experience</span>
              <span class="text-xs font-bold text-slate-900">{{ formattedExperience }}</span>
            </div>
            <div class="bg-slate-50 p-3.5">
              <span class="block text-[10px] font-bold uppercase text-slate-500">Format</span>
              <span class="text-xs font-bold text-slate-900">{{ formattedJobType }}</span>
            </div>
            <div class="bg-slate-50 p-3.5">
              <span class="block text-[10px] font-bold uppercase text-slate-500">Headcount</span>
              <span class="text-xs font-bold text-slate-900">{{ job.vacancies || 1 }} Seat(s)</span>
            </div>
          </div>
        </div>

        <!-- 7. PROFESSIONAL THEME LEFT-ACCENTED EXECUTIVE HEADER BAND -->
        <div
          v-else-if="normalizedSlug === 'professional'"
          class="bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-r-xl p-6 md:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-xs"
        >
          <div class="flex items-start gap-4">
            <img
              v-if="job.employer?.logo_url"
              :src="job.employer.logo_url"
              :alt="job.display_company_name"
              class="w-14 h-14 rounded-lg object-contain bg-white p-1 border border-slate-200 shrink-0"
            />
            <div
              v-else
              class="w-14 h-14 rounded-lg bg-slate-100 text-slate-800 font-bold flex items-center justify-center shrink-0"
            >
              {{ companyInitials }}
            </div>
            <div>
              <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-primary-700">
                {{ job.industry?.name || 'Executive Practice' }}
              </span>
              <h1
                class="text-2xl md:text-3xl font-bold text-slate-900 mt-0.5"
                :style="headingStyle"
              >
                {{ job.title }}
              </h1>
              <p class="text-xs text-slate-500 mt-1">
                {{ job.display_company_name }} &bull; {{ formattedLocation }} &bull;
                {{ formattedJobType }}
              </p>
            </div>
          </div>
          <div
            class="lg:text-right border-t lg:border-t-0 lg:border-l border-slate-200 pt-4 lg:pt-0 lg:pl-6 shrink-0"
          >
            <span class="block text-xs text-slate-500">Compensation Package</span>
            <span class="block text-base font-bold text-slate-900">{{ formattedSalary }}</span>
            <span class="block text-[11px] text-primary-700 font-semibold mt-0.5">
              {{ formattedExperience }} &bull; {{ job.vacancies || 1 }} opening(s)
            </span>
          </div>
        </div>

        <!-- MAIN WORKSPACE GRID (Sidebar Left on Modern & Corporate; Sidebar Right elsewhere) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          <!-- Primary Content Column -->
          <div class="lg:col-span-8 space-y-6">
            <!-- Integrated Header for Default & Modern themes -->
            <div
              v-if="normalizedSlug === 'default-theme' || normalizedSlug === 'modern'"
              class="space-y-5"
              :class="
                normalizedSlug === 'modern'
                  ? 'pb-6 border-b border-zinc-200'
                  : 'p-6 md:p-8 ' + cardClass
              "
              :style="normalizedSlug === 'modern' ? {} : cardSurfaceStyle"
            >
              <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-center gap-4">
                  <img
                    v-if="job.employer?.logo_url"
                    :src="job.employer.logo_url"
                    :alt="job.display_company_name"
                    class="w-14 h-14 rounded-xl object-contain bg-white p-1 border border-current/15 shrink-0"
                  />
                  <div
                    v-else
                    class="w-14 h-14 rounded-xl flex items-center justify-center font-bold shrink-0"
                    :class="profile.badgeClass"
                  >
                    {{ companyInitials }}
                  </div>
                  <div>
                    <span
                      v-if="job.industry?.name"
                      class="block text-[11px] font-bold uppercase tracking-wider text-primary-600"
                    >
                      {{ job.industry.name }}
                    </span>
                    <h1
                      class="text-2xl md:text-4xl"
                      :class="profile.headingClass"
                      :style="headingStyle"
                    >
                      {{ job.title }}
                    </h1>
                    <p class="text-sm mt-1" :class="profile.mutedTextClass">
                      {{ job.display_company_name }}
                      <span
                        v-if="job.employer?.is_verified"
                        class="ml-2 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 text-xs font-semibold"
                      >
                        Verified
                      </span>
                    </p>
                  </div>
                </div>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-if="job.is_urgent"
                    class="px-3 py-1 rounded-full bg-rose-500/15 text-rose-600 text-xs font-bold"
                  >
                    Urgent Hiring
                  </span>
                  <span
                    v-if="job.is_featured"
                    class="px-3 py-1 text-xs font-bold"
                    :class="profile.badgeClass"
                  >
                    Featured
                  </span>
                </div>
              </div>

              <div
                class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-4 border-t text-sm"
                :class="profile.dividerClass"
              >
                <div>
                  <span class="block text-xs" :class="profile.mutedTextClass">Location</span>
                  <span class="font-semibold" :class="profile.headingClass">{{
                    formattedLocation
                  }}</span>
                </div>
                <div>
                  <span class="block text-xs" :class="profile.mutedTextClass">Experience</span>
                  <span class="font-semibold" :class="profile.headingClass">{{
                    formattedExperience
                  }}</span>
                </div>
                <div>
                  <span class="block text-xs" :class="profile.mutedTextClass">Job Type</span>
                  <span class="font-semibold capitalize" :class="profile.headingClass">{{
                    formattedJobType
                  }}</span>
                </div>
                <div>
                  <span class="block text-xs" :class="profile.mutedTextClass">Compensation</span>
                  <span class="font-semibold" :class="profile.headingClass">{{
                    formattedSalary
                  }}</span>
                </div>
              </div>
            </div>

            <!-- Section Content Container (Unified Classic Broadsheet / Minimal Modern Stream / Carded Themes) -->
            <div :class="detailBodyWrapperClass">
              <div
                class="space-y-2.5"
                :class="[detailSectionBoxClass, cardFrameClass]"
                :style="cardSurfaceStyle"
              >
                <h2 class="text-lg" :class="detailHeadingClass">Job Description</h2>
                <div
                  class="text-sm leading-relaxed whitespace-pre-line"
                  :class="profile.bodyTextClass"
                >
                  {{ job.description }}
                </div>
              </div>

              <div
                v-if="job.responsibilities"
                class="space-y-2.5"
                :class="[detailSectionBoxClass, cardFrameClass]"
                :style="cardSurfaceStyle"
              >
                <h2 class="text-lg" :class="detailHeadingClass">Key Responsibilities</h2>
                <div
                  class="text-sm leading-relaxed whitespace-pre-line"
                  :class="profile.bodyTextClass"
                >
                  {{ job.responsibilities }}
                </div>
              </div>

              <div
                v-if="job.eligibility"
                class="space-y-2.5"
                :class="[detailSectionBoxClass, cardFrameClass]"
                :style="cardSurfaceStyle"
              >
                <h2 class="text-lg" :class="detailHeadingClass">Eligibility &amp; Requirements</h2>
                <div
                  class="text-sm leading-relaxed whitespace-pre-line"
                  :class="profile.bodyTextClass"
                >
                  {{ job.eligibility }}
                </div>
              </div>

              <div
                v-if="job.skills && job.skills.length > 0"
                class="space-y-3"
                :class="[detailSectionBoxClass, cardFrameClass]"
                :style="cardSurfaceStyle"
              >
                <h3 class="text-base font-bold" :class="detailHeadingClass">Required Skills</h3>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="sk in job.skills"
                    :key="sk.id"
                    class="px-3 py-1 text-xs font-semibold"
                    :class="profile.badgeClass"
                  >
                    {{ sk.name }}
                  </span>
                </div>
              </div>

              <div
                v-if="job.benefits && job.benefits.length > 0"
                class="space-y-3"
                :class="[detailSectionBoxClass, cardFrameClass]"
                :style="cardSurfaceStyle"
              >
                <h3 class="text-base font-bold" :class="detailHeadingClass">
                  Perks &amp; Benefits
                </h3>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="ben in job.benefits"
                    :key="ben"
                    class="px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-600 text-xs font-semibold capitalize"
                  >
                    {{ String(ben).replace(/_/g, ' ') }}
                  </span>
                </div>
              </div>

              <div
                v-if="job.screening_questions && job.screening_questions.length > 0"
                class="space-y-3"
                :class="[detailSectionBoxClass, cardFrameClass]"
                :style="cardSurfaceStyle"
              >
                <h2 class="text-lg" :class="detailHeadingClass">
                  Screening Questions Asked Upon Application
                </h2>
                <ul class="space-y-2 text-sm" :class="profile.bodyTextClass">
                  <li
                    v-for="q in job.screening_questions"
                    :key="q.id"
                    class="flex items-start gap-2"
                  >
                    <span class="text-primary-600 font-bold">&bull;</span>
                    <span>
                      {{ q.question_text }}
                      <span v-if="q.is_required" class="text-xs text-rose-500 font-semibold">
                        (Required)
                      </span>
                    </span>
                  </li>
                </ul>
              </div>
            </div>
          </div>

          <!-- Action / Application Sidebar (Order changes per theme!) -->
          <aside
            id="apply-panel"
            class="lg:col-span-4 space-y-6 lg:sticky lg:top-24"
            :class="sidebarOrderClass"
          >
            <div
              class="p-6 space-y-4"
              :class="[sidebarPanelClass, cardFrameClass]"
              :style="cardSurfaceStyle"
            >
              <h3 class="text-lg" :class="detailHeadingClass">Interested in this role?</h3>
              <p class="text-xs" :class="profile.mutedTextClass">
                {{ job.vacancies }} opening(s) &bull; {{ job.views_count }} views
              </p>

              <ThemeAlertBanner variant="success" :message="applySuccess" />
              <ThemeAlertBanner variant="error" :message="applyError" />

              <template v-if="employeeToken">
                <button
                  v-if="!showApplyForm && !applySuccess"
                  type="button"
                  class="block w-full text-center py-3 text-sm cursor-pointer"
                  :class="buttonClass"
                  :style="buttonStyle"
                  @click="openApplyForm"
                >
                  {{ buttonText || 'Apply with Your Profile' }}
                </button>

                <form
                  v-if="showApplyForm && !applySuccess"
                  class="space-y-3 pt-2 border-t"
                  :class="profile.dividerClass"
                  @submit.prevent="submitApplication"
                >
                  <div v-if="candidateResumes.length > 0">
                    <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                      Attach Resume
                    </label>
                    <select
                      v-model="applyForm.resume_id"
                      class="w-full px-3 py-2 text-xs outline-none"
                      :class="selectClass"
                    >
                      <option :value="null">Use Default Profile Resume</option>
                      <option v-for="r in candidateResumes" :key="r.id" :value="r.id">
                        {{ r.title }}
                      </option>
                    </select>
                  </div>

                  <div v-for="sq in job.screening_questions || []" :key="sq.id">
                    <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                      {{ sq.question_text }}
                      <span v-if="sq.is_required" class="text-rose-500">*</span>
                    </label>
                    <select
                      v-if="sq.answer_type === 'select' && sq.options"
                      v-model="applyForm.screening_answers[sq.question_key]"
                      :required="sq.is_required"
                      class="w-full px-3 py-2 text-xs outline-none"
                      :class="selectClass"
                    >
                      <option value="">Select option</option>
                      <option v-for="opt in sq.options" :key="opt" :value="opt">{{ opt }}</option>
                    </select>
                    <input
                      v-else
                      v-model="applyForm.screening_answers[sq.question_key]"
                      :type="sq.answer_type === 'number' ? 'number' : 'text'"
                      :required="sq.is_required"
                      class="w-full px-3 py-2 text-xs outline-none"
                      :class="inputClass"
                    />
                  </div>

                  <div>
                    <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                      Cover Note
                    </label>
                    <textarea
                      v-model="applyForm.cover_note"
                      rows="3"
                      placeholder="Brief note for the hiring team..."
                      class="w-full px-3 py-2 text-xs outline-none"
                      :class="textareaClass"
                    />
                  </div>

                  <button
                    type="submit"
                    :disabled="applying"
                    class="w-full py-2.5 text-sm cursor-pointer disabled:opacity-60"
                    :class="buttonClass"
                    :style="buttonStyle"
                  >
                    {{ applying ? 'Submitting...' : 'Submit Application' }}
                  </button>
                </form>

                <button
                  type="button"
                  class="block w-full text-center py-2.5 text-sm transition cursor-pointer"
                  :class="profile.outlineBtnClass"
                  @click="toggleSaveJob"
                >
                  {{ isSaved ? 'Saved ✓ (Click to Unsave)' : 'Save Job for Later' }}
                </button>
              </template>

              <template v-else>
                <NuxtLink
                  :to="`/employee/login?redirect=/jobs/${job.slug}`"
                  class="block w-full text-center py-3 text-sm"
                  :class="buttonClass"
                  :style="buttonStyle"
                >
                  Sign In as Candidate to Apply
                </NuxtLink>
                <NuxtLink
                  to="/employee/register"
                  class="block w-full text-center py-2.5 text-sm transition"
                  :class="profile.outlineBtnClass"
                >
                  Create Candidate Profile
                </NuxtLink>
              </template>
            </div>

            <div
              v-if="job.allow_direct_call && job.direct_call"
              class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-6 space-y-2"
            >
              <h3 class="text-sm font-bold text-emerald-600 uppercase tracking-wider">
                Direct Recruiter Contact
              </h3>
              <p class="text-sm font-semibold" :class="profile.headingClass">
                {{ job.direct_call.recruiter_name }}
              </p>
              <a
                :href="`tel:${job.direct_call.recruiter_phone}`"
                class="block text-base font-extrabold text-emerald-600 hover:underline"
              >
                {{ job.direct_call.recruiter_phone }}
              </a>
              <p class="text-xs" :class="profile.mutedTextClass">
                Call Timing: {{ job.direct_call.call_timing }}
              </p>
            </div>

            <div
              v-if="job.employer"
              class="p-6 space-y-2"
              :class="[sidebarPanelClass, cardFrameClass]"
              :style="cardSurfaceStyle"
            >
              <h3 class="text-sm font-bold uppercase tracking-wider" :class="detailHeadingClass">
                About {{ job.employer.company_name }}
              </h3>
              <p
                v-if="job.employer.description"
                class="text-xs leading-relaxed"
                :class="profile.bodyTextClass"
              >
                {{ job.employer.description }}
              </p>
              <a
                v-if="job.employer.website"
                :href="job.employer.website"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-block text-xs font-semibold text-primary-600 hover:underline"
              >
                Visit Employer Website &rarr;
              </a>
            </div>
          </aside>
        </div>
      </template>

      <ThemeEmptyState
        v-else
        :theme-slug="normalizedSlug"
        title="Job Posting Not Found"
        description="This position may have been closed or removed."
        action-label="Browse Other Openings"
        action-to="/jobs"
      />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { useEmployeeAuth } from '~/composables/useEmployeeAuth';
import { portalFetch } from '~/utils/api';
import { normalizeThemeSlug } from '~/utils/themeTokens';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeBreadcrumb from './shared/ThemeBreadcrumb.vue';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';

const props = defineProps<{
  job: any;
  pending: boolean;
}>();

const route = useRoute();
const { token: employeeToken } = useEmployeeAuth();

const {
  isVisible,
  buttonText,
  containerStyle,
  headingStyle,
  buttonStyle,
  themeSlug,
  profile,
  cardClass,
  cardSurfaceStyle,
  cardFrameClass,
  inputClass,
  selectClass,
  textareaClass,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
} = useResolvedSectionTheme('job-details', {
  button_text: 'Apply with Your Profile',
});

const normalizedSlug = computed(() => normalizeThemeSlug(themeSlug.value));
const job = computed(() => props.job);

const companyInitials = computed(() =>
  String(job.value?.display_company_name || 'JP')
    .slice(0, 2)
    .toUpperCase(),
);

const formattedLocation = computed(() => {
  if (job.value?.location_text) return String(job.value.location_text);
  const parts = [job.value?.city?.name, job.value?.state?.name, job.value?.country?.name].filter(
    Boolean,
  );
  return parts.length > 0 ? parts.slice(0, 2).join(', ') : 'Remote';
});

const formattedExperience = computed(() => {
  const min = job.value?.exp_min_years;
  const max = job.value?.exp_max_years;
  if (min != null && max != null) return `${min} - ${max} Years`;
  if (min != null) return `${min}+ Years`;
  return 'Open';
});

const formattedJobType = computed(() => {
  const type = String(job.value?.employment_type || '').replace(/_/g, ' ');
  return job.value?.work_mode ? `${type} (${job.value.work_mode})` : type;
});

const formattedSalary = computed(() => {
  if (job.value?.hide_salary) return 'Disclosed in Interview';
  if (job.value?.salary_min || job.value?.salary_max) {
    return `${job.value.currency || ''} ${job.value.salary_min || 0} - ${job.value.salary_max || ''}`.trim();
  }
  return 'Open / Negotiable';
});

const sectionSurfaceClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'classic':
      return 'bg-stone-50 text-stone-900';
    case 'light-theme':
      return 'bg-sky-50/30 text-slate-900';
    default:
      return profile.value.pageBgClass;
  }
});

const sidebarOrderClass = computed(() =>
  normalizedSlug.value === 'modern' || normalizedSlug.value === 'corporate-theme'
    ? 'lg:order-first'
    : '',
);

const detailBodyWrapperClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'classic':
      return 'bg-white border border-stone-200 rounded-lg divide-y divide-stone-200 overflow-hidden';
    case 'modern':
      return 'divide-y divide-zinc-200 space-y-6';
    case 'corporate-theme':
      return 'bg-slate-300 border border-slate-300 grid grid-cols-1 gap-px';
    default:
      return 'space-y-5';
  }
});

const detailSectionBoxClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'classic':
      return 'p-6 md:p-8';
    case 'modern':
      return 'pt-6 first:pt-0';
    case 'corporate-theme':
      return 'bg-white p-6 md:p-7';
    case 'bold':
      return 'bg-white border-4 border-slate-950 p-6 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]';
    case 'creative':
      return 'rounded-3xl bg-white border-2 border-primary-100 p-6 md:p-7 shadow-sm';
    case 'light-theme':
      return 'rounded-3xl bg-white border border-sky-100 p-6 md:p-7 shadow-sm';
    case 'professional':
      return 'bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-r-xl p-6 shadow-xs';
    case 'dark-theme':
      return 'rounded-2xl bg-slate-900/90 border border-slate-800 p-6 md:p-7';
    default:
      return `${cardClass.value} p-6 md:p-7`;
  }
});

const sidebarPanelClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'bold':
      return 'bg-white border-4 border-slate-950 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]';
    case 'modern':
      return 'rounded-2xl bg-zinc-50 border border-zinc-200';
    case 'classic':
      return 'rounded-lg bg-white border-2 border-stone-300 shadow-sm';
    case 'light-theme':
      return 'rounded-3xl bg-white border border-sky-100 shadow-sm';
    case 'creative':
      return 'rounded-3xl bg-white border-2 border-primary-100 shadow-md';
    case 'professional':
      return 'rounded-r-xl bg-white border border-slate-200 border-l-4 border-l-primary-600 shadow-xs';
    case 'corporate-theme':
      return 'bg-white border border-slate-300 border-t-4 border-t-primary-700';
    default:
      return cardClass.value;
  }
});

const detailHeadingClass = computed(() =>
  normalizedSlug.value === 'classic'
    ? 'font-serif font-bold text-stone-900'
    : profile.value.headingClass,
);

const isSaved = ref(false);
const showApplyForm = ref(false);
const applying = ref(false);
const applySuccess = ref<string | null>(null);
const applyError = ref<string | null>(null);
const candidateResumes = ref<Array<Record<string, any>>>([]);

const applyForm = reactive({
  resume_id: null as number | null,
  cover_note: '',
  screening_answers: {} as Record<string, any>,
  referral_token: typeof route.query.ref === 'string' ? route.query.ref : '',
});

const openApplyForm = async () => {
  showApplyForm.value = true;
  if (employeeToken.value && candidateResumes.value.length === 0) {
    try {
      const res = await portalFetch<any>('/api/employee/resumes', { token: employeeToken.value });
      candidateResumes.value = res?.data || [];
    } catch {
      candidateResumes.value = [];
    }
  }
};

const submitApplication = async () => {
  if (!employeeToken.value || !job.value?.id) return;
  applying.value = true;
  applyError.value = null;
  try {
    const res = await portalFetch<any>(`/api/employee/jobs/${job.value.id}/apply`, {
      method: 'POST',
      token: employeeToken.value,
      body: { ...applyForm },
    });
    applySuccess.value = res?.message || 'Application submitted successfully.';
    showApplyForm.value = false;
  } catch (err: any) {
    applyError.value = err?.data?.message || 'Unable to submit application.';
  } finally {
    applying.value = false;
  }
};

const toggleSaveJob = async () => {
  if (!employeeToken.value || !job.value?.id) return;
  const res = await portalFetch<any>(`/api/employee/jobs/${job.value.id}/save`, {
    method: 'POST',
    token: employeeToken.value,
  });
  isSaved.value = Boolean(res?.saved);
};
</script>
