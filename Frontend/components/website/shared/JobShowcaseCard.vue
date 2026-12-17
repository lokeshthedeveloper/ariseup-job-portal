<template>
  <NuxtLink
    v-if="normalizedSlug === 'bold'"
    :to="`/jobs/${job.slug}`"
    class="group bg-white border-4 border-slate-950 rounded-none shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] hover:translate-x-0.5 hover:translate-y-0.5 hover:shadow-none transition flex flex-col justify-between overflow-hidden h-full"
    :class="cardFrameClass"
    :style="cardSurfaceStyle"
  >
    <!-- 1. BOLD THEME: Neo-brutalist black-bordered ticket card -->
    <div
      class="px-5 py-2.5 bg-amber-300 border-b-4 border-slate-950 flex items-center justify-between gap-2 text-xs font-black uppercase tracking-wider text-slate-950"
    >
      <span class="truncate">{{ job.industry?.name || 'Open Role' }}</span>
      <div class="flex items-center gap-1.5 shrink-0">
        <span
          v-if="showBadges && job.is_urgent"
          class="px-2 py-0.5 bg-rose-600 text-white text-[10px]"
        >
          Urgent
        </span>
        <span
          v-else-if="showBadges && job.is_featured"
          class="px-2 py-0.5 bg-slate-950 text-amber-300 text-[10px]"
        >
          Featured
        </span>
        <span>#{{ String(index + 1).padStart(2, '0') }}</span>
      </div>
    </div>

    <div
      class="p-5 flex-1 flex justify-between gap-4"
      :class="isList ? 'flex-col lg:flex-row lg:items-center' : 'flex-col'"
    >
      <div class="flex items-start gap-3.5 min-w-0">
        <img
          v-if="job.employer?.logo_url"
          :src="job.employer.logo_url"
          :alt="job.display_company_name"
          class="w-12 h-12 rounded-none object-contain bg-white p-1 border-2 border-slate-950 shrink-0"
        />
        <div
          v-else
          class="w-12 h-12 rounded-none bg-slate-950 text-amber-300 font-black text-sm flex items-center justify-center shrink-0"
        >
          {{ initials }}
        </div>
        <div class="min-w-0 space-y-1">
          <h3 class="text-lg font-black uppercase text-slate-950 leading-snug line-clamp-1">
            {{ job.title }}
          </h3>
          <p class="text-xs font-bold text-slate-700 truncate">
            {{ job.display_company_name }}
            <span v-if="locationLabel"> &bull; {{ locationLabel }}</span>
          </p>
          <div class="flex flex-wrap gap-1.5 pt-1.5 text-[11px] font-black uppercase">
            <span class="px-2 py-0.5 border-2 border-slate-950 bg-slate-100 text-slate-950">
              {{ formatLabel(job.employment_type) }}
            </span>
            <span class="px-2 py-0.5 border-2 border-slate-950 bg-white text-slate-950">
              {{ formatLabel(job.work_mode) }}
            </span>
            <span v-if="experienceLabel" class="px-2 py-0.5 bg-slate-950 text-white">
              {{ experienceLabel }}
            </span>
          </div>
        </div>
      </div>

      <div
        v-if="isList && job.skills && job.skills.length > 0"
        class="flex flex-wrap gap-1.5 shrink-0"
      >
        <span
          v-for="sk in job.skills.slice(0, 3)"
          :key="sk.id"
          class="px-2 py-0.5 text-[11px] font-bold uppercase border border-slate-950 text-slate-950"
        >
          {{ sk.name }}
        </span>
      </div>
    </div>

    <div
      class="px-5 py-3 border-t-4 border-slate-950 bg-slate-50 flex items-center justify-between gap-2 text-xs font-black uppercase"
    >
      <span class="text-slate-950 truncate">{{ salaryLabel }}</span>
      <span
        class="text-slate-950 group-hover:text-primary-700 inline-flex items-center gap-1 shrink-0"
      >
        Apply &rarr;
      </span>
    </div>
  </NuxtLink>

  <NuxtLink
    v-else-if="normalizedSlug === 'dark-theme'"
    :to="`/jobs/${job.slug}`"
    class="group rounded-2xl bg-slate-900/90 border border-slate-800 hover:border-primary-400 hover:shadow-xl hover:shadow-primary-500/10 transition flex flex-col justify-between overflow-hidden h-full"
    :class="[explicitCardOverride, cardFrameClass]"
    :style="cardSurfaceStyle"
  >
    <!-- 2. DARK THEME: Cyber-slate telemetry card with dark terminal header strip -->
    <div
      class="px-5 py-2.5 bg-slate-950/90 border-b border-slate-800 flex items-center justify-between gap-2 text-[11px] font-mono"
    >
      <span class="inline-flex items-center gap-2 text-primary-300 font-bold">
        <span class="w-2 h-2 rounded-full bg-emerald-400" />
        ROLE_{{ String(index + 1).padStart(2, '0') }}
      </span>
      <span class="text-slate-400 truncate">{{ job.industry?.name || 'Engineering' }}</span>
    </div>

    <div class="p-5 flex-1 space-y-4">
      <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3.5 min-w-0">
          <img
            v-if="job.employer?.logo_url"
            :src="job.employer.logo_url"
            :alt="job.display_company_name"
            class="w-11 h-11 rounded-xl object-contain bg-white p-1 border border-slate-700 shrink-0"
          />
          <div
            v-else
            class="w-11 h-11 rounded-xl bg-primary-500/15 border border-primary-500/30 text-primary-300 font-mono font-bold text-sm flex items-center justify-center shrink-0"
          >
            {{ initials }}
          </div>
          <div class="min-w-0">
            <h3
              class="text-base font-bold text-white group-hover:text-primary-300 transition truncate"
            >
              {{ job.title }}
            </h3>
            <p class="text-xs text-slate-400 truncate mt-0.5">
              {{ job.display_company_name }}
              <span v-if="locationLabel"> &middot; {{ locationLabel }}</span>
            </p>
          </div>
        </div>
        <span
          v-if="showBadges && (job.is_urgent || job.is_featured)"
          class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold shrink-0"
          :class="
            job.is_urgent
              ? 'bg-rose-500/20 border border-rose-500/40 text-rose-300'
              : 'bg-primary-500/20 border border-primary-400/40 text-primary-300'
          "
        >
          {{ job.is_urgent ? 'URGENT' : 'FEATURED' }}
        </span>
      </div>

      <div class="flex flex-wrap gap-1.5 text-[11px] font-mono">
        <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-200 border border-slate-700">
          {{ formatLabel(job.employment_type) }}
        </span>
        <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-200 border border-slate-700">
          {{ formatLabel(job.work_mode) }}
        </span>
        <span
          v-if="experienceLabel"
          class="px-2.5 py-1 rounded-lg bg-slate-800/60 text-slate-400 border border-slate-800"
        >
          {{ experienceLabel }}
        </span>
        <span
          v-for="sk in visibleSkills"
          :key="sk.id"
          class="px-2.5 py-1 rounded-lg bg-primary-500/10 text-primary-300 border border-primary-500/20"
        >
          {{ sk.name }}
        </span>
      </div>
    </div>

    <div
      class="px-5 py-3 border-t border-slate-800 bg-slate-950/50 flex items-center justify-between gap-3 text-xs font-mono"
    >
      <span class="text-slate-200 truncate">{{ salaryLabel }}</span>
      <span
        class="px-3 py-1 rounded-lg bg-primary-500/15 group-hover:bg-primary-600 text-primary-300 group-hover:text-white transition shrink-0"
      >
        Inspect &rarr;
      </span>
    </div>
  </NuxtLink>

  <NuxtLink
    v-else-if="normalizedSlug === 'corporate-theme'"
    :to="`/jobs/${job.slug}`"
    class="group bg-white hover:bg-primary-50/30 border-l-4 border-l-transparent hover:border-l-primary-700 rounded-none transition flex flex-col justify-between gap-4 h-full"
    :class="[
      matrixCell
        ? 'border-t-4 border-t-primary-700'
        : 'border border-slate-300 border-t-4 border-t-primary-700 shadow-xs',
      explicitCardOverride,
      layout === 'compact' ? 'p-4' : 'p-5',
      cardFrameClass,
    ]"
    :style="cardSurfaceStyle"
  >
    <!-- 3. CORPORATE THEME: Seamless requisition ledger cell -->
    <div class="space-y-3.5">
      <div
        class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500"
      >
        <span class="truncate">
          REQ-{{ String(job.id).padStart(3, '0') }} &bull; {{ job.industry?.name || 'General' }}
        </span>
        <span
          v-if="showBadges && (job.is_urgent || job.is_featured)"
          class="px-2 py-0.5 text-[10px] font-bold"
          :class="job.is_urgent ? 'bg-rose-100 text-rose-700' : 'bg-primary-50 text-primary-800'"
        >
          {{ job.is_urgent ? 'Priority' : 'Featured' }}
        </span>
        <span v-else-if="job.vacancies" class="text-slate-600">{{ job.vacancies }} Openings</span>
      </div>

      <div
        class="flex justify-between gap-4"
        :class="isList ? 'flex-col lg:flex-row lg:items-center' : 'flex-col'"
      >
        <div class="flex items-start gap-3.5 min-w-0">
          <img
            v-if="job.employer?.logo_url"
            :src="job.employer.logo_url"
            :alt="job.display_company_name"
            class="w-11 h-11 rounded-none object-contain bg-white p-1 border border-slate-300 shrink-0"
          />
          <div
            v-else
            class="w-11 h-11 rounded-none bg-slate-100 border border-slate-300 text-primary-800 font-bold text-xs flex items-center justify-center shrink-0"
          >
            {{ initials }}
          </div>
          <div class="min-w-0">
            <h3
              class="text-base font-bold text-slate-900 group-hover:text-primary-700 transition truncate"
            >
              {{ job.title }}
            </h3>
            <p class="text-xs font-semibold text-slate-600 truncate mt-0.5">
              {{ job.display_company_name }}
            </p>
          </div>
        </div>

        <div
          class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-[11px] bg-slate-50 p-2.5 border border-slate-200"
        >
          <div>
            <span class="block text-[10px] uppercase tracking-wider text-slate-400">Type</span>
            <span class="font-bold text-slate-800">{{ formatLabel(job.employment_type) }}</span>
          </div>
          <div>
            <span class="block text-[10px] uppercase tracking-wider text-slate-400">Mode</span>
            <span class="font-bold text-slate-800">{{ formatLabel(job.work_mode) }}</span>
          </div>
          <div class="col-span-2 sm:col-span-1">
            <span class="block text-[10px] uppercase tracking-wider text-slate-400">Location</span>
            <span class="font-bold text-slate-800 truncate block">{{
              locationLabel || 'Flexible'
            }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="pt-3 border-t border-slate-200 flex items-center justify-between gap-3 text-xs">
      <span class="font-bold text-slate-900 truncate">{{ salaryLabel }}</span>
      <span
        class="px-3 py-1 bg-slate-900 group-hover:bg-primary-700 text-white font-bold uppercase tracking-wider text-[10px] transition shrink-0"
      >
        View Spec &rarr;
      </span>
    </div>
  </NuxtLink>

  <NuxtLink
    v-else-if="normalizedSlug === 'creative'"
    :to="`/jobs/${job.slug}`"
    class="group relative transition-all flex flex-col justify-between gap-4 overflow-hidden h-full"
    :class="[
      featuredSpotlight
        ? 'rounded-[2rem] bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white p-7 shadow-xl hover:-translate-y-0.5'
        : 'rounded-[1.75rem] bg-white border-2 border-primary-100 hover:border-primary-400 shadow-sm hover:shadow-xl hover:-translate-y-0.5',
      !featuredSpotlight && explicitCardOverride ? explicitCardOverride : '',
      !featuredSpotlight ? (layout === 'compact' ? 'p-4' : 'p-6') : '',
      cardFrameClass,
    ]"
    :style="cardSurfaceStyle"
  >
    <!-- 4. CREATIVE THEME: Gradient Spotlight Banner OR Vibrant Bento Tile -->
    <div
      v-if="!featuredSpotlight"
      class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-primary-500 via-secondary-500 to-primary-600"
    />

    <div
      class="flex justify-between gap-4 pt-1"
      :class="isList || featuredSpotlight ? 'flex-col lg:flex-row lg:items-center' : 'flex-col'"
    >
      <div class="flex items-start justify-between gap-3 flex-1 min-w-0">
        <div class="flex items-start gap-3.5 min-w-0">
          <img
            v-if="job.employer?.logo_url"
            :src="job.employer.logo_url"
            :alt="job.display_company_name"
            class="w-12 h-12 rounded-2xl object-contain bg-white p-1 shrink-0"
            :class="featuredSpotlight ? 'border-2 border-white/40' : 'border-2 border-primary-100'"
          />
          <div
            v-else
            class="w-12 h-12 rounded-2xl font-extrabold text-sm flex items-center justify-center shrink-0 shadow-sm"
            :class="
              featuredSpotlight
                ? 'bg-white/20 text-white backdrop-blur-xs border border-white/30'
                : 'bg-gradient-to-br from-primary-600 to-secondary-600 text-white'
            "
          >
            {{ initials }}
          </div>
          <div class="min-w-0">
            <span
              class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold"
              :class="
                featuredSpotlight
                  ? 'bg-white/20 text-white backdrop-blur-xs'
                  : 'bg-primary-50 text-primary-700'
              "
            >
              {{
                featuredSpotlight
                  ? `Spotlight • ${job.industry?.name || 'Featured Role'}`
                  : job.industry?.name || 'Featured Track'
              }}
            </span>
            <h3
              class="font-extrabold transition truncate mt-1"
              :class="
                featuredSpotlight
                  ? 'text-xl sm:text-2xl text-white'
                  : 'text-lg text-slate-900 group-hover:text-primary-700'
              "
            >
              {{ job.title }}
            </h3>
            <p
              class="text-xs font-medium truncate"
              :class="featuredSpotlight ? 'text-white/80' : 'text-slate-500'"
            >
              {{ job.display_company_name }}
              <span v-if="locationLabel"> &bull; {{ locationLabel }}</span>
            </p>
          </div>
        </div>

        <span
          v-if="showBadges && (job.is_urgent || job.is_featured)"
          class="px-2.5 py-1 rounded-full text-[11px] font-extrabold shrink-0"
          :class="
            featuredSpotlight
              ? 'bg-white text-primary-700'
              : job.is_urgent
                ? 'bg-rose-100 text-rose-700'
                : 'bg-gradient-to-r from-primary-600 to-secondary-600 text-white'
          "
        >
          {{ job.is_urgent ? 'Urgent' : 'Featured' }}
        </span>
      </div>

      <div class="flex flex-wrap gap-1.5 text-xs shrink-0">
        <span
          class="px-3 py-1 rounded-full font-semibold"
          :class="featuredSpotlight ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-700'"
        >
          {{ formatLabel(job.employment_type) }}
        </span>
        <span
          class="px-3 py-1 rounded-full font-semibold"
          :class="featuredSpotlight ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-700'"
        >
          {{ formatLabel(job.work_mode) }}
        </span>
        <span
          v-if="experienceLabel"
          class="px-3 py-1 rounded-full font-semibold"
          :class="
            featuredSpotlight ? 'bg-white/15 text-white' : 'bg-secondary-50 text-secondary-700'
          "
        >
          {{ experienceLabel }}
        </span>
        <span
          v-for="sk in visibleSkills"
          :key="sk.id"
          class="px-3 py-1 rounded-full font-semibold"
          :class="featuredSpotlight ? 'bg-white/20 text-white' : 'bg-primary-50 text-primary-700'"
        >
          {{ sk.name }}
        </span>
      </div>
    </div>

    <div
      class="pt-3.5 border-t flex items-center justify-between gap-3"
      :class="featuredSpotlight ? 'border-white/20' : 'border-primary-100/80'"
    >
      <span
        class="text-xs font-extrabold truncate"
        :class="featuredSpotlight ? 'text-white' : 'text-slate-800'"
      >
        {{ salaryLabel }}
      </span>
      <span
        class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition shrink-0"
        :class="
          featuredSpotlight
            ? 'bg-white text-slate-900 group-hover:bg-primary-50'
            : 'bg-primary-50 group-hover:bg-primary-600 text-primary-700 group-hover:text-white'
        "
      >
        Explore Role &rarr;
      </span>
    </div>
  </NuxtLink>

  <NuxtLink
    v-else-if="normalizedSlug === 'classic'"
    :to="`/jobs/${job.slug}`"
    class="group transition-all flex justify-between gap-4"
    :class="[
      sheetRow
        ? 'p-5 md:px-7 bg-white hover:bg-stone-50/90 flex-col md:flex-row md:items-center'
        : 'relative rounded-lg bg-white border border-stone-200 hover:border-primary-700 shadow-sm hover:shadow-md flex-col p-6 h-full',
      cardFrameClass,
    ]"
    :style="cardSurfaceStyle"
  >
    <!-- 5. CLASSIC THEME: Broadsheet Ledger Row (non-slider) OR Editorial Card (slider) -->
    <div class="flex items-start gap-4 min-w-0 flex-1">
      <span
        v-if="sheetRow"
        class="font-serif italic text-base font-bold text-primary-700 w-9 pt-0.5 shrink-0"
      >
        {{ String(index + 1).padStart(2, '0') }}.
      </span>
      <img
        v-if="job.employer?.logo_url"
        :src="job.employer.logo_url"
        :alt="job.display_company_name"
        class="w-11 h-11 rounded-md object-contain bg-stone-50 p-1 border border-stone-300 shrink-0"
      />
      <div
        v-else
        class="w-11 h-11 rounded-md bg-stone-50 border border-stone-300 text-primary-800 font-serif font-bold text-sm flex items-center justify-center shrink-0 group-hover:bg-primary-700 group-hover:text-white transition"
      >
        {{ initials }}
      </div>
      <div class="min-w-0 space-y-1">
        <div class="flex items-center flex-wrap gap-2">
          <span class="text-[11px] font-serif italic text-primary-700">
            {{ job.industry?.name || 'General Practice' }}
          </span>
          <span
            v-if="showBadges && (job.is_urgent || job.is_featured)"
            class="px-2 py-0.5 rounded-sm bg-stone-100 border border-stone-300 text-[10px] font-semibold text-stone-800"
          >
            {{ job.is_urgent ? 'Priority' : 'Featured' }}
          </span>
        </div>
        <h3
          class="text-lg font-serif font-bold text-stone-900 group-hover:text-primary-700 transition truncate"
        >
          {{ job.title }}
        </h3>
        <p class="text-xs text-stone-600 truncate">
          {{ job.display_company_name }}
          <span v-if="locationLabel"> &bull; {{ locationLabel }}</span>
          <span> &bull; {{ formatLabel(job.employment_type) }}</span>
          <span> &bull; {{ formatLabel(job.work_mode) }}</span>
          <span v-if="experienceLabel"> &bull; {{ experienceLabel }}</span>
        </p>
      </div>
    </div>

    <div
      class="flex items-center justify-between gap-4 shrink-0"
      :class="
        sheetRow
          ? 'md:flex-col md:items-end md:pl-6 md:border-l md:border-stone-200 pt-2 md:pt-0 border-t md:border-t-0 border-stone-100'
          : 'pt-3 border-t border-stone-200'
      "
    >
      <span class="text-xs font-semibold text-stone-800 truncate">{{ salaryLabel }}</span>
      <span
        class="text-xs font-sans font-bold uppercase tracking-wider text-primary-700 group-hover:underline shrink-0"
      >
        Browse Position &rarr;
      </span>
    </div>
  </NuxtLink>

  <NuxtLink
    v-else-if="normalizedSlug === 'light-theme'"
    :to="`/jobs/${job.slug}`"
    class="group rounded-3xl bg-white border border-sky-100 shadow-sm hover:shadow-lg hover:border-primary-300 transition-all flex justify-between gap-4"
    :class="[
      compactHorizontal ? 'flex-col md:flex-row md:items-center px-6 py-4' : 'flex-col p-6 h-full',
      explicitCardOverride,
      cardFrameClass,
    ]"
    :style="cardSurfaceStyle"
  >
    <!-- 6. LIGHT THEME: Floating Pastel Horizontal Pill Strip (non-slider) OR Capsule Card (slider) -->
    <div class="flex items-center gap-4 min-w-0 flex-1">
      <img
        v-if="job.employer?.logo_url"
        :src="job.employer.logo_url"
        :alt="job.display_company_name"
        class="w-12 h-12 rounded-full object-contain bg-sky-50 p-1 border border-sky-100 shrink-0"
      />
      <div
        v-else
        class="w-12 h-12 rounded-full bg-sky-50 border border-sky-100 text-primary-700 font-bold text-sm flex items-center justify-center shrink-0"
      >
        {{ initials }}
      </div>
      <div class="min-w-0 space-y-1">
        <div class="flex items-center flex-wrap gap-2">
          <h3
            class="text-base font-bold text-slate-900 group-hover:text-primary-600 transition truncate"
          >
            {{ job.title }}
          </h3>
          <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-semibold">
            {{ job.industry?.name || 'Open Role' }}
          </span>
        </div>
        <p class="text-xs text-slate-500 truncate">
          {{ job.display_company_name }}
          <span v-if="locationLabel"> &bull; {{ locationLabel }}</span>
        </p>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <span class="px-3 py-1 rounded-full bg-sky-50/70 text-slate-700 text-xs font-medium">
        {{ formatLabel(job.employment_type) }}
      </span>
      <span class="px-3 py-1 rounded-full bg-sky-50/70 text-slate-700 text-xs font-medium">
        {{ formatLabel(job.work_mode) }}
      </span>
      <span
        v-for="sk in visibleSkills.slice(0, 2)"
        :key="sk.id"
        class="px-3 py-1 rounded-full bg-primary-50/70 text-primary-700 text-xs font-medium"
      >
        {{ sk.name }}
      </span>
    </div>

    <div
      class="flex items-center justify-between gap-3 shrink-0"
      :class="
        compactHorizontal
          ? 'md:pl-4 md:border-l md:border-sky-100 pt-2 md:pt-0 border-t md:border-t-0 border-sky-100'
          : 'pt-3 border-t border-sky-100'
      "
    >
      <span class="text-xs font-semibold text-slate-700 truncate">{{ salaryLabel }}</span>
      <span
        class="px-4 py-1.5 rounded-full bg-sky-50 group-hover:bg-primary-600 text-primary-700 group-hover:text-white text-xs font-semibold transition shrink-0"
      >
        Apply &rarr;
      </span>
    </div>
  </NuxtLink>

  <NuxtLink
    v-else-if="normalizedSlug === 'modern'"
    :to="`/jobs/${job.slug}`"
    class="group rounded-2xl bg-zinc-50/85 hover:bg-white border border-zinc-200/90 hover:border-zinc-950 hover:shadow-lg transition-all flex justify-between gap-4 h-full"
    :class="[
      compactHorizontal ? 'flex-col sm:flex-row sm:items-center p-5' : 'flex-col p-5',
      explicitCardOverride,
      cardFrameClass,
    ]"
    :style="cardSurfaceStyle"
  >
    <!-- 7. MODERN THEME: Crisp horizontal monochrome zinc strip inside 4/8 split or slider -->
    <div class="flex items-start gap-3.5 min-w-0 flex-1">
      <img
        v-if="job.employer?.logo_url"
        :src="job.employer.logo_url"
        :alt="job.display_company_name"
        class="w-11 h-11 rounded-xl object-contain bg-white p-1 border border-zinc-200 shrink-0"
      />
      <div
        v-else
        class="w-11 h-11 rounded-xl bg-white border border-zinc-200 text-zinc-900 font-extrabold text-xs flex items-center justify-center shrink-0 group-hover:bg-primary-600 group-hover:text-white group-hover:border-primary-600 transition"
      >
        {{ initials }}
      </div>
      <div class="min-w-0 space-y-1.5">
        <div class="flex items-center flex-wrap gap-2">
          <h3 class="text-base font-extrabold text-zinc-950 truncate">
            {{ job.title }}
          </h3>
          <span
            v-if="showBadges && (job.is_urgent || job.is_featured)"
            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-zinc-950 text-white"
          >
            {{ job.is_urgent ? 'Urgent' : 'Featured' }}
          </span>
        </div>
        <p class="text-xs text-zinc-500 truncate">
          {{ job.display_company_name }}
          <span v-if="job.industry?.name"> &middot; {{ job.industry.name }}</span>
          <span v-if="locationLabel"> &middot; {{ locationLabel }}</span>
        </p>
        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
          <span
            class="px-2.5 py-0.5 rounded-full bg-white border border-zinc-200 text-zinc-700 font-semibold"
          >
            {{ formatLabel(job.employment_type) }}
          </span>
          <span
            class="px-2.5 py-0.5 rounded-full bg-white border border-zinc-200 text-zinc-700 font-semibold"
          >
            {{ formatLabel(job.work_mode) }}
          </span>
          <span
            v-for="sk in visibleSkills"
            :key="sk.id"
            class="px-2.5 py-0.5 rounded-full bg-zinc-200/70 text-zinc-800 font-medium"
          >
            {{ sk.name }}
          </span>
        </div>
      </div>
    </div>

    <div
      class="flex items-center justify-between gap-3 shrink-0"
      :class="
        compactHorizontal
          ? 'sm:flex-col sm:items-end sm:border-l sm:border-zinc-200/80 sm:pl-5 pt-3 sm:pt-0 border-t sm:border-t-0 border-zinc-200/80'
          : 'pt-3 border-t border-zinc-200/80'
      "
    >
      <div class="min-w-0" :class="compactHorizontal ? 'sm:text-right' : ''">
        <span class="block text-xs font-bold text-zinc-900 truncate">{{ salaryLabel }}</span>
        <span v-if="experienceLabel" class="block text-[11px] text-zinc-400">
          {{ experienceLabel }}
        </span>
      </div>
      <span
        class="w-8 h-8 rounded-full bg-zinc-950 group-hover:bg-primary-600 text-white flex items-center justify-center text-xs font-bold transition shrink-0"
        aria-hidden="true"
      >
        &rarr;
      </span>
    </div>
  </NuxtLink>

  <NuxtLink
    v-else-if="normalizedSlug === 'professional'"
    :to="`/jobs/${job.slug}`"
    class="group bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-r-xl shadow-xs hover:shadow-md transition-all flex justify-between gap-4 h-full"
    :class="[
      compactHorizontal ? 'flex-col md:flex-row md:items-center p-5' : 'flex-col p-5',
      explicitCardOverride,
      cardFrameClass,
    ]"
    :style="cardSurfaceStyle"
  >
    <!-- 8. PROFESSIONAL THEME: Executive left-accented horizontal dossier row / card -->
    <div class="flex items-start gap-3.5 min-w-0 flex-1">
      <img
        v-if="job.employer?.logo_url"
        :src="job.employer.logo_url"
        :alt="job.display_company_name"
        class="w-11 h-11 rounded-lg object-contain bg-white p-1 border border-slate-200 shrink-0"
      />
      <div
        v-else
        class="w-11 h-11 rounded-lg bg-slate-100 text-slate-800 font-bold text-xs flex items-center justify-center shrink-0"
      >
        {{ initials }}
      </div>
      <div class="min-w-0 space-y-1">
        <span class="text-[10px] font-bold uppercase tracking-[0.18em] text-primary-700">
          {{ job.industry?.name || 'Executive Practice' }}
        </span>
        <h3
          class="text-base font-bold text-slate-900 group-hover:text-primary-700 transition truncate"
        >
          {{ job.title }}
        </h3>
        <p class="text-xs text-slate-500 truncate">
          {{ job.display_company_name }}
          <span v-if="locationLabel"> &bull; {{ locationLabel }}</span>
        </p>
      </div>
    </div>

    <div class="flex flex-wrap gap-1.5 text-xs shrink-0">
      <span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">
        {{ formatLabel(job.employment_type) }}
      </span>
      <span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">
        {{ formatLabel(job.work_mode) }}
      </span>
      <span v-if="experienceLabel" class="px-2.5 py-0.5 rounded-md bg-slate-50 text-slate-600">
        {{ experienceLabel }}
      </span>
      <span
        v-for="sk in visibleSkills"
        :key="sk.id"
        class="px-2.5 py-0.5 rounded-md bg-primary-50 text-primary-700 font-medium"
      >
        {{ sk.name }}
      </span>
    </div>

    <div
      class="flex items-center justify-between gap-3 text-xs font-semibold shrink-0"
      :class="
        compactHorizontal
          ? 'md:flex-col md:items-end md:pl-5 md:border-l md:border-slate-200 pt-3 md:pt-0 border-t md:border-t-0 border-slate-200'
          : 'pt-3 border-t border-slate-200'
      "
    >
      <span class="text-slate-800 truncate">{{ salaryLabel }}</span>
      <span class="text-primary-700 group-hover:underline shrink-0">Review Role &rarr;</span>
    </div>
  </NuxtLink>

  <NuxtLink
    v-else
    :to="`/jobs/${job.slug}`"
    class="group rounded-xl bg-white border border-slate-200 hover:border-primary-400 hover:shadow-lg transition-all flex justify-between gap-4 h-full"
    :class="[
      compactHorizontal || isList
        ? 'flex-col md:flex-row md:items-center p-5 sm:p-6'
        : 'flex-col p-5 sm:p-6',
      explicitCardOverride,
      cardFrameClass,
    ]"
    :style="cardSurfaceStyle"
  >
    <!-- 9. DEFAULT THEME: Signature Jobtex card (switches cleanly to horizontal spotlight when 1 item) -->
    <div class="flex items-start gap-3.5 min-w-0 flex-1">
      <img
        v-if="job.employer?.logo_url"
        :src="job.employer.logo_url"
        :alt="job.display_company_name"
        class="w-12 h-12 rounded-xl object-contain bg-white p-1 border border-slate-200 shrink-0"
      />
      <div
        v-else
        class="w-12 h-12 rounded-xl bg-primary-50 border border-primary-100 text-primary-700 font-bold text-sm flex items-center justify-center shrink-0"
      >
        {{ initials }}
      </div>
      <div class="min-w-0 space-y-2 flex-1">
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <p class="text-[11px] font-bold uppercase tracking-wider text-primary-600 truncate">
              {{ job.industry?.name || job.display_company_name }}
            </p>
            <span
              v-if="showBadges && job.is_urgent"
              class="px-2 py-0.5 text-[10px] font-bold bg-rose-50 text-rose-600 rounded-md"
            >
              Urgent
            </span>
            <span
              v-else-if="showBadges && job.is_featured"
              class="px-2 py-0.5 text-[10px] font-bold bg-amber-50 text-amber-700 rounded-md"
            >
              Featured
            </span>
          </div>
          <h3
            class="text-base sm:text-lg font-bold text-slate-900 group-hover:text-primary-700 transition leading-snug truncate flex items-center gap-1.5"
          >
            <span class="truncate">{{ job.title }}</span>
            <svg
              v-if="job.employer?.is_verified"
              class="w-4 h-4 text-primary-600 shrink-0"
              fill="currentColor"
              viewBox="0 0 20 20"
              aria-label="Verified Employer"
            >
              <path
                fill-rule="evenodd"
                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                clip-rule="evenodd"
              />
            </svg>
          </h3>
          <p class="text-xs text-slate-500 truncate mt-0.5">
            {{ job.display_company_name }}
            <span v-if="locationLabel"> &bull; {{ locationLabel }}</span>
          </p>
        </div>

        <div class="flex flex-wrap gap-1.5 text-xs">
          <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 font-medium">
            {{ formatLabel(job.employment_type) }}
          </span>
          <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 font-medium">
            {{ formatLabel(job.work_mode) }}
          </span>
          <span v-if="experienceLabel" class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600">
            {{ experienceLabel }}
          </span>
          <span
            v-for="sk in visibleSkills"
            :key="sk.id"
            class="px-2.5 py-1 rounded-md bg-primary-50/70 text-primary-700 font-medium"
          >
            {{ sk.name }}
          </span>
        </div>
      </div>
    </div>

    <div
      class="flex items-center justify-between gap-2 text-xs font-semibold shrink-0"
      :class="
        compactHorizontal || isList
          ? 'md:flex-col md:items-end md:pl-5 md:border-l md:border-slate-100 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100'
          : 'pt-3.5 border-t border-slate-100'
      "
    >
      <span class="text-slate-700 truncate">{{ salaryLabel }}</span>
      <span
        class="text-primary-600 group-hover:translate-x-0.5 transition-transform inline-flex items-center gap-1 shrink-0"
      >
        View Role &rarr;
      </span>
    </div>
  </NuxtLink>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCardVariantClass, normalizeThemeSlug } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    job: Record<string, any>;
    index?: number;
    themeSlug?: string;
    layout?: 'grid' | 'list' | 'compact' | string;
    cardStyle?: string;
    cardSurfaceStyle?: Record<string, string>;
    cardFrameClass?: string;
    showBadges?: boolean;
    featuredSpotlight?: boolean;
    matrixCell?: boolean;
    compactHorizontal?: boolean;
    sheetRow?: boolean;
  }>(),
  {
    index: 0,
    themeSlug: 'default-theme',
    layout: 'grid',
    cardStyle: '',
    cardSurfaceStyle: () => ({}),
    cardFrameClass: '',
    showBadges: true,
    featuredSpotlight: false,
    matrixCell: false,
    compactHorizontal: false,
    sheetRow: false,
  },
);

const normalizedSlug = computed(() => normalizeThemeSlug(props.themeSlug));
const isList = computed(() => props.layout === 'list');

const explicitCardOverride = computed(() => {
  if (!props.cardStyle || props.cardStyle === 'auto' || props.cardStyle === 'bordered') {
    return '';
  }
  return getCardVariantClass(props.cardStyle, normalizedSlug.value);
});

const initials = computed(() =>
  String(props.job?.display_company_name || 'JP')
    .slice(0, 2)
    .toUpperCase(),
);

const locationLabel = computed(() => {
  if (props.job?.location_text) return String(props.job.location_text);
  const parts = [props.job?.city?.name, props.job?.state?.name, props.job?.country?.name].filter(
    Boolean,
  );
  return parts.slice(0, 2).join(', ');
});

const experienceLabel = computed(() => {
  const min = props.job?.exp_min_years;
  const max = props.job?.exp_max_years;
  if (min != null && max != null) return `${min}-${max} yrs`;
  if (min != null) return `${min}+ yrs`;
  return '';
});

const salaryLabel = computed(() => {
  if (props.job?.hide_salary) return 'Salary Disclosed in Interview';
  if (props.job?.salary_min || props.job?.salary_max) {
    const currency = props.job.currency || '';
    const min = props.job.salary_min || 0;
    const max = props.job.salary_max ? ` - ${props.job.salary_max}` : '';
    const period = props.job.salary_type ? ` / ${props.job.salary_type}` : '';
    return `${currency} ${min}${max}${period}`.trim();
  }
  return 'Competitive Compensation';
});

const visibleSkills = computed(() => {
  if (props.layout === 'compact' || !Array.isArray(props.job?.skills)) return [];
  return props.job.skills.slice(0, 3);
});

const formatLabel = (val: string) =>
  String(val || '')
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (c) => c.toUpperCase());
</script>
