<template>
  <section id="sec-headline" class="p-6 md:p-7 space-y-4 scroll-mt-36" :class="cardClass">
    <div class="flex items-center justify-between gap-3">
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <div class="flex items-center gap-2">
          <h2 class="text-lg" :class="themeProfile.headingClass">Resume headline</h2>
          <button
            type="button"
            :title="internalEditing ? 'Cancel editing' : 'Edit headline & summary'"
            class="p-1.5 rounded-full transition cursor-pointer"
            :class="themeProfile.mutedTextClass"
            @click="internalEditing = !internalEditing"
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
      </div>

      <button
        v-if="!internalEditing"
        type="button"
        class="text-xs font-semibold text-primary-600 hover:underline cursor-pointer"
        @click="internalEditing = true"
      >
        {{ basicForm.headline ? 'Edit' : 'Add headline' }}
      </button>
    </div>

    <div v-if="!internalEditing" class="space-y-3">
      <p class="text-sm font-medium leading-relaxed" :class="themeProfile.bodyTextClass">
        {{
          basicForm.headline ||
          'Add a crisp headline highlighting your role, years of experience, and core stack.'
        }}
      </p>
      <div
        v-if="basicForm.summary"
        class="pt-3 border-t text-xs sm:text-sm leading-relaxed"
        :class="[themeProfile.dividerClass, themeProfile.mutedTextClass]"
      >
        {{ basicForm.summary }}
      </div>
    </div>

    <form v-else class="space-y-4" @submit.prevent="submitQuick">
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Professional Headline</label
        >
        <input
          v-model="internalBasicForm.headline"
          type="text"
          placeholder="e.g. Full-Stack Developer with 5+ years in Laravel, Vue & Cloud Architecture"
          class="w-full px-3 py-2.5 text-sm"
          :class="inputClass"
        />
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Profile Summary</label
        >
        <textarea
          v-model="internalBasicForm.summary"
          rows="3"
          placeholder="Summarize your achievements, domain focus, and strengths..."
          class="w-full px-3 py-2.5 text-sm"
          :class="textareaClass"
        />
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="submit"
          :disabled="saving"
          class="px-5 py-2 text-xs font-semibold cursor-pointer"
          :class="primaryBtnClass"
        >
          {{ saving ? 'Saving...' : 'Save Headline' }}
        </button>
        <button
          type="button"
          class="px-4 py-2 text-xs font-semibold cursor-pointer"
          :class="outlineBtnClass"
          @click="internalEditing = false"
        >
          Cancel
        </button>
      </div>
    </form>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import type { ThemeVisualProfile } from '~/utils/themeTokens';

const props = defineProps<{
  basicForm: Record<string, any>;
  themeProfile: ThemeVisualProfile;
  cardClass: string;
  inputClass: string;
  textareaClass: string;
  primaryBtnClass: string;
  outlineBtnClass: string;
  saving: boolean;
  eyebrow?: string;
}>();

const emit = defineEmits<{
  save: [];
}>();

const internalEditing = ref(false);
const internalBasicForm = computed(() => props.basicForm);

const submitQuick = () => {
  emit('save');
  internalEditing.value = false;
};
</script>
