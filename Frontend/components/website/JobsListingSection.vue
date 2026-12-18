<template>
  <section
    v-if="isVisible"
    data-component="jobs-listing"
    :class="[sectionSurfaceClass, spacingClass, sectionFrameClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <!-- HOME LAYOUT A: 4/8 ASYMMETRIC SPLIT (Modern & Bold themes) -->
      <div
        v-if="mode === 'home' && isSplitLayout"
        class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
      >
        <!-- Sticky Left Header / Filter Rail -->
        <div
          class="lg:col-span-4 space-y-5 lg:sticky lg:top-24"
          :class="
            normalizedSlug === 'bold'
              ? 'bg-amber-300 border-4 border-slate-950 p-6 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)]'
              : 'bg-zinc-50 border border-zinc-200/90 rounded-2xl p-6'
          "
        >
          <div :class="isHeaderCentered(false) ? 'text-center' : 'text-left'">
            <span
              :class="
                normalizedSlug === 'bold'
                  ? 'inline-block px-2.5 py-0.5 bg-slate-950 text-amber-300 text-[11px] font-black uppercase tracking-widest'
                  : profile.kickerClass
              "
            >
              {{
                normalizedSlug === 'bold' ? 'HIRING NOW' : `${company?.name || 'Portal'} Openings`
              }}
            </span>
            <h2
              class="text-2xl sm:text-3xl mt-2 leading-tight"
              :class="profile.headingClass"
              :style="headingStyle"
            >
              {{ headingText }}
            </h2>
            <p
              v-if="subheadingText"
              class="text-sm mt-2"
              :class="normalizedSlug === 'bold' ? 'text-slate-900 font-medium' : 'text-zinc-500'"
              :style="subheadingStyle"
            >
              {{ subheadingText }}
            </p>
          </div>

          <!-- Vertical Rail Filter List -->
          <div
            v-if="showIndustryPills && homeFilterIndustries.length > 0"
            class="space-y-1.5 pt-2 border-t"
            :class="normalizedSlug === 'bold' ? 'border-slate-950/20' : 'border-zinc-200'"
          >
            <button
              type="button"
              class="w-full flex items-center justify-between px-3.5 py-2 text-xs font-bold cursor-pointer transition"
              :class="!filters.industry_id ? splitRailClass.active : splitRailClass.inactive"
              @click="selectHomeIndustry('')"
            >
              <span>All Open Roles</span>
              <span>{{ total }}</span>
            </button>
            <button
              v-for="ind in homeFilterIndustries"
              :key="ind.id"
              type="button"
              class="w-full flex items-center justify-between px-3.5 py-2 text-xs font-bold cursor-pointer transition"
              :class="
                filters.industry_id === String(ind.id)
                  ? splitRailClass.active
                  : splitRailClass.inactive
              "
              @click="selectHomeIndustry(String(ind.id))"
            >
              <span class="truncate">{{ ind.name }}</span>
              <span>{{ ind.active_jobs_count || 0 }}</span>
            </button>
          </div>

          <!-- Left Rail Actions + Slider Navigation -->
          <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <NuxtLink
              to="/jobs"
              class="inline-flex items-center gap-2 transition"
              :class="bottomCtaClass"
              :style="buttonStyle"
            >
              See More Jobs &rarr;
            </NuxtLink>

            <div v-if="isSliderActive && displayedJobs.length > 1" class="flex items-center gap-2">
              <button
                type="button"
                aria-label="Previous jobs slide"
                class="cursor-pointer transition"
                :class="sliderBtnClass"
                @click="stepSlider(-1)"
              >
                &larr;
              </button>
              <button
                type="button"
                aria-label="Next jobs slide"
                class="cursor-pointer transition"
                :class="sliderBtnClass"
                @click="stepSlider(1)"
              >
                &rarr;
              </button>
            </div>
          </div>
        </div>

        <!-- Right 8-Column Feed or Slider -->
        <div class="lg:col-span-8 min-w-0 space-y-5">
          <div v-if="pending" class="grid gap-4 grid-cols-1">
            <div v-for="i in 3" :key="i" class="p-6 animate-pulse space-y-3" :class="cardClass">
              <div class="h-5 rounded w-3/4 bg-current opacity-15" />
              <div class="h-4 rounded w-1/2 bg-current opacity-10" />
            </div>
          </div>

          <ThemeEmptyState
            v-else-if="displayedJobs.length === 0"
            :theme-slug="themeSlug"
            icon="briefcase"
            title="Discover open roles"
            description="No jobs match this filter yet. Reset filters or explore the full directory."
            :action-label="hasActiveFilters ? 'Clear All Filters' : 'Register as Employer'"
            :action-to="hasActiveFilters ? '' : '/employer/register'"
            @action="resetFilters"
          />

          <div v-else-if="isSliderActive" class="space-y-4">
            <div
              ref="sliderTrackRef"
              class="flex gap-5 overflow-x-auto scroll-smooth snap-x snap-mandatory pb-3"
              @scroll="onSliderScroll"
            >
              <div
                v-for="(job, idx) in displayedJobs"
                :key="job.id"
                class="snap-start shrink-0"
                :class="splitSliderCardWidthClass"
              >
                <JobShowcaseCard
                  :job="job"
                  :index="idx"
                  :theme-slug="normalizedSlug"
                  layout="grid"
                  :card-style="cardStyle"
                  :card-surface-style="cardSurfaceStyle"
                  :card-frame-class="cardFrameClass"
                  :show-badges="showBadges"
                />
              </div>
            </div>
            <div
              v-if="displayedJobs.length > 1"
              class="flex items-center justify-center gap-2 pt-1"
            >
              <button
                v-for="(_, dotIdx) in displayedJobs"
                :key="dotIdx"
                type="button"
                :aria-label="`Go to job slide ${dotIdx + 1}`"
                class="cursor-pointer transition-all"
                :class="activeSlide === dotIdx ? dotTheme.active : dotTheme.inactive"
                @click="jumpToSlide(dotIdx)"
              />
            </div>
          </div>

          <div
            v-else
            class="grid gap-5"
            :class="normalizedSlug === 'bold' ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1'"
          >
            <JobShowcaseCard
              v-for="(job, idx) in displayedJobs"
              :key="job.id"
              :job="job"
              :index="idx"
              :theme-slug="normalizedSlug"
              :layout="effectiveLayout"
              :card-style="cardStyle"
              :card-surface-style="cardSurfaceStyle"
              :card-frame-class="cardFrameClass"
              :show-badges="showBadges"
              :compact-horizontal="normalizedSlug === 'modern'"
            />
          </div>
        </div>
      </div>

      <!-- HOME LAYOUT B & DIRECTORY: ALL OTHER 7 THEMES + /jobs DIRECTORY -->
      <template v-else>
        <!-- Home Header -->
        <div v-if="mode === 'home'" class="space-y-6">
          <!-- Centered Header Themes (Default, Light, Classic) -->
          <div v-if="isCenteredHeader" class="text-center max-w-2xl mx-auto space-y-2.5">
            <div
              v-if="normalizedSlug === 'classic'"
              class="inline-flex items-center justify-center gap-3"
            >
              <span class="w-8 h-px bg-primary-700/40" />
              <span
                class="text-xs font-sans uppercase tracking-[0.22em] text-primary-700 font-semibold"
              >
                Open Appointments
              </span>
              <span class="w-8 h-px bg-primary-700/40" />
            </div>
            <span
              v-else-if="normalizedSlug === 'light-theme'"
              class="inline-block px-3.5 py-1 rounded-full bg-sky-50 border border-sky-100 text-xs font-semibold text-primary-600"
            >
              Curated Opportunities
            </span>
            <span v-else :class="profile.kickerClass">
              {{ company?.name || 'Portal' }} Openings
            </span>

            <h2
              class="text-3xl md:text-4xl"
              :class="
                normalizedSlug === 'classic'
                  ? 'font-serif font-bold text-stone-900'
                  : profile.headingClass
              "
              :style="headingStyle"
            >
              {{ headingText }}
            </h2>
            <p
              v-if="subheadingText"
              class="text-sm leading-relaxed"
              :class="
                normalizedSlug === 'classic'
                  ? 'font-serif italic text-stone-600'
                  : profile.mutedTextClass
              "
              :style="subheadingStyle"
            >
              {{ subheadingText }}
            </p>
          </div>

          <!-- Structured Split Header (Dark, Corporate, Creative, Professional) -->
          <div
            v-else
            class="flex flex-col sm:flex-row sm:items-end justify-between gap-4"
            :class="
              normalizedSlug === 'corporate-theme'
                ? 'pb-4 border-b-2 border-slate-900'
                : normalizedSlug === 'professional'
                  ? 'pb-4 border-b border-slate-200'
                  : ''
            "
          >
            <div>
              <span
                v-if="normalizedSlug === 'dark-theme'"
                class="inline-block px-2.5 py-1 rounded-md bg-primary-500/15 border border-primary-500/30 font-mono text-[11px] font-bold uppercase tracking-widest text-primary-300"
              >
                LIVE_REQUISITIONS
              </span>
              <span
                v-else-if="normalizedSlug === 'creative'"
                class="inline-block px-3 py-1 rounded-full bg-gradient-to-r from-primary-600 to-secondary-600 text-white text-[11px] font-extrabold uppercase tracking-wider"
              >
                Featured Opportunities
              </span>
              <span
                v-else-if="normalizedSlug === 'corporate-theme'"
                class="block text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700"
              >
                Active Requisitions
              </span>
              <span v-else :class="profile.kickerClass"> Verified Opportunities </span>

              <h2
                class="text-3xl md:text-4xl mt-1.5"
                :class="profile.headingClass"
                :style="headingStyle"
              >
                {{ headingText }}
              </h2>
              <p
                v-if="subheadingText"
                class="text-sm mt-1.5"
                :class="profile.mutedTextClass"
                :style="subheadingStyle"
              >
                {{ subheadingText }}
              </p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
              <div
                v-if="isSliderActive && displayedJobs.length > 1"
                class="flex items-center gap-2"
              >
                <button
                  type="button"
                  aria-label="Previous jobs slide"
                  class="cursor-pointer transition"
                  :class="sliderBtnClass"
                  @click="stepSlider(-1)"
                >
                  &larr;
                </button>
                <button
                  type="button"
                  aria-label="Next jobs slide"
                  class="cursor-pointer transition"
                  :class="sliderBtnClass"
                  @click="stepSlider(1)"
                >
                  &rarr;
                </button>
              </div>
              <NuxtLink
                to="/jobs"
                class="text-sm font-semibold inline-flex items-center gap-1 transition"
                :class="headerLinkClass"
              >
                Browse All Jobs &rarr;
              </NuxtLink>
            </div>
          </div>

          <!-- Filter Tabs Row + Centered Slider Controls -->
          <div
            v-if="
              (showIndustryPills && homeFilterIndustries.length > 0) ||
              (isSliderActive && isCenteredHeader && displayedJobs.length > 1)
            "
            class="flex flex-wrap items-center gap-2"
            :class="[
              isCenteredHeader ? 'justify-center' : 'justify-between',
              normalizedSlug === 'classic' ? 'border-b border-stone-200 pb-2' : '',
            ]"
          >
            <div
              v-if="showIndustryPills && homeFilterIndustries.length > 0"
              class="flex flex-wrap items-center gap-2"
              :class="isCenteredHeader ? 'justify-center' : ''"
            >
              <button
                type="button"
                class="cursor-pointer transition"
                :class="!filters.industry_id ? pillTheme.active : pillTheme.inactive"
                @click="selectHomeIndustry('')"
              >
                All Roles
              </button>
              <button
                v-for="ind in homeFilterIndustries"
                :key="ind.id"
                type="button"
                class="cursor-pointer transition inline-flex items-center gap-1.5"
                :class="
                  filters.industry_id === String(ind.id) ? pillTheme.active : pillTheme.inactive
                "
                @click="selectHomeIndustry(String(ind.id))"
              >
                <span>{{ ind.name }}</span>
                <span v-if="ind.active_jobs_count > 0" class="text-[10px] opacity-80 font-bold">
                  ({{ ind.active_jobs_count }})
                </span>
              </button>
            </div>

            <div
              v-if="isSliderActive && isCenteredHeader && displayedJobs.length > 1"
              class="flex items-center gap-2 sm:ml-4"
            >
              <button
                type="button"
                aria-label="Previous jobs slide"
                class="cursor-pointer transition"
                :class="sliderBtnClass"
                @click="stepSlider(-1)"
              >
                &larr;
              </button>
              <button
                type="button"
                aria-label="Next jobs slide"
                class="cursor-pointer transition"
                :class="sliderBtnClass"
                @click="stepSlider(1)"
              >
                &rarr;
              </button>
            </div>
          </div>
        </div>

        <!-- Directory Toolbar (/jobs route) -->
        <div v-else class="p-6 md:p-7 space-y-5" :class="cardClass" :style="cardSurfaceStyle">
          <div
            class="flex gap-3"
            :class="
              isHeaderCentered(false)
                ? 'flex-col items-center text-center'
                : 'flex-wrap items-center justify-between text-left'
            "
          >
            <div>
              <span :class="profile.kickerClass"
                >{{ company?.name || 'Job Portal' }} Directory</span
              >
              <h1 class="text-3xl mt-1" :class="profile.headingClass" :style="headingStyle">
                {{ headingText || 'Browse Open Jobs' }}
              </h1>
              <p class="text-sm mt-1" :class="profile.mutedTextClass" :style="subheadingStyle">
                {{
                  subheadingText ||
                  `Active positions published on ${company?.name || 'this portal'}.`
                }}
              </p>
            </div>
            <span class="px-3 py-1 text-xs font-semibold" :class="profile.badgeClass">
              {{ total }} open position(s)
            </span>
          </div>

          <form class="grid grid-cols-1 md:grid-cols-12 gap-3" @submit.prevent="applyFilters(1)">
            <input
              v-model="filters.q"
              type="text"
              placeholder="Job title, skills, or company..."
              class="md:col-span-4 px-4 py-2.5 text-sm outline-none"
              :class="inputClass"
            />
            <input
              v-model="filters.l"
              type="text"
              placeholder="City, state, or remote..."
              class="md:col-span-3 px-4 py-2.5 text-sm outline-none"
              :class="inputClass"
            />
            <select
              v-model="filters.employment_type"
              class="md:col-span-2 px-3 py-2.5 text-sm outline-none"
              :class="selectClass"
            >
              <option value="">All Types</option>
              <option v-for="et in facets.employment_types" :key="et" :value="et">
                {{ formatLabel(et) }}
              </option>
            </select>
            <select
              v-model="filters.work_mode"
              class="md:col-span-2 px-3 py-2.5 text-sm outline-none"
              :class="selectClass"
            >
              <option value="">Any Mode</option>
              <option v-for="wm in facets.work_modes" :key="wm" :value="wm">
                {{ formatLabel(wm) }}
              </option>
            </select>
            <button
              type="submit"
              class="md:col-span-1 py-2.5 px-4 text-sm cursor-pointer"
              :class="buttonClass"
              :style="buttonStyle"
            >
              Find
            </button>
          </form>

          <div
            v-if="filterPosition === 'top'"
            class="flex flex-wrap items-center gap-3 text-xs pt-1"
          >
            <div class="min-w-[200px]">
              <ThemeSearchableSelect
                :model-value="filters.industry_id"
                :options="facets.industries || []"
                placeholder="All Industries"
                empty-label="All Industries"
                empty-value=""
                :compact="true"
                :select-class="`px-3 py-1.5 text-xs outline-none ${selectClass}`"
                @update:model-value="
                  (val) => {
                    filters.industry_id = val ? String(val) : '';
                  }
                "
                @change="applyFilters(1)"
              />
            </div>
            <select
              v-model="filters.exp_max"
              class="px-3 py-1.5 text-xs outline-none"
              :class="selectClass"
              @change="applyFilters(1)"
            >
              <option value="">Any Experience</option>
              <option value="1">Entry / 0–1 yr</option>
              <option value="3">Up to 3 yrs</option>
              <option value="5">Up to 5 yrs</option>
              <option value="8">Up to 8 yrs</option>
              <option value="15">8+ yrs</option>
            </select>
            <select
              v-model="filters.salary_min"
              class="px-3 py-1.5 text-xs outline-none"
              :class="selectClass"
              @change="applyFilters(1)"
            >
              <option value="">Any Salary</option>
              <option value="30000">30,000+</option>
              <option value="60000">60,000+</option>
              <option value="100000">100,000+</option>
              <option value="150000">150,000+</option>
            </select>
            <select
              v-model="filters.sort"
              class="px-3 py-1.5 text-xs outline-none"
              :class="selectClass"
              @change="applyFilters(1)"
            >
              <option value="featured">Recommended / Featured</option>
              <option value="latest">Newest First</option>
              <option value="salary_high">Highest Salary</option>
            </select>
            <button
              v-if="hasActiveFilters"
              type="button"
              class="text-primary-600 hover:underline font-semibold cursor-pointer"
              @click="resetFilters"
            >
              Reset Filters
            </button>
          </div>
        </div>

        <!-- Content Layout (optional left sidebar filters on directory) -->
        <div
          class="grid gap-6"
          :class="
            mode === 'directory' && filterPosition === 'left'
              ? 'grid-cols-1 lg:grid-cols-[260px_1fr]'
              : 'grid-cols-1'
          "
        >
          <aside
            v-if="mode === 'directory' && filterPosition === 'left'"
            class="p-5 space-y-4 h-fit"
            :class="cardClass"
            :style="cardSurfaceStyle"
          >
            <p class="text-xs font-bold uppercase tracking-wider" :class="profile.mutedTextClass">
              Refine Search
            </p>
            <div>
              <label class="block text-xs font-semibold mb-1.5" :class="profile.bodyTextClass">
                Industry
              </label>
              <ThemeSearchableSelect
                :model-value="filters.industry_id"
                :options="facets.industries || []"
                placeholder="All Industries"
                empty-label="All Industries"
                empty-value=""
                :compact="true"
                :select-class="`w-full px-3 py-2 text-xs outline-none ${selectClass}`"
                @update:model-value="
                  (val) => {
                    filters.industry_id = val ? String(val) : '';
                  }
                "
                @change="applyFilters(1)"
              />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1.5" :class="profile.bodyTextClass">
                Sort Order
              </label>
              <select
                v-model="filters.sort"
                class="w-full px-3 py-2 text-xs outline-none"
                :class="selectClass"
                @change="applyFilters(1)"
              >
                <option value="featured">Recommended / Featured</option>
                <option value="latest">Newest First</option>
                <option value="salary_high">Highest Salary</option>
              </select>
            </div>
            <button
              v-if="hasActiveFilters"
              type="button"
              class="w-full py-2 text-xs font-semibold cursor-pointer"
              :class="profile.outlineBtnClass"
              @click="resetFilters"
            >
              Reset All Filters
            </button>
          </aside>

          <div class="space-y-8 min-w-0">
            <!-- Loading Skeleton -->
            <div v-if="pending" class="grid gap-5" :class="cardsGridClass">
              <div v-for="i in 6" :key="i" class="p-6 animate-pulse space-y-3" :class="cardClass">
                <div class="h-5 rounded w-3/4 bg-current opacity-15" />
                <div class="h-4 rounded w-1/2 bg-current opacity-10" />
                <div class="h-4 rounded w-full bg-current opacity-10" />
              </div>
            </div>

            <!-- Empty State -->
            <ThemeEmptyState
              v-else-if="displayedJobs.length === 0"
              :theme-slug="themeSlug"
              icon="briefcase"
              :title="mode === 'directory' ? 'No matching jobs found' : 'Discover open roles'"
              :description="
                mode === 'directory'
                  ? 'Adjust your keyword, location, or employment filters to inspect all live opportunities.'
                  : 'No jobs match this filter yet. Reset filters or explore the full directory.'
              "
              :action-label="hasActiveFilters ? 'Clear All Filters' : 'Register as Employer'"
              :action-to="hasActiveFilters ? '' : '/employer/register'"
              @action="resetFilters"
            />

            <!-- SLIDER CAROUSEL MODE (when enable_slider checkbox is checked) -->
            <div v-else-if="isSliderActive" class="space-y-4">
              <div
                ref="sliderTrackRef"
                class="flex gap-5 overflow-x-auto scroll-smooth snap-x snap-mandatory pb-3"
                @scroll="onSliderScroll"
              >
                <div
                  v-for="(job, idx) in displayedJobs"
                  :key="job.id"
                  class="snap-start shrink-0"
                  :class="sliderCardWidthClass"
                >
                  <JobShowcaseCard
                    :job="job"
                    :index="idx"
                    :theme-slug="normalizedSlug"
                    layout="grid"
                    :card-style="cardStyle"
                    :card-surface-style="cardSurfaceStyle"
                    :card-frame-class="cardFrameClass"
                    :show-badges="showBadges"
                  />
                </div>
              </div>

              <div
                v-if="displayedJobs.length > 1"
                class="flex items-center justify-center gap-2 pt-1"
              >
                <button
                  v-for="(_, dotIdx) in displayedJobs"
                  :key="dotIdx"
                  type="button"
                  :aria-label="`Go to job slide ${dotIdx + 1}`"
                  class="cursor-pointer transition-all"
                  :class="activeSlide === dotIdx ? dotTheme.active : dotTheme.inactive"
                  @click="jumpToSlide(dotIdx)"
                />
              </div>
            </div>

            <!-- GRID / MATRIX / BENTO / LEDGER / PILL-STACK MODES (distinct per theme) -->
            <div v-else :class="cardsContainerClass">
              <div
                v-for="(job, idx) in displayedJobs"
                :key="job.id"
                :class="getGridItemSpanClass(idx)"
              >
                <JobShowcaseCard
                  :job="job"
                  :index="idx"
                  :theme-slug="normalizedSlug"
                  :layout="effectiveLayout"
                  :card-style="cardStyle"
                  :card-surface-style="cardSurfaceStyle"
                  :card-frame-class="cardFrameClass"
                  :show-badges="showBadges"
                  :featured-spotlight="
                    normalizedSlug === 'creative' && idx === 0 && displayedJobs.length >= 2
                  "
                  :matrix-cell="isMatrixGrid"
                  :sheet-row="isClassicSheet"
                  :compact-horizontal="useHorizontalRowLayout"
                />
              </div>
            </div>

            <!-- Home Bottom CTA -->
            <div v-if="mode === 'home' && displayedJobs.length > 0" class="text-center pt-1">
              <NuxtLink
                to="/jobs"
                class="inline-flex items-center gap-2 transition"
                :class="bottomCtaClass"
                :style="buttonStyle"
              >
                See More Jobs &rarr;
              </NuxtLink>
            </div>

            <ThemePagination
              v-if="mode === 'directory'"
              :current-page="currentPage"
              :last-page="lastPage"
              :total="total"
              :theme-slug="themeSlug"
              @change="applyFilters"
            />
          </div>
        </div>
      </template>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import ThemeSearchableSelect from '~/components/ui/ThemeSearchableSelect.vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';
import { normalizeThemeSlug } from '~/utils/themeTokens';
import JobShowcaseCard from './shared/JobShowcaseCard.vue';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';
import ThemePagination from './shared/ThemePagination.vue';

interface Props {
  mode?: 'home' | 'directory';
}

const props = withDefaults(defineProps<Props>(), {
  mode: 'directory',
});

const route = useRoute();
const { company, getPageMappingStyle } = useThemeConfig();

const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  themeSlug,
  profile,
  cardClass,
  cardStyle,
  cardSurfaceStyle,
  cardFrameClass,
  inputClass,
  selectClass,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  gridClass,
  layoutMode,
  filterPosition,
  showBadges,
  showIndustryPills,
  jobsLimit,
  enableSlider,
  columns,
  isHeaderCentered,
} = useResolvedSectionTheme('jobs-listing', {
  heading_text: props.mode === 'home' ? 'Open Job Opportunities' : 'Browse Open Jobs',
  subheading_text: 'Explore curated positions directly published by verified employers.',
});

const normalizedSlug = computed(() => normalizeThemeSlug(themeSlug.value));

const isSliderActive = computed(() => props.mode === 'home' && enableSlider.value);
const isSplitLayout = computed(
  () =>
    props.mode === 'home' && (normalizedSlug.value === 'modern' || normalizedSlug.value === 'bold'),
);
const isCenteredHeader = computed(() =>
  isHeaderCentered(
    normalizedSlug.value === 'default-theme' ||
      normalizedSlug.value === 'light-theme' ||
      normalizedSlug.value === 'classic',
  ),
);
const isMatrixGrid = computed(
  () =>
    normalizedSlug.value === 'corporate-theme' &&
    effectiveLayout.value === 'grid' &&
    !isSliderActive.value,
);
const isClassicSheet = computed(() => normalizedSlug.value === 'classic' && !isSliderActive.value);
const useHorizontalRowLayout = computed(() => {
  if (isSliderActive.value) return false;
  if (normalizedSlug.value === 'light-theme' || normalizedSlug.value === 'professional') {
    return true;
  }
  return props.mode === 'home' && displayedJobs.value.length === 1;
});

const sectionSurfaceClass = computed(() => {
  if (props.mode === 'directory') return profile.value.pageBgClass;
  switch (normalizedSlug.value) {
    case 'dark-theme':
      return 'bg-slate-950 text-slate-100 border-b border-slate-800';
    case 'light-theme':
      return 'bg-sky-50/40 text-slate-900 border-b border-sky-100';
    case 'corporate-theme':
      return 'bg-slate-50 text-slate-900 border-y border-slate-200';
    case 'creative':
      return 'bg-gradient-to-b from-white via-primary-50/20 to-white text-slate-900 border-b border-primary-100/60';
    case 'bold':
      return 'bg-white text-slate-950 border-b-4 border-slate-950';
    case 'classic':
      return 'bg-stone-50/60 text-stone-900 border-b border-stone-200';
    case 'modern':
      return 'bg-white text-zinc-950 border-b border-zinc-200/70';
    case 'professional':
      return 'bg-slate-50 text-slate-900 border-b border-slate-200';
    default:
      return 'bg-white text-slate-900 border-b border-slate-200/70';
  }
});

const splitRailClass = computed(() => {
  if (normalizedSlug.value === 'bold') {
    return {
      active: 'bg-slate-950 text-amber-300 border-2 border-slate-950 uppercase tracking-wide',
      inactive:
        'bg-white text-slate-950 border-2 border-slate-950 hover:bg-slate-950 hover:text-white uppercase tracking-wide',
    };
  }
  return {
    active: 'rounded-xl bg-zinc-950 text-white shadow-xs',
    inactive: 'rounded-xl bg-white hover:bg-zinc-100 border border-zinc-200 text-zinc-700',
  };
});

const headerLinkClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'dark-theme':
      return 'font-mono text-xs uppercase tracking-wider text-primary-300 hover:text-primary-200';
    case 'corporate-theme':
      return 'text-xs font-bold uppercase tracking-wider text-primary-700 hover:underline';
    default:
      return 'text-primary-600 hover:underline';
  }
});

const pillTheme = computed(() => {
  switch (normalizedSlug.value) {
    case 'dark-theme':
      return {
        active:
          'px-3.5 py-1.5 rounded-lg border border-primary-400/60 bg-primary-500/20 text-primary-200 text-xs font-mono font-bold',
        inactive:
          'px-3.5 py-1.5 rounded-lg border border-slate-800 bg-slate-900 hover:border-slate-700 text-slate-300 text-xs font-mono',
      };
    case 'corporate-theme':
      return {
        active:
          'px-3.5 py-1.5 rounded-none border border-primary-700 bg-primary-700 text-white text-xs font-bold uppercase tracking-wider',
        inactive:
          'px-3.5 py-1.5 rounded-none border border-slate-300 bg-white hover:border-primary-700 text-slate-700 text-xs font-bold uppercase tracking-wider',
      };
    case 'creative':
      return {
        active:
          'px-4 py-1.5 rounded-full bg-gradient-to-r from-primary-600 to-secondary-600 text-white text-xs font-extrabold shadow-sm',
        inactive:
          'px-4 py-1.5 rounded-full bg-white border border-primary-200 hover:border-primary-400 text-slate-700 text-xs font-bold',
      };
    case 'classic':
      return {
        active:
          'px-3 py-1.5 border-b-2 border-primary-700 text-primary-700 text-xs font-serif font-bold',
        inactive:
          'px-3 py-1.5 border-b-2 border-transparent text-stone-600 hover:text-stone-900 text-xs font-serif font-medium',
      };
    case 'light-theme':
      return {
        active:
          'px-4 py-1.5 rounded-full bg-primary-600 text-white text-xs font-semibold shadow-sm',
        inactive:
          'px-4 py-1.5 rounded-full bg-white hover:bg-sky-50 border border-sky-100 text-slate-700 text-xs font-semibold',
      };
    default:
      return {
        active:
          'px-3.5 py-1.5 rounded-lg bg-primary-600 text-white text-xs font-semibold shadow-sm',
        inactive:
          'px-3.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-primary-400 text-slate-700 text-xs font-semibold',
      };
  }
});

const sliderBtnClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'bold':
      return 'w-10 h-10 border-4 border-slate-950 bg-white hover:bg-slate-950 text-slate-950 hover:text-amber-300 font-black flex items-center justify-center';
    case 'dark-theme':
      return 'w-9 h-9 rounded-xl border border-slate-700 bg-slate-900 hover:border-primary-400 text-primary-300 font-mono text-sm flex items-center justify-center';
    case 'corporate-theme':
      return 'w-9 h-9 rounded-none border border-slate-300 bg-white hover:bg-primary-700 hover:text-white hover:border-primary-700 text-slate-800 text-sm font-bold flex items-center justify-center';
    case 'creative':
      return 'w-10 h-10 rounded-full bg-gradient-to-r from-primary-600 to-secondary-600 text-white text-sm font-bold shadow-md hover:shadow-lg flex items-center justify-center';
    case 'classic':
      return 'w-9 h-9 rounded-md border border-stone-300 bg-white hover:border-primary-700 hover:text-primary-700 text-stone-800 font-serif flex items-center justify-center';
    case 'modern':
      return 'w-9 h-9 rounded-full bg-zinc-950 hover:bg-primary-600 text-white text-xs font-bold flex items-center justify-center';
    case 'light-theme':
      return 'w-9 h-9 rounded-full bg-white border border-sky-200 hover:border-primary-500 text-primary-700 shadow-sm flex items-center justify-center';
    default:
      return 'w-9 h-9 rounded-lg border border-slate-200 bg-white hover:border-primary-500 text-slate-700 shadow-xs flex items-center justify-center';
  }
});

const dotTheme = computed(() => {
  if (normalizedSlug.value === 'bold') {
    return { active: 'w-6 h-2.5 bg-slate-950', inactive: 'w-2.5 h-2.5 bg-slate-300' };
  }
  if (normalizedSlug.value === 'dark-theme') {
    return {
      active: 'w-6 h-2 rounded-full bg-primary-400',
      inactive: 'w-2 h-2 rounded-full bg-slate-700',
    };
  }
  return {
    active: 'w-6 h-2 rounded-full bg-primary-600',
    inactive: 'w-2 h-2 rounded-full bg-slate-300 hover:bg-slate-400',
  };
});

const bottomCtaClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'bold':
      return 'px-5 py-2.5 rounded-none border-4 border-slate-950 bg-slate-950 hover:bg-white text-amber-300 hover:text-slate-950 text-xs font-black uppercase tracking-wider';
    case 'dark-theme':
      return 'px-6 py-2.5 rounded-xl border border-primary-500/40 bg-slate-900 hover:bg-primary-600 text-primary-300 hover:text-white text-xs font-mono font-bold';
    case 'corporate-theme':
      return 'px-6 py-2.5 rounded-none bg-slate-900 hover:bg-primary-700 text-white text-xs font-bold uppercase tracking-widest';
    case 'creative':
      return 'px-7 py-3 rounded-full bg-gradient-to-r from-primary-600 to-secondary-600 text-white text-sm font-extrabold shadow-md hover:shadow-lg';
    case 'classic':
      return 'px-6 py-2.5 rounded-md border border-stone-300 bg-white hover:bg-primary-700 hover:border-primary-700 hover:text-white text-xs font-sans font-bold uppercase tracking-widest text-stone-800 shadow-sm';
    case 'modern':
      return 'px-5 py-2.5 rounded-full bg-zinc-950 hover:bg-primary-600 text-white text-xs font-bold';
    case 'light-theme':
      return 'px-6 py-2.5 rounded-full border border-sky-200 bg-white hover:bg-primary-600 hover:border-primary-600 hover:text-white text-primary-700 text-xs font-bold shadow-sm';
    default:
      return 'px-6 py-2.5 rounded-lg border border-slate-300 bg-white hover:border-primary-600 hover:text-primary-700 text-slate-700 text-xs font-bold shadow-sm';
  }
});

const filters = reactive({
  q: String(route.query.q || ''),
  l: String(route.query.l || route.query.location || ''),
  employment_type: String(route.query.employment_type || ''),
  work_mode: String(route.query.work_mode || ''),
  industry_id: String(route.query.industry_id || ''),
  industry: String(route.query.industry || ''),
  employer_id: String(route.query.employer_id || ''),
  exp_max: String(route.query.exp_max || ''),
  salary_min: String(route.query.salary_min || ''),
  sort: String(route.query.sort || 'featured'),
});

const currentPage = ref(Number(route.query.page || 1));

watch(
  () => route.query,
  (q) => {
    filters.q = String(q.q || '');
    filters.l = String(q.l || q.location || '');
    filters.employment_type = String(q.employment_type || '');
    filters.work_mode = String(q.work_mode || '');
    filters.industry_id = String(q.industry_id || '');
    filters.industry = String(q.industry || '');
    filters.employer_id = String(q.employer_id || '');
    filters.exp_max = String(q.exp_max || '');
    filters.salary_min = String(q.salary_min || '');
    filters.sort = String(q.sort || 'featured');
    currentPage.value = Number(q.page || 1);
  },
);

const hostname = getCurrentHostname();
const perPage = computed(() => (props.mode === 'home' ? jobsLimit.value : 12));

const {
  data: jobPayload,
  pending,
  refresh,
} = await useAsyncData(
  () =>
    `portal-jobs-${props.mode}-${hostname}-${JSON.stringify(filters)}-${currentPage.value}-${perPage.value}`,
  async () => {
    try {
      return await portalFetch<any>('/api/portal/jobs', {
        query: {
          ...(filters.q ? { q: filters.q } : {}),
          ...(filters.l ? { l: filters.l } : {}),
          ...(filters.employment_type ? { employment_type: filters.employment_type } : {}),
          ...(filters.work_mode ? { work_mode: filters.work_mode } : {}),
          ...(filters.industry_id ? { industry_id: filters.industry_id } : {}),
          ...(filters.industry ? { industry: filters.industry } : {}),
          ...(filters.employer_id ? { employer_id: filters.employer_id } : {}),
          ...(filters.exp_max ? { exp_max: filters.exp_max } : {}),
          ...(filters.salary_min ? { salary_min: filters.salary_min } : {}),
          sort: filters.sort || 'featured',
          page: currentPage.value,
          per_page: perPage.value,
        },
      });
    } catch {
      return null;
    }
  },
  { watch: [currentPage, perPage] },
);

const jobs = computed(() => jobPayload.value?.data?.data || []);
const displayedJobs = computed(() =>
  props.mode === 'home' ? jobs.value.slice(0, jobsLimit.value) : jobs.value,
);
const total = computed(() => jobPayload.value?.data?.total || 0);
const lastPage = computed(() => jobPayload.value?.data?.last_page || 1);
const facets = computed(
  () => jobPayload.value?.facets || { industries: [], employment_types: [], work_modes: [] },
);

const homeFilterIndustries = computed(() => {
  const list = Array.isArray(facets.value?.industries) ? [...facets.value.industries] : [];
  const activeOnly = list
    .filter((i: any) => Number(i.active_jobs_count || 0) > 0)
    .sort((a: any, b: any) => Number(b.active_jobs_count || 0) - Number(a.active_jobs_count || 0));
  if (activeOnly.length > 0) return activeOnly.slice(0, 6);
  return list.slice(0, 5);
});

const hasActiveFilters = computed(() =>
  Boolean(
    filters.q ||
    filters.l ||
    filters.employment_type ||
    filters.work_mode ||
    filters.industry_id ||
    filters.industry ||
    filters.employer_id ||
    filters.exp_max ||
    filters.salary_min,
  ),
);

const effectiveLayout = computed(() => {
  if (layoutMode.value && layoutMode.value !== 'grid' && layoutMode.value !== 'featured_slider') {
    return layoutMode.value;
  }
  const mapping = getPageMappingStyle('job_list');
  if (mapping === 'list' || mapping === 'compact') return mapping;
  return 'grid';
});

const cardsGridClass = computed(() => {
  if (effectiveLayout.value === 'list') return 'grid-cols-1';
  if (effectiveLayout.value === 'compact') return 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3';
  if (
    props.mode === 'home' &&
    (normalizedSlug.value === 'default-theme' ||
      normalizedSlug.value === 'classic' ||
      normalizedSlug.value === 'professional') &&
    String(columns.value || '') === '3'
  ) {
    return 'grid-cols-1 md:grid-cols-2';
  }
  return gridClass.value;
});

const cardsContainerClass = computed(() => {
  if (isClassicSheet.value) {
    return 'max-w-5xl mx-auto border-y-2 border-stone-300 divide-y divide-stone-200 bg-white';
  }
  if (normalizedSlug.value === 'light-theme' && !isSliderActive.value) {
    return 'max-w-4xl mx-auto grid grid-cols-1 gap-3.5';
  }
  if (normalizedSlug.value === 'professional' && !isSliderActive.value) {
    return 'max-w-5xl mx-auto grid grid-cols-1 gap-3.5';
  }
  if (isMatrixGrid.value) {
    return 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 bg-slate-300 border border-slate-300 gap-px';
  }
  if (
    normalizedSlug.value === 'creative' &&
    props.mode === 'home' &&
    effectiveLayout.value === 'grid'
  ) {
    return 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-5';
  }
  if (props.mode === 'home' && displayedJobs.value.length === 1) {
    return 'max-w-4xl mx-auto grid grid-cols-1';
  }
  return `grid gap-5 ${cardsGridClass.value}`;
});

const getGridItemSpanClass = (idx: number): string => {
  if (
    normalizedSlug.value === 'creative' &&
    props.mode === 'home' &&
    effectiveLayout.value === 'grid' &&
    !isSliderActive.value
  ) {
    if (displayedJobs.value.length === 1) return 'lg:col-span-8 lg:col-start-3 md:col-span-2';
    return idx === 0 ? 'md:col-span-2 lg:col-span-12' : 'lg:col-span-4';
  }
  return '';
};

const sliderCardWidthClass = computed(() => {
  const cols = String(columns.value || '3');
  if (cols === '2') return 'w-[88%] sm:w-[75%] md:w-[calc(50%-0.625rem)]';
  if (cols === '4') return 'w-[85%] sm:w-[46%] lg:w-[calc(25%-0.9375rem)]';
  return 'w-[86%] sm:w-[48%] lg:w-[calc(33.333%-0.834rem)]';
});

const splitSliderCardWidthClass = 'w-[88%] sm:w-[68%] md:w-[calc(50%-0.625rem)]';

// Interactive Slider State & Helpers
const sliderTrackRef = ref<HTMLElement | null>(null);
const activeSlide = ref(0);

const jumpToSlide = (idx: number) => {
  const track = sliderTrackRef.value;
  if (!track) return;
  const child = track.children[idx] as HTMLElement | undefined;
  if (child) {
    track.scrollTo({ left: child.offsetLeft, behavior: 'smooth' });
    activeSlide.value = idx;
  }
};

const stepSlider = (dir: -1 | 1) => {
  const max = Math.max(0, displayedJobs.value.length - 1);
  if (max === 0) return;
  const next = Math.min(max, Math.max(0, activeSlide.value + dir));
  jumpToSlide(next);
};

const onSliderScroll = () => {
  const track = sliderTrackRef.value;
  if (!track || track.children.length === 0) return;
  const firstChild = track.children[0] as HTMLElement;
  const stepWidth = (firstChild?.offsetWidth || 320) + 20;
  activeSlide.value = Math.min(
    Math.max(0, Math.round(track.scrollLeft / stepWidth)),
    Math.max(0, displayedJobs.value.length - 1),
  );
};

const selectHomeIndustry = async (industryId: string) => {
  filters.industry_id = industryId;
  activeSlide.value = 0;
  await applyFilters(1);
};

const applyFilters = async (page = 1) => {
  currentPage.value = page;
  await refresh();
};

const resetFilters = async () => {
  filters.q = '';
  filters.l = '';
  filters.employment_type = '';
  filters.work_mode = '';
  filters.industry_id = '';
  filters.industry = '';
  filters.employer_id = '';
  filters.exp_max = '';
  filters.salary_min = '';
  filters.sort = 'featured';
  currentPage.value = 1;
  activeSlide.value = 0;
  await refresh();
};

const formatLabel = (val: string) =>
  String(val || '')
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (c) => c.toUpperCase());
</script>
