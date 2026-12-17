<template>
  <section id="sec-resume" class="p-6 md:p-7 space-y-5 scroll-mt-36" :class="cardClass">
    <div
      class="flex flex-wrap items-start justify-between gap-4 border-b pb-4"
      :class="themeProfile.dividerClass"
    >
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <h2 class="text-lg" :class="themeProfile.headingClass">Resume Document</h2>
        <p class="text-xs mt-0.5" :class="themeProfile.mutedTextClass">
          Supports PDF, DOC, DOCX, or TXT up to 5 MB. Auto-parses skills &amp; contact metadata.
        </p>
      </div>

      <div v-if="profile?.resume_strength_score !== undefined" class="min-w-[160px] space-y-1">
        <div class="flex items-center justify-between text-xs">
          <span :class="themeProfile.mutedTextClass">Strength</span>
          <strong :class="themeProfile.headingClass">
            {{ profile?.resume_strength_score || 0 }}/100
          </strong>
        </div>
        <div
          class="h-2 w-full rounded-full overflow-hidden"
          :class="themeProfile.isDark ? 'bg-slate-800' : 'bg-slate-100'"
        >
          <div
            class="h-full rounded-full bg-emerald-500 transition-all duration-300"
            :style="{
              width: `${Math.min(100, Number(profile?.resume_strength_score || 0))}%`,
            }"
          />
        </div>
      </div>
    </div>

    <ThemeFileDropzone
      label="Uploaded Resume"
      subtitle="Supported Formats: doc, docx, rtf, pdf, txt up to 5 MB"
      max-size-hint="Max 5 MB"
      accept=".pdf,.doc,.docx,.txt"
      action-label="Click to upload or drag & drop your resume"
      :browse-label="profile?.resume_file_name ? 'Update resume' : 'Choose Resume File'"
      uploading-label="Uploading & auto-parsing resume..."
      :uploading="uploading"
      :current-file-name="profile?.resume_file_name || null"
      :current-file-url="profile?.resume_file_url || null"
      :file-meta-text="resumeMetaText"
      @select="$emit('upload', $event)"
    />

    <div v-if="profile?.parsed_resume_data" class="space-y-3 pt-2">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-xs font-bold uppercase tracking-wider" :class="themeProfile.headingClass">
          Auto-Extracted Resume Data
        </h3>
        <button
          type="button"
          class="px-4 py-1.5 text-xs cursor-pointer"
          :class="primaryBtnClass"
          @click="$emit('apply-parsed')"
        >
          Apply Extracted Fields &amp; Skills
        </button>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs p-4" :class="subPanelClass">
        <div>
          <span class="block" :class="themeProfile.mutedTextClass">Detected Name</span>
          <strong :class="themeProfile.headingClass">
            {{ profile.parsed_resume_data.first_name || '—' }}
            {{ profile.parsed_resume_data.last_name || '' }}
          </strong>
        </div>
        <div>
          <span class="block" :class="themeProfile.mutedTextClass">Detected Email</span>
          <strong :class="themeProfile.headingClass">{{
            profile.parsed_resume_data.email || '—'
          }}</strong>
        </div>
        <div>
          <span class="block" :class="themeProfile.mutedTextClass">Detected Phone</span>
          <strong :class="themeProfile.headingClass">{{
            profile.parsed_resume_data.mobile_number || '—'
          }}</strong>
        </div>
        <div>
          <span class="block" :class="themeProfile.mutedTextClass">Detected Experience</span>
          <strong :class="themeProfile.headingClass"
            >{{ profile.parsed_resume_data.experience_years ?? '—' }} years</strong
          >
        </div>
        <div class="md:col-span-2">
          <span class="block" :class="themeProfile.mutedTextClass">Detected Skills</span>
          <strong :class="themeProfile.headingClass">
            {{
              (profile.parsed_resume_data.skills || []).map((s: any) => s.skill_name).join(', ') ||
              'None matched'
            }}
          </strong>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ThemeFileDropzone from '~/components/ui/ThemeFileDropzone.vue';
import type { ThemeVisualProfile } from '~/utils/themeTokens';

const props = defineProps<{
  profile: Record<string, any> | null;
  themeProfile: ThemeVisualProfile;
  cardClass: string;
  subPanelClass: string;
  primaryBtnClass: string;
  uploading: boolean;
  eyebrow?: string;
}>();

defineEmits<{
  upload: [file: File];
  'apply-parsed': [];
}>();

const resumeMetaText = computed(() => {
  const score = Number(props.profile?.resume_strength_score || 0);
  if (props.profile?.resume_uploaded_at) {
    const dt = new Date(props.profile.resume_uploaded_at);
    if (!Number.isNaN(dt.getTime())) {
      const formatted = dt.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
      });
      return `Uploaded on ${formatted} • Strength Score: ${score}/100`;
    }
  }
  return `Strength Score: ${score}/100`;
});
</script>
