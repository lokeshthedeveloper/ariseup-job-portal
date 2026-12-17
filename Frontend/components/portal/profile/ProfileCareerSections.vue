<template>
  <section
    v-if="section === 'skills'"
    id="sec-skills"
    class="p-6 md:p-7 space-y-4 scroll-mt-36"
    :class="cardClass"
  >
    <!-- 1. SKILLS SECTION (Chips or Skill Strength Progress Bars depending on visualVariant) -->
    <div class="flex items-center justify-between gap-2">
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <h2 class="text-lg" :class="themeProfile.headingClass">Key skills</h2>
      </div>
      <span class="text-xs font-semibold" :class="themeProfile.mutedTextClass">
        {{ items.length }} added
      </span>
    </div>

    <!-- Visual Skill Bars in Dark / Corporate modes -->
    <div
      v-if="visualVariant === 'bars' && items.length > 0"
      class="grid grid-cols-1 sm:grid-cols-2 gap-3"
    >
      <div v-for="sk in items" :key="sk.id" class="p-3 space-y-1.5" :class="subPanelClass">
        <div class="flex items-center justify-between text-xs">
          <strong :class="themeProfile.headingClass">{{ sk.skill_name }}</strong>
          <div class="flex items-center gap-2">
            <span class="font-mono opacity-80">{{ sk.experience_years || 1 }}y</span>
            <button
              type="button"
              class="text-rose-500 hover:text-rose-400 cursor-pointer"
              @click="$emit('delete-item', 'skills', sk.id)"
            >
              &times;
            </button>
          </div>
        </div>
        <div
          class="h-1.5 w-full rounded-full overflow-hidden"
          :class="themeProfile.isDark ? 'bg-slate-800' : 'bg-slate-200'"
        >
          <div
            class="h-full rounded-full bg-primary-500"
            :style="{
              width: `${Math.min(100, Math.max(20, Number(sk.experience_years || 1) * 12))}%`,
            }"
          />
        </div>
      </div>
    </div>

    <!-- Standard / Pill Chips -->
    <div v-else class="flex flex-wrap gap-2">
      <span
        v-for="sk in items"
        :key="sk.id"
        class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold"
        :class="themeProfile.badgeClass"
      >
        {{ sk.skill_name }}
        <span v-if="sk.experience_years" class="opacity-70">({{ sk.experience_years }}y)</span>
        <button
          type="button"
          class="text-rose-500 hover:text-rose-600 cursor-pointer"
          @click="$emit('delete-item', 'skills', sk.id)"
        >
          &times;
        </button>
      </span>
      <p v-if="items.length === 0" class="text-xs" :class="themeProfile.mutedTextClass">
        No skills added yet. Add your primary skills below so recruiters can match you.
      </p>
    </div>

    <form
      class="flex flex-wrap gap-2 pt-3 border-t"
      :class="themeProfile.dividerClass"
      @submit.prevent="$emit('add-skill')"
    >
      <input
        v-model="internalForm.skill_name"
        type="text"
        required
        placeholder="Skill name (e.g. Laravel, React)"
        class="flex-1 min-w-[180px] px-3 py-2 text-sm"
        :class="inputClass"
      />
      <input
        v-model.number="internalForm.experience_years"
        type="number"
        min="0"
        max="40"
        placeholder="Years"
        class="w-24 px-3 py-2 text-sm"
        :class="inputClass"
      />
      <button type="submit" class="px-4 py-2 text-sm cursor-pointer" :class="primaryBtnClass">
        + Add Skill
      </button>
    </form>
  </section>

  <section
    v-else-if="section === 'employments'"
    id="sec-employments"
    class="p-6 md:p-7 space-y-4 scroll-mt-36"
    :class="cardClass"
  >
    <!-- 2. EMPLOYMENT SECTION (Cards, Connected Timeline, or HRIS Table) -->
    <div class="flex items-center justify-between gap-2">
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <h2 class="text-lg" :class="themeProfile.headingClass">Employment</h2>
      </div>
      <span class="text-xs font-semibold" :class="themeProfile.mutedTextClass">
        {{ items.length }} roles
      </span>
    </div>

    <!-- Connected Career Timeline Layout (Dark & Classic) -->
    <div
      v-if="visualVariant === 'timeline'"
      class="relative pl-6 space-y-4 border-l-2 ml-2"
      :class="themeProfile.isDark ? 'border-emerald-500/40' : 'border-stone-400'"
    >
      <div v-for="emp in items" :key="emp.id" class="relative p-3.5" :class="subPanelClass">
        <span
          class="absolute -left-[31px] top-4 w-3.5 h-3.5 rounded-full border-2"
          :class="
            themeProfile.isDark ? 'bg-emerald-400 border-slate-900' : 'bg-stone-800 border-white'
          "
        />
        <div class="flex items-start justify-between gap-2">
          <div>
            <strong :class="themeProfile.headingClass">{{ emp.designation_name }}</strong>
            <span class="block text-xs mt-0.5" :class="themeProfile.bodyTextClass">
              {{ emp.organization_name }}
            </span>
            <span
              v-if="emp.start_date"
              class="text-[11px] font-mono"
              :class="themeProfile.mutedTextClass"
            >
              Since {{ emp.start_date }}
            </span>
          </div>
          <button
            type="button"
            class="text-xs text-rose-500 hover:underline cursor-pointer"
            @click="$emit('delete-item', 'employments', emp.id)"
          >
            Remove
          </button>
        </div>
      </div>
    </div>

    <!-- Corporate Tabular Rows -->
    <div v-else-if="visualVariant === 'tabular'" :class="themeProfile.tableWrapClass">
      <div class="grid grid-cols-12 px-3 py-2 text-[11px]" :class="themeProfile.tableHeaderClass">
        <span class="col-span-5">Role / Designation</span>
        <span class="col-span-4">Organization</span>
        <span class="col-span-2">Start Date</span>
        <span class="col-span-1 text-right">Act</span>
      </div>
      <div
        v-for="emp in items"
        :key="emp.id"
        class="grid grid-cols-12 px-3 py-2.5 text-xs items-center"
        :class="themeProfile.tableRowClass"
      >
        <strong class="col-span-5 truncate" :class="themeProfile.headingClass">{{
          emp.designation_name
        }}</strong>
        <span class="col-span-4 truncate" :class="themeProfile.bodyTextClass">{{
          emp.organization_name
        }}</span>
        <span class="col-span-2 font-mono text-[11px]" :class="themeProfile.mutedTextClass">{{
          emp.start_date || '—'
        }}</span>
        <button
          type="button"
          class="col-span-1 text-right text-rose-600 hover:underline cursor-pointer"
          @click="$emit('delete-item', 'employments', emp.id)"
        >
          Del
        </button>
      </div>
    </div>

    <!-- Standard Clean Cards -->
    <div v-else class="space-y-2.5">
      <div
        v-for="emp in items"
        :key="emp.id"
        class="p-3.5 flex items-center justify-between text-sm"
        :class="subPanelClass"
      >
        <div>
          <strong :class="themeProfile.headingClass">{{ emp.designation_name }}</strong>
          <span :class="themeProfile.bodyTextClass"> at {{ emp.organization_name }}</span>
          <p v-if="emp.start_date" class="text-xs mt-0.5" :class="themeProfile.mutedTextClass">
            Started {{ emp.start_date }}
          </p>
        </div>
        <button
          type="button"
          class="text-xs text-rose-500 hover:underline cursor-pointer"
          @click="$emit('delete-item', 'employments', emp.id)"
        >
          Remove
        </button>
      </div>
    </div>

    <form
      class="grid grid-cols-1 md:grid-cols-4 gap-2 pt-3 border-t"
      :class="themeProfile.dividerClass"
      @submit.prevent="$emit('add-employment')"
    >
      <input
        v-model="internalForm.organization_name"
        type="text"
        required
        placeholder="Company Name"
        class="px-3 py-2 text-sm"
        :class="inputClass"
      />
      <input
        v-model="internalForm.designation_name"
        type="text"
        required
        placeholder="Job Title"
        class="px-3 py-2 text-sm"
        :class="inputClass"
      />
      <input
        v-model="internalForm.start_date"
        type="date"
        class="px-3 py-2 text-sm"
        :class="inputClass"
      />
      <button type="submit" class="px-4 py-2 text-sm cursor-pointer" :class="primaryBtnClass">
        + Add Employment
      </button>
    </form>
  </section>

  <section
    v-else-if="section === 'educations'"
    id="sec-educations"
    class="p-6 md:p-7 space-y-4 scroll-mt-36"
    :class="cardClass"
  >
    <!-- 3. EDUCATION SECTION -->
    <div class="flex items-center justify-between gap-2">
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <h2 class="text-lg" :class="themeProfile.headingClass">Education</h2>
      </div>
      <span class="text-xs font-semibold" :class="themeProfile.mutedTextClass">
        {{ items.length }} entries
      </span>
    </div>

    <div
      v-if="visualVariant === 'timeline'"
      class="relative pl-6 space-y-4 border-l-2 ml-2"
      :class="themeProfile.isDark ? 'border-slate-700' : 'border-stone-400'"
    >
      <div v-for="ed in items" :key="ed.id" class="relative p-3.5" :class="subPanelClass">
        <span
          class="absolute -left-[31px] top-4 w-3.5 h-3.5 rounded-full border-2"
          :class="
            themeProfile.isDark ? 'bg-primary-400 border-slate-900' : 'bg-stone-600 border-white'
          "
        />
        <div class="flex items-start justify-between gap-2 text-sm">
          <div>
            <strong :class="themeProfile.headingClass">{{ ed.course_name }}</strong>
            <span class="block text-xs mt-0.5" :class="themeProfile.bodyTextClass">
              {{ ed.institute_name }} ({{ ed.completion_year || '—' }})
            </span>
          </div>
          <button
            type="button"
            class="text-xs text-rose-500 hover:underline cursor-pointer"
            @click="$emit('delete-item', 'educations', ed.id)"
          >
            Remove
          </button>
        </div>
      </div>
    </div>

    <div v-else class="space-y-2.5">
      <div
        v-for="ed in items"
        :key="ed.id"
        class="p-3.5 flex items-center justify-between text-sm"
        :class="subPanelClass"
      >
        <div>
          <strong :class="themeProfile.headingClass">{{ ed.course_name }}</strong>
          <span :class="themeProfile.bodyTextClass">
            &mdash; {{ ed.institute_name }} ({{ ed.completion_year || '—' }})</span
          >
        </div>
        <button
          type="button"
          class="text-xs text-rose-500 hover:underline cursor-pointer"
          @click="$emit('delete-item', 'educations', ed.id)"
        >
          Remove
        </button>
      </div>
    </div>

    <form
      class="grid grid-cols-1 md:grid-cols-4 gap-2 pt-3 border-t"
      :class="themeProfile.dividerClass"
      @submit.prevent="$emit('add-education')"
    >
      <input
        v-model="internalForm.course_name"
        type="text"
        required
        placeholder="Degree / Course (e.g. B.Tech)"
        class="px-3 py-2 text-sm"
        :class="inputClass"
      />
      <input
        v-model="internalForm.institute_name"
        type="text"
        required
        placeholder="University / Institute"
        class="px-3 py-2 text-sm"
        :class="inputClass"
      />
      <input
        v-model.number="internalForm.completion_year"
        type="number"
        min="1970"
        max="2035"
        placeholder="Passing Year"
        class="px-3 py-2 text-sm"
        :class="inputClass"
      />
      <button type="submit" class="px-4 py-2 text-sm cursor-pointer" :class="primaryBtnClass">
        + Add Education
      </button>
    </form>
  </section>

  <section
    v-else-if="section === 'projects'"
    id="sec-projects"
    class="p-6 md:p-7 space-y-4 scroll-mt-36"
    :class="cardClass"
  >
    <!-- 4. PROJECTS SECTION -->
    <div class="flex items-center justify-between gap-2">
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <h2 class="text-lg" :class="themeProfile.headingClass">Projects</h2>
      </div>
      <span class="text-xs font-semibold" :class="themeProfile.mutedTextClass">
        {{ items.length }} projects
      </span>
    </div>

    <div class="space-y-2">
      <div
        v-for="pr in items"
        :key="pr.id"
        class="p-3 flex justify-between text-xs sm:text-sm"
        :class="subPanelClass"
      >
        <div>
          <strong :class="themeProfile.headingClass">{{ pr.project_title }}</strong>
          <p
            v-if="pr.technologies_used"
            class="text-xs mt-0.5"
            :class="themeProfile.mutedTextClass"
          >
            Stack: {{ pr.technologies_used }}
          </p>
        </div>
        <button
          type="button"
          class="text-xs text-rose-500 hover:underline cursor-pointer shrink-0 ml-2"
          @click="$emit('delete-item', 'projects', pr.id)"
        >
          Remove
        </button>
      </div>
    </div>

    <form
      class="grid grid-cols-1 md:grid-cols-3 gap-2 pt-3 border-t"
      :class="themeProfile.dividerClass"
      @submit.prevent="$emit('add-project')"
    >
      <input
        v-model="internalForm.project_title"
        type="text"
        required
        placeholder="Project Title"
        class="px-3 py-2 text-sm"
        :class="inputClass"
      />
      <input
        v-model="internalForm.technologies_used"
        type="text"
        placeholder="Tech Stack"
        class="px-3 py-2 text-sm"
        :class="inputClass"
      />
      <button type="submit" class="px-4 py-2 text-sm cursor-pointer" :class="primaryBtnClass">
        + Add Project
      </button>
    </form>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import type { ThemeVisualProfile } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    section: 'skills' | 'employments' | 'educations' | 'projects';
    items: Array<Record<string, any>>;
    formState: Record<string, any>;
    themeProfile: ThemeVisualProfile;
    cardClass: string;
    subPanelClass: string;
    inputClass: string;
    primaryBtnClass: string;
    visualVariant?: 'standard' | 'timeline' | 'tabular' | 'bars';
    eyebrow?: string;
  }>(),
  {
    visualVariant: 'standard',
    eyebrow: '',
  },
);

defineEmits<{
  'add-skill': [];
  'add-employment': [];
  'add-education': [];
  'add-project': [];
  'delete-item': [section: string, id: number];
}>();

const internalForm = computed(() => props.formState);
</script>
