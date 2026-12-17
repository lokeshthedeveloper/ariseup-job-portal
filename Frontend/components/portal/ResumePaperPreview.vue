<template>
  <article :class="paperFrameClass">
    <!-- Document Header (Adapts to active Resume Template & Theme) -->
    <header :class="headerClass">
      <div class="min-w-0">
        <p class="text-[10px] font-bold uppercase tracking-[0.2em] opacity-70">
          {{ title || 'Targeted Resume' }}
        </p>
        <h3 class="text-xl sm:text-2xl font-extrabold mt-0.5 truncate">
          {{ employee?.fullname || 'Candidate Name' }}
        </h3>
        <div class="flex flex-wrap gap-x-3 gap-y-1 text-xs opacity-80 mt-1">
          <span v-if="employee?.email">{{ employee.email }}</span>
          <span v-if="employee?.mobile_number">&bull; {{ employee.mobile_number }}</span>
        </div>
      </div>
      <span :class="templateBadgeClass">
        {{ String(templateSlug || 'professional').replace(/_/g, ' ') }}
      </span>
    </header>

    <!-- Ordered Dynamic Document Body -->
    <div class="space-y-4 text-xs sm:text-[13px] leading-relaxed">
      <template v-for="sec in orderedVisibleSections" :key="sec">
        <!-- SUMMARY -->
        <section v-if="sec === 'summary' && sectionsData?.summary" class="space-y-1">
          <h4 :class="sectionHeadingClass">Professional Summary</h4>
          <p class="whitespace-pre-line opacity-90">{{ sectionsData.summary }}</p>
        </section>

        <!-- SKILLS -->
        <section
          v-else-if="sec === 'skills' && (sectionsData?.skills || []).length > 0"
          class="space-y-1.5"
        >
          <h4 :class="sectionHeadingClass">Core Skills</h4>
          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="(sk, idx) in sectionsData.skills"
              :key="idx"
              class="px-2 py-0.5 text-[11px] font-semibold"
              :class="skillTagClass"
            >
              {{ typeof sk === 'string' ? sk : sk.skill_name || sk.name }}
            </span>
          </div>
        </section>

        <!-- EXPERIENCE -->
        <section
          v-else-if="sec === 'experience' && (sectionsData?.experience || []).length > 0"
          class="space-y-2"
        >
          <h4 :class="sectionHeadingClass">Experience</h4>
          <div
            v-for="(exp, idx) in sectionsData.experience"
            :key="idx"
            class="pl-3 border-l-2"
            :class="itemBorderClass"
          >
            <div class="flex flex-wrap justify-between gap-1 font-bold">
              <span>{{ exp.designation_name || exp.title || 'Role' }}</span>
              <span v-if="exp.start_date" class="text-[11px] font-normal opacity-75">
                {{ exp.start_date }} {{ exp.end_date ? `– ${exp.end_date}` : '– Present' }}
              </span>
            </div>
            <p class="text-[11px] font-semibold opacity-80">
              {{ exp.organization_name || exp.company }}
            </p>
            <p v-if="exp.job_description" class="text-xs opacity-80 mt-0.5">
              {{ exp.job_description }}
            </p>
          </div>
        </section>

        <!-- EDUCATION -->
        <section
          v-else-if="sec === 'education' && (sectionsData?.education || []).length > 0"
          class="space-y-1.5"
        >
          <h4 :class="sectionHeadingClass">Education</h4>
          <div
            v-for="(ed, idx) in sectionsData.education"
            :key="idx"
            class="flex justify-between gap-2"
          >
            <div>
              <strong class="block">{{ ed.course_name || ed.degree }}</strong>
              <span class="text-[11px] opacity-80">{{ ed.institute_name || ed.school }}</span>
            </div>
            <span v-if="ed.completion_year" class="text-[11px] font-mono opacity-75 shrink-0">
              {{ ed.completion_year }}
            </span>
          </div>
        </section>

        <!-- PROJECTS -->
        <section
          v-else-if="sec === 'projects' && (sectionsData?.projects || []).length > 0"
          class="space-y-1.5"
        >
          <h4 :class="sectionHeadingClass">Projects</h4>
          <div v-for="(pr, idx) in sectionsData.projects" :key="idx" class="space-y-0.5">
            <strong class="block">{{ pr.project_title || pr.title }}</strong>
            <p v-if="pr.technologies_used" class="text-[11px] opacity-75">
              Stack: {{ pr.technologies_used }}
            </p>
          </div>
        </section>
      </template>

      <section v-if="coverLetterText" class="pt-3 border-t space-y-1" :class="dividerClass">
        <h4 :class="sectionHeadingClass">Tailored Cover Note</h4>
        <p class="whitespace-pre-line opacity-85 italic text-xs">{{ coverLetterText }}</p>
      </section>

      <p
        v-if="!sectionsData?.summary && (sectionsData?.skills || []).length === 0"
        class="text-xs opacity-60 italic py-6 text-center"
      >
        Start typing your summary or skills on the editor panel to see the live typeset sheet update
        immediately.
      </p>
    </div>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import type { ThemeSlug } from '~/utils/themeTokens';

const props = defineProps<{
  themeSlug: ThemeSlug;
  title?: string;
  templateSlug?: string;
  employee: Record<string, any> | null;
  sectionOrder: string[];
  visibleSections: string[];
  sectionsData: Record<string, any>;
  coverLetterText?: string;
}>();

const orderedVisibleSections = computed(() =>
  (props.sectionOrder || []).filter((s) => (props.visibleSections || []).includes(s)),
);

const paperFrameClass = computed(() => {
  switch (props.themeSlug) {
    case 'classic':
      return 'bg-[#fcfaf5] text-stone-900 border-2 border-stone-400 rounded-xs p-6 sm:p-7 font-serif shadow-sm space-y-5';
    case 'bold':
      return 'bg-white text-slate-950 border-4 border-slate-950 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)] p-6 space-y-5';
    case 'corporate-theme':
      return 'bg-white text-slate-900 border border-slate-300 border-t-4 border-t-primary-700 rounded-xs p-6 space-y-5';
    case 'dark-theme':
      return 'bg-white text-slate-900 border border-slate-700 rounded-xl shadow-2xl p-6 space-y-5';
    default:
      return 'bg-white text-slate-900 border border-slate-200 rounded-2xl shadow-md p-6 sm:p-7 space-y-5';
  }
});

const headerClass = computed(() => {
  if (props.templateSlug === 'executive' || props.themeSlug === 'corporate-theme') {
    return 'bg-slate-900 text-white p-4 -mx-2 rounded-xs flex items-start justify-between gap-3';
  }
  if (props.themeSlug === 'bold') {
    return 'bg-amber-300 text-slate-950 border-2 border-slate-950 p-4 flex items-start justify-between gap-3';
  }
  return 'border-b-2 border-slate-900/80 pb-4 flex items-start justify-between gap-3';
});

const templateBadgeClass = computed(() => {
  if (props.themeSlug === 'bold') {
    return 'px-2 py-0.5 bg-slate-950 text-amber-300 text-[10px] font-black uppercase shrink-0';
  }
  return 'px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold uppercase shrink-0';
});

const sectionHeadingClass = computed(() => {
  if (props.themeSlug === 'bold') {
    return 'text-xs font-black uppercase tracking-widest bg-slate-950 text-white px-2 py-0.5 inline-block';
  }
  if (props.themeSlug === 'classic') {
    return 'text-xs font-bold uppercase tracking-[0.18em] text-stone-700 border-b border-stone-300 pb-0.5';
  }
  return 'text-xs font-bold uppercase tracking-wider text-primary-700 border-b border-slate-200 pb-1';
});

const skillTagClass = computed(() => {
  if (props.themeSlug === 'bold') return 'border border-slate-950 bg-amber-100 text-slate-950';
  if (props.themeSlug === 'classic') return 'border border-stone-300 bg-stone-100 text-stone-800';
  return 'rounded-md bg-slate-100 text-slate-800 border border-slate-200';
});

const itemBorderClass = computed(() =>
  props.themeSlug === 'bold' ? 'border-slate-950' : 'border-primary-300',
);
const dividerClass = computed(() =>
  props.themeSlug === 'classic' ? 'border-stone-300' : 'border-slate-200',
);
</script>
