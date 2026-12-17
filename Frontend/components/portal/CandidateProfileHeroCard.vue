<template>
  <div
    v-if="themeSlug === 'classic'"
    class="bg-white border-2 border-stone-300 rounded-md p-6 sm:p-8 font-serif shadow-xs space-y-5"
  >
    <!-- 1. CLASSIC THEME: Editorial Serif CV Masthead (Ruled Newspaper Folio Style) -->
    <div
      class="flex flex-col md:flex-row md:items-end justify-between gap-6 border-b-2 border-stone-800 pb-5"
    >
      <div class="flex items-start gap-5 min-w-0">
        <div
          class="w-20 h-20 border-2 border-stone-800 bg-stone-100 flex flex-col items-center justify-center shrink-0"
        >
          <img
            v-if="profile?.photo_url"
            :src="profile.photo_url"
            :alt="displayName"
            class="w-full h-full object-cover"
          />
          <template v-else>
            <span class="text-xl font-bold text-stone-900">{{ initials }}</span>
            <span class="text-[10px] font-mono text-stone-600">{{ completionScore }}%</span>
          </template>
        </div>
        <div class="min-w-0">
          <p class="text-[11px] uppercase tracking-[0.22em] text-stone-500">
            Curriculum Vitae &amp; Dossier
          </p>
          <div class="flex items-center gap-2 flex-wrap mt-1">
            <h1 class="text-2xl sm:text-3xl font-bold text-stone-950 truncate">
              {{ displayName }}
            </h1>
            <button
              type="button"
              title="Edit Basic Details"
              class="p-1 text-stone-500 hover:text-stone-900 cursor-pointer"
              @click="$emit('edit-basic')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                />
              </svg>
            </button>
          </div>
          <p class="text-sm sm:text-base italic text-stone-700 mt-0.5 truncate">
            {{ profile?.headline || 'Add your professional headline' }}
            <span v-if="currentOrgLabel" class="not-italic text-xs text-stone-500">
              &bull; {{ currentOrgLabel }}
            </span>
          </p>
        </div>
      </div>

      <div class="flex flex-col sm:items-end gap-2 shrink-0 font-sans">
        <span v-if="lastUpdatedLabel" class="text-[11px] text-stone-500">
          Updated {{ lastUpdatedLabel }} &bull; Completeness {{ completionScore }}%
        </span>
        <div class="flex flex-wrap gap-2">
          <NuxtLink
            v-if="profile?.public_slug && profile?.is_public_profile"
            :to="`/@${profile.public_slug}`"
            class="px-3 py-1 text-xs border border-stone-400 text-stone-800 hover:bg-stone-100 font-mono"
          >
            /@{{ profile.public_slug }}
          </NuxtLink>
          <NuxtLink
            to="/employee/resume-builder"
            class="px-3.5 py-1.5 text-xs font-semibold bg-stone-900 text-white hover:bg-stone-800"
          >
            Typeset Resume
          </NuxtLink>
        </div>
      </div>
    </div>

    <div
      class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs text-stone-700 font-sans"
    >
      <div class="p-2.5 border border-stone-200 bg-stone-50/70">
        <span class="block text-[10px] uppercase tracking-wider text-stone-500">Location</span>
        <strong class="text-stone-900 truncate block">{{ locationLabel }}</strong>
      </div>
      <div class="p-2.5 border border-stone-200 bg-stone-50/70">
        <span class="block text-[10px] uppercase tracking-wider text-stone-500"
          >Experience &amp; Notice</span
        >
        <strong class="text-stone-900 truncate block"
          >{{ experienceLabel }} &bull; {{ noticeLabel }}</strong
        >
      </div>
      <div class="p-2.5 border border-stone-200 bg-stone-50/70 sm:col-span-2 lg:col-span-1">
        <span class="block text-[10px] uppercase tracking-wider text-stone-500"
          >Verified Contact</span
        >
        <strong class="text-stone-900 truncate block">
          {{ employee?.email || 'Email pending' }} &bull; {{ employee?.mobile_number || 'Phone' }}
        </strong>
      </div>
    </div>
  </div>

  <div
    v-else-if="themeSlug === 'corporate-theme'"
    class="bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-xs overflow-hidden"
  >
    <!-- 2. CORPORATE THEME: Enterprise HRIS Data Bar (Sharp Structured Record Strip) -->
    <div
      class="p-5 sm:px-6 flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 bg-slate-50/60"
    >
      <div class="flex items-center gap-4 min-w-0">
        <div
          class="w-14 h-14 rounded-xs bg-slate-900 text-white font-bold text-lg flex items-center justify-center shrink-0 overflow-hidden"
        >
          <img
            v-if="profile?.photo_url"
            :src="profile.photo_url"
            :alt="displayName"
            class="w-full h-full object-cover"
          />
          <span v-else>{{ initials }}</span>
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <span
              class="px-2 py-0.5 text-[10px] font-mono font-bold uppercase bg-primary-700 text-white"
            >
              CANDIDATE RECORD
            </span>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-950 truncate">
              {{ displayName }}
            </h1>
            <button
              type="button"
              title="Edit Record"
              class="text-xs font-semibold text-primary-700 hover:underline cursor-pointer"
              @click="$emit('edit-basic')"
            >
              [Edit]
            </button>
          </div>
          <p class="text-xs sm:text-sm text-slate-600 truncate mt-0.5">
            {{ profile?.headline || 'Headline unassigned' }}
            <span v-if="currentOrgLabel"> &mdash; {{ currentOrgLabel }}</span>
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3 shrink-0">
        <div class="px-3 py-1.5 border border-slate-300 bg-white text-right">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
            Readiness Score
          </span>
          <strong class="text-sm font-mono text-primary-700">{{ completionScore }}%</strong>
        </div>
        <NuxtLink
          v-if="profile?.public_slug && profile?.is_public_profile"
          :to="`/@${profile.public_slug}`"
          class="px-3 py-2 border border-slate-300 bg-white text-xs font-mono text-slate-700 hover:bg-slate-50"
        >
          /@{{ profile.public_slug }}
        </NuxtLink>
        <NuxtLink
          to="/employee/resume-builder"
          class="px-4 py-2 bg-primary-700 hover:bg-primary-800 text-white text-xs font-bold uppercase tracking-wider rounded-xs"
        >
          Resume Studio
        </NuxtLink>
      </div>
    </div>

    <div
      class="grid grid-cols-2 lg:grid-cols-6 divide-y lg:divide-y-0 lg:divide-x divide-slate-200 text-xs"
    >
      <div class="p-3.5">
        <span class="block text-[10px] uppercase tracking-wider text-slate-500 font-bold"
          >Location</span
        >
        <span class="font-semibold text-slate-900 truncate block mt-0.5">{{ locationLabel }}</span>
      </div>
      <div class="p-3.5">
        <span class="block text-[10px] uppercase tracking-wider text-slate-500 font-bold"
          >Experience</span
        >
        <span class="font-semibold text-slate-900 block mt-0.5">{{ experienceLabel }}</span>
      </div>
      <div class="p-3.5">
        <span class="block text-[10px] uppercase tracking-wider text-slate-500 font-bold"
          >Compensation</span
        >
        <span class="font-semibold text-slate-900 block mt-0.5">{{ compensationLabel }}</span>
      </div>
      <div class="p-3.5">
        <span class="block text-[10px] uppercase tracking-wider text-slate-500 font-bold"
          >Notice Period</span
        >
        <span class="font-semibold text-slate-900 truncate block mt-0.5">{{ noticeLabel }}</span>
      </div>
      <div class="p-3.5">
        <span class="block text-[10px] uppercase tracking-wider text-slate-500 font-bold"
          >Mobile {{ employee?.mobile_verified ? '(Verified)' : '' }}</span
        >
        <span class="font-semibold text-slate-900 font-mono truncate block mt-0.5">
          {{ employee?.mobile_number || '—' }}
        </span>
      </div>
      <div class="p-3.5">
        <span class="block text-[10px] uppercase tracking-wider text-slate-500 font-bold"
          >Email {{ employee?.email_verified ? '(Verified)' : '' }}</span
        >
        <span class="font-semibold text-slate-900 truncate block mt-0.5">
          {{ employee?.email || '—' }}
        </span>
      </div>
    </div>
  </div>

  <div
    v-else-if="themeSlug === 'bold'"
    class="bg-amber-300 border-4 border-slate-950 p-6 sm:p-7 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)]"
  >
    <!-- 3. BOLD THEME: Neo-Brutalist Career Manifesto Banner -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
      <div class="flex items-start gap-5 min-w-0">
        <div
          class="w-20 h-20 bg-white border-4 border-slate-950 shadow-[4px_4px_0px_0px_rgba(15,23,42,1)] flex flex-col items-center justify-center shrink-0 overflow-hidden"
        >
          <img
            v-if="profile?.photo_url"
            :src="profile.photo_url"
            :alt="displayName"
            class="w-full h-full object-cover"
          />
          <span v-else class="text-2xl font-black text-slate-950">{{ initials }}</span>
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="px-2 py-0.5 bg-slate-950 text-amber-300 text-[11px] font-black uppercase">
              SCORE // {{ completionScore }}%
            </span>
            <button
              type="button"
              class="px-2 py-0.5 bg-white border-2 border-slate-950 text-[11px] font-black uppercase text-slate-950 hover:bg-slate-950 hover:text-white cursor-pointer"
              @click="$emit('edit-basic')"
            >
              EDIT PROFILE
            </button>
          </div>
          <h1 class="mt-2 text-3xl sm:text-4xl font-black uppercase text-slate-950 truncate">
            {{ displayName }}
          </h1>
          <p class="text-sm font-bold text-slate-900 mt-0.5">
            {{ profile?.headline || 'DEFINE YOUR TARGET ROLE' }}
          </p>
        </div>
      </div>

      <div class="flex flex-wrap gap-2 shrink-0">
        <NuxtLink
          v-if="profile?.public_slug && profile?.is_public_profile"
          :to="`/@${profile.public_slug}`"
          class="px-4 py-2 bg-white border-4 border-slate-950 text-xs font-black uppercase text-slate-950 hover:bg-slate-100"
        >
          /@{{ profile.public_slug }}
        </NuxtLink>
        <NuxtLink
          to="/employee/resume-builder"
          class="px-5 py-2 bg-slate-950 text-white border-4 border-slate-950 text-xs font-black uppercase hover:bg-slate-800"
        >
          RESUME BUILDER &rarr;
        </NuxtLink>
      </div>
    </div>

    <div class="mt-5 pt-4 border-t-4 border-slate-950 grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="bg-white border-2 border-slate-950 p-2.5 text-xs">
        <span class="block text-[10px] font-black uppercase text-slate-600">LOCATION</span>
        <strong class="text-slate-950 truncate block">{{ locationLabel }}</strong>
      </div>
      <div class="bg-white border-2 border-slate-950 p-2.5 text-xs">
        <span class="block text-[10px] font-black uppercase text-slate-600">EXPERIENCE</span>
        <strong class="text-slate-950 block">{{ experienceLabel }}</strong>
      </div>
      <div class="bg-white border-2 border-slate-950 p-2.5 text-xs">
        <span class="block text-[10px] font-black uppercase text-slate-600">COMPENSATION</span>
        <strong class="text-slate-950 block">{{ compensationLabel }}</strong>
      </div>
      <div class="bg-white border-2 border-slate-950 p-2.5 text-xs">
        <span class="block text-[10px] font-black uppercase text-slate-600">VERIFIED LINE</span>
        <strong class="text-slate-950 truncate block">{{
          employee?.mobile_number || employee?.email
        }}</strong>
      </div>
    </div>
  </div>

  <div
    v-else-if="themeSlug === 'dark-theme'"
    class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-7 shadow-2xl space-y-5"
  >
    <!-- 4. DARK THEME: Obsidian Command HUD Card -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
      <div class="flex items-center gap-5 min-w-0">
        <div class="relative w-20 h-20 sm:w-24 sm:h-24 shrink-0 flex items-center justify-center">
          <svg class="w-full h-full -rotate-90" viewBox="0 0 100 100">
            <circle
              cx="50"
              cy="50"
              r="44"
              fill="none"
              stroke="rgba(255,255,255,0.12)"
              stroke-width="6"
            />
            <circle
              cx="50"
              cy="50"
              r="44"
              fill="none"
              stroke="#34d399"
              stroke-width="6"
              stroke-linecap="round"
              :stroke-dasharray="ringCircumference"
              :stroke-dashoffset="ringDashOffset"
              class="transition-all duration-700"
            />
          </svg>
          <div
            class="absolute inset-2 rounded-full overflow-hidden flex items-center justify-center bg-slate-800 border border-slate-700"
          >
            <img
              v-if="profile?.photo_url"
              :src="profile.photo_url"
              :alt="displayName"
              class="w-full h-full object-cover"
            />
            <span v-else class="text-xl font-bold text-white">{{ initials }}</span>
          </div>
          <span
            class="absolute -bottom-1 px-2 py-0.5 text-[10px] font-mono font-bold bg-slate-950 text-emerald-400 border border-emerald-500/40 rounded-full"
          >
            {{ completionScore }}%
          </span>
        </div>

        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-2xl sm:text-3xl font-bold text-white truncate">{{ displayName }}</h1>
            <button
              type="button"
              title="Edit Basic Details"
              class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-emerald-400 cursor-pointer"
              @click="$emit('edit-basic')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                />
              </svg>
            </button>
          </div>
          <p class="text-sm text-slate-300 mt-0.5 truncate">
            {{ profile?.headline || 'Complete your technical headline' }}
          </p>
          <div class="flex flex-wrap items-center gap-2 mt-2 text-xs font-mono text-slate-400">
            <span v-if="currentOrgLabel" class="text-emerald-400">{{ currentOrgLabel }}</span>
            <span v-if="lastUpdatedLabel">&bull; SYNC {{ lastUpdatedLabel }}</span>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <NuxtLink
          v-if="profile?.public_slug && profile?.is_public_profile"
          :to="`/@${profile.public_slug}`"
          class="px-3.5 py-2 text-xs font-mono rounded-lg bg-slate-950 border border-slate-700 text-slate-300 hover:border-emerald-500/50"
        >
          /@{{ profile.public_slug }}
        </NuxtLink>
        <NuxtLink
          to="/employee/resume-builder"
          class="px-4 py-2 text-xs font-semibold rounded-lg bg-primary-600 hover:bg-primary-500 text-white"
        >
          Resume Builder
        </NuxtLink>
      </div>
    </div>

    <div
      class="grid grid-cols-2 lg:grid-cols-6 gap-3 pt-4 border-t border-slate-800 text-xs text-slate-300"
    >
      <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
        <span class="block text-[10px] font-mono uppercase text-slate-500">Location</span>
        <span class="truncate block mt-0.5 text-white">{{ locationLabel }}</span>
      </div>
      <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
        <span class="block text-[10px] font-mono uppercase text-slate-500">Experience</span>
        <span class="block mt-0.5 text-white">{{ experienceLabel }}</span>
      </div>
      <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
        <span class="block text-[10px] font-mono uppercase text-slate-500">CTC Target</span>
        <span class="block mt-0.5 text-white">{{ compensationLabel }}</span>
      </div>
      <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
        <span class="block text-[10px] font-mono uppercase text-slate-500">Notice</span>
        <span class="truncate block mt-0.5 text-white">{{ noticeLabel }}</span>
      </div>
      <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
        <span class="block text-[10px] font-mono uppercase text-slate-500">Phone</span>
        <span class="truncate block mt-0.5 text-emerald-400">
          {{ employee?.mobile_number || '—' }}
        </span>
      </div>
      <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
        <span class="block text-[10px] font-mono uppercase text-slate-500">Email</span>
        <span class="truncate block mt-0.5 text-emerald-400">{{ employee?.email || '—' }}</span>
      </div>
    </div>
  </div>

  <div v-else :class="wrapperCardClass">
    <!-- 5. LIGHT, DEFAULT, PROFESSIONAL, MODERN, CREATIVE: Naukri-Inspired Circular Ring Card -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
      <!-- Left: Circular Progress Ring Avatar + Name + Verified Contact Columns -->
      <div class="flex flex-col sm:flex-row sm:items-center gap-6 min-w-0 flex-1">
        <div class="relative w-24 h-24 sm:w-28 sm:h-28 shrink-0 flex items-center justify-center">
          <svg class="w-full h-full -rotate-90" viewBox="0 0 100 100">
            <circle
              cx="50"
              cy="50"
              r="44"
              fill="none"
              :stroke="trackStrokeColor"
              stroke-width="6"
            />
            <circle
              cx="50"
              cy="50"
              r="44"
              fill="none"
              :stroke="ringStrokeColor"
              stroke-width="6"
              stroke-linecap="round"
              :stroke-dasharray="ringCircumference"
              :stroke-dashoffset="ringDashOffset"
              class="transition-all duration-700"
            />
          </svg>
          <div
            class="absolute inset-2 rounded-full overflow-hidden flex items-center justify-center border-2"
            :class="avatarInnerClass"
          >
            <img
              v-if="profile?.photo_url"
              :src="profile.photo_url"
              :alt="displayName"
              class="w-full h-full object-cover"
            />
            <span v-else class="text-2xl font-extrabold tracking-tight" :class="initialsClass">
              {{ initials }}
            </span>
          </div>
          <span
            class="absolute -bottom-1 px-2.5 py-0.5 text-[11px] font-bold shadow-xs"
            :class="scoreBadgeClass"
          >
            {{ completionScore }}%
          </span>
        </div>

        <!-- Candidate Identity & Structured 2-Column Metadata -->
        <div class="min-w-0 flex-1 space-y-3">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-2xl sm:text-3xl truncate" :class="titleClass">
                  {{ displayName }}
                </h1>
                <button
                  type="button"
                  title="Edit Basic Details"
                  class="p-1.5 rounded-full transition cursor-pointer"
                  :class="editIconClass"
                  @click="$emit('edit-basic')"
                >
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                    />
                  </svg>
                </button>
              </div>
              <p class="text-sm sm:text-base font-medium truncate mt-0.5" :class="subtitleClass">
                {{ profile?.headline || 'Complete your professional headline' }}
              </p>
              <p v-if="currentOrgLabel" class="text-xs mt-0.5" :class="mutedClass">
                {{ currentOrgLabel }}
              </p>
            </div>

            <div class="text-left sm:text-right shrink-0 space-y-1.5">
              <p v-if="lastUpdatedLabel" class="text-xs" :class="mutedClass">
                Profile last updated -
                <strong :class="metaStrongClass">{{ lastUpdatedLabel }}</strong>
              </p>
              <div class="flex flex-wrap sm:justify-end gap-2">
                <NuxtLink
                  v-if="profile?.public_slug && profile?.is_public_profile"
                  :to="`/@${profile.public_slug}`"
                  class="px-3 py-1 text-xs font-mono"
                  :class="outlineActionClass"
                >
                  /@{{ profile.public_slug }}
                </NuxtLink>
                <NuxtLink
                  to="/employee/resume-builder"
                  class="px-3.5 py-1.5 text-xs font-semibold"
                  :class="primaryActionClass"
                >
                  Resume Builder
                </NuxtLink>
              </div>
            </div>
          </div>

          <div
            class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-2.5 pt-3 border-t text-xs sm:text-sm"
            :class="[dividerClass, metaTextClass]"
          >
            <div class="space-y-2">
              <div class="flex items-center gap-2.5 min-w-0">
                <svg
                  class="w-4 h-4 shrink-0 opacity-70"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                  />
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                  />
                </svg>
                <span class="truncate">{{ locationLabel }}</span>
              </div>

              <div class="flex items-center gap-2.5">
                <svg
                  class="w-4 h-4 shrink-0 opacity-70"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                  />
                </svg>
                <span>{{ experienceLabel }}</span>
              </div>

              <div class="flex items-center gap-2.5">
                <svg
                  class="w-4 h-4 shrink-0 opacity-70"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
                  />
                </svg>
                <span>{{ compensationLabel }}</span>
              </div>
            </div>

            <div class="space-y-2">
              <div class="flex items-center gap-2 min-w-0">
                <svg
                  class="w-4 h-4 shrink-0 opacity-70"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                  />
                </svg>
                <span class="truncate">{{ employee?.mobile_number || 'Add mobile number' }}</span>
                <span
                  v-if="employee?.mobile_verified"
                  class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-500 text-white shrink-0"
                  title="Verified mobile"
                >
                  <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="3"
                      d="M5 13l4 4L19 7"
                    />
                  </svg>
                </span>
              </div>

              <div class="flex items-center gap-2 min-w-0">
                <svg
                  class="w-4 h-4 shrink-0 opacity-70"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                  />
                </svg>
                <span class="truncate">{{ employee?.email || 'Email not set' }}</span>
                <span
                  v-if="employee?.email_verified"
                  class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-500 text-white shrink-0"
                  title="Verified email"
                >
                  <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="3"
                      d="M5 13l4 4L19 7"
                    />
                  </svg>
                </span>
              </div>

              <div class="flex items-center gap-2 min-w-0">
                <svg
                  class="w-4 h-4 shrink-0 opacity-70"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                  />
                </svg>
                <span class="truncate">{{ noticeLabel }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile, type ThemeSlug } from '~/utils/themeTokens';

const props = defineProps<{
  themeSlug: ThemeSlug;
  employee: Record<string, any> | null;
  profile: Record<string, any> | null;
  companyName?: string;
  latestOrganization?: string | null;
}>();

defineEmits<{
  'edit-basic': [];
}>();

const themeProfile = computed(() => getThemeProfile(props.themeSlug));
const completionScore = computed(() =>
  Math.min(100, Math.max(0, Number(props.profile?.profile_completion_score ?? 0))),
);

const ringCircumference = 2 * Math.PI * 44;
const ringDashOffset = computed(() => ringCircumference * (1 - completionScore.value / 100));

const displayName = computed(
  () =>
    props.employee?.fullname ||
    `${props.profile?.first_name || ''} ${props.profile?.last_name || ''}`.trim() ||
    'Candidate Profile',
);

const initials = computed(
  () =>
    displayName.value
      .split(/\s+/)
      .filter(Boolean)
      .slice(0, 2)
      .map((p: string) => p[0])
      .join('')
      .toUpperCase() || 'U',
);

const currentOrgLabel = computed(() => {
  if (props.latestOrganization) return `at ${props.latestOrganization}`;
  if (props.companyName) return `Registered via ${props.companyName}`;
  return '';
});

const locationLabel = computed(() => {
  const parts = [
    props.profile?.city_name,
    props.profile?.state_name,
    props.profile?.country_name,
  ].filter(Boolean);
  return parts.length > 0 ? parts.join(', ') : 'Add location in Basic Details';
});

const experienceLabel = computed(() => {
  const yrs = Number(props.profile?.total_experience_years ?? 0);
  const mos = Number(props.profile?.total_experience_months ?? 0);
  if (!yrs && !mos) return 'Fresher / Add experience';
  return mos > 0 ? `${yrs} Years ${mos} Months` : `${yrs} Years`;
});

const compensationLabel = computed(() => {
  const cur = props.profile?.currency || 'INR';
  const symbol = cur === 'INR' ? '₹' : `${cur} `;
  const val = props.profile?.expected_ctc ?? props.profile?.current_ctc;
  if (val === null || val === undefined || val === '') return 'Add expected / current CTC';
  const num = Number(val);
  return `${symbol} ${Number.isFinite(num) ? num.toLocaleString(cur === 'INR' ? 'en-IN' : 'en-US') : val}`;
});

const noticeLabel = computed(() => {
  if (props.profile?.notice_period_name) {
    return `${props.profile.notice_period_name} notice period`;
  }
  const map: Record<string, string> = {
    immediately_available: 'Immediately Available',
    actively_looking: 'Actively Looking',
    open_to_offers: 'Open to Offers',
    not_looking: 'Not Looking',
  };
  return map[props.profile?.availability_status] || 'Add notice period';
});

const lastUpdatedLabel = computed(() => {
  const raw = props.profile?.updated_at || props.profile?.resume_uploaded_at;
  if (!raw) return '';
  const dt = new Date(raw);
  if (Number.isNaN(dt.getTime())) return '';
  return dt.toLocaleDateString('en-GB', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
  });
});

const isInvertedHero = computed(() => ['creative'].includes(props.themeSlug));

const wrapperCardClass = computed(() => {
  switch (props.themeSlug) {
    case 'light-theme':
      return 'bg-white border border-sky-100 rounded-3xl p-6 sm:p-7 shadow-sm';
    case 'creative':
      return 'bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white rounded-[2rem] p-6 sm:p-7 shadow-xl';
    case 'modern':
      return 'bg-white border border-zinc-200 rounded-2xl p-6 shadow-xs';
    case 'professional':
      return 'bg-white border border-slate-200 border-l-4 border-l-primary-600 rounded-xl p-6 sm:p-7 shadow-sm';
    default:
      return 'bg-white border border-slate-200 rounded-2xl p-6 sm:p-7 shadow-sm';
  }
});

const trackStrokeColor = computed(() =>
  isInvertedHero.value ? 'rgba(255,255,255,0.18)' : '#e2e8f0',
);

const ringStrokeColor = computed(() => (props.themeSlug === 'creative' ? '#ffffff' : '#16a34a'));

const avatarInnerClass = computed(() =>
  isInvertedHero.value ? 'bg-slate-800 border-white/25' : 'bg-slate-100 border-white',
);

const initialsClass = computed(() => (isInvertedHero.value ? 'text-white' : 'text-slate-800'));

const scoreBadgeClass = computed(() =>
  props.themeSlug === 'creative'
    ? 'bg-white text-slate-900 rounded-full'
    : 'bg-white text-emerald-700 border border-emerald-200 rounded-full',
);

const titleClass = computed(() =>
  isInvertedHero.value ? 'font-bold text-white' : themeProfile.value.headingClass,
);

const subtitleClass = computed(() =>
  isInvertedHero.value ? 'text-white/85' : themeProfile.value.bodyTextClass,
);

const mutedClass = computed(() =>
  isInvertedHero.value ? 'text-white/70' : themeProfile.value.mutedTextClass,
);

const metaStrongClass = computed(() =>
  isInvertedHero.value ? 'text-white' : themeProfile.value.headingClass,
);

const metaTextClass = computed(() =>
  isInvertedHero.value ? 'text-white/90' : themeProfile.value.bodyTextClass,
);

const dividerClass = computed(() =>
  isInvertedHero.value ? 'border-white/15' : themeProfile.value.dividerClass,
);

const editIconClass = computed(() =>
  isInvertedHero.value
    ? 'text-white/80 hover:bg-white/15 hover:text-white'
    : 'text-slate-500 hover:bg-slate-100 hover:text-primary-600',
);

const primaryActionClass = computed(() =>
  props.themeSlug === 'creative'
    ? 'bg-white text-slate-950 rounded-full hover:bg-white/90'
    : themeProfile.value.primaryBtnClass,
);

const outlineActionClass = computed(() =>
  props.themeSlug === 'creative'
    ? 'bg-white/15 text-white border border-white/30 rounded-full hover:bg-white/25'
    : themeProfile.value.outlineBtnClass,
);
</script>
