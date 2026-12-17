<template>
  <section id="sec-accomplishments" class="p-6 md:p-7 space-y-6 scroll-mt-36" :class="cardClass">
    <div>
      <span
        v-if="eyebrow"
        class="block text-[10px] font-bold uppercase tracking-widest mb-1"
        :class="themeProfile.mutedTextClass"
      >
        {{ eyebrow }}
      </span>
      <h2 class="text-lg" :class="themeProfile.headingClass">
        Accomplishments, Links &amp; Preferences
      </h2>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Online Profiles -->
      <div class="space-y-3">
        <h3 class="text-sm font-bold" :class="themeProfile.headingClass">Online Profiles</h3>
        <form class="flex gap-2" @submit.prevent="$emit('add-link')">
          <input
            v-model="internalLinkForm.platform"
            type="text"
            required
            placeholder="GitHub"
            class="w-24 px-2.5 py-1.5 text-xs"
            :class="inputClass"
          />
          <input
            v-model="internalLinkForm.url"
            type="url"
            required
            placeholder="https://..."
            class="flex-1 min-w-0 px-2.5 py-1.5 text-xs"
            :class="inputClass"
          />
          <button type="submit" class="px-3 py-1.5 text-xs cursor-pointer" :class="primaryBtnClass">
            +
          </button>
        </form>
        <div
          v-for="lk in onlineProfiles"
          :key="lk.id"
          class="p-2.5 flex justify-between text-xs"
          :class="subPanelClass"
        >
          <span class="truncate"
            ><strong :class="themeProfile.headingClass">{{ lk.platform }}</strong
            >: {{ lk.url }}</span
          >
          <button
            type="button"
            class="text-rose-500 hover:underline cursor-pointer shrink-0 ml-2"
            @click="$emit('delete-item', 'online-profiles', lk.id)"
          >
            Remove
          </button>
        </div>
      </div>

      <!-- Languages Known -->
      <div class="space-y-3">
        <h3 class="text-sm font-bold" :class="themeProfile.headingClass">Languages Known</h3>
        <form class="space-y-2" @submit.prevent="$emit('add-language')">
          <div class="flex gap-2">
            <input
              v-model="internalLangForm.language_name"
              type="text"
              required
              placeholder="Language (e.g. English)"
              class="flex-1 min-w-0 px-2.5 py-1.5 text-xs"
              :class="inputClass"
            />
            <select
              v-model="internalLangForm.proficiency"
              class="px-2 py-1.5 text-xs"
              :class="selectClass"
            >
              <option value="Fluent">Fluent</option>
              <option value="Native">Native</option>
              <option value="Intermediate">Intermediate</option>
              <option value="Basic">Basic</option>
            </select>
          </div>
          <div class="flex items-center gap-3 text-xs" :class="themeProfile.bodyTextClass">
            <label class="flex items-center gap-1"
              ><input
                v-model="internalLangForm.can_read"
                type="checkbox"
                :class="themeProfile.checkboxClass"
              />
              Read</label
            >
            <label class="flex items-center gap-1"
              ><input
                v-model="internalLangForm.can_write"
                type="checkbox"
                :class="themeProfile.checkboxClass"
              />
              Write</label
            >
            <label class="flex items-center gap-1"
              ><input
                v-model="internalLangForm.can_speak"
                type="checkbox"
                :class="themeProfile.checkboxClass"
              />
              Speak</label
            >
            <button
              type="submit"
              class="ml-auto px-3 py-1 text-xs cursor-pointer"
              :class="primaryBtnClass"
            >
              + Add
            </button>
          </div>
        </form>
        <div
          v-for="lg in languages"
          :key="lg.id"
          class="p-2.5 flex justify-between text-xs"
          :class="subPanelClass"
        >
          <span
            ><strong :class="themeProfile.headingClass">{{ lg.language_name }}</strong> ({{
              lg.proficiency || 'Fluent'
            }})</span
          >
          <button
            type="button"
            class="text-rose-500 hover:underline cursor-pointer"
            @click="$emit('delete-item', 'languages', lg.id)"
          >
            Remove
          </button>
        </div>
      </div>

      <!-- Preferred Work Locations -->
      <div class="space-y-3">
        <h3 class="text-sm font-bold" :class="themeProfile.headingClass">
          Preferred Work Locations
        </h3>
        <form class="flex gap-2" @submit.prevent="$emit('add-location')">
          <input
            v-model="internalLocForm.city_name"
            type="text"
            required
            placeholder="City / Remote"
            class="flex-1 min-w-0 px-2.5 py-1.5 text-xs"
            :class="inputClass"
          />
          <button type="submit" class="px-3 py-1.5 text-xs cursor-pointer" :class="primaryBtnClass">
            + Add
          </button>
        </form>
        <div
          v-for="lp in locationPreferences"
          :key="lp.id"
          class="p-2.5 flex justify-between text-xs"
          :class="subPanelClass"
        >
          <span
            ><strong :class="themeProfile.headingClass">{{ lp.city_name }}</strong></span
          >
          <button
            type="button"
            class="text-rose-500 hover:underline cursor-pointer"
            @click="$emit('delete-item', 'location-preferences', lp.id)"
          >
            Remove
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import type { ThemeVisualProfile } from '~/utils/themeTokens';

const props = defineProps<{
  onlineProfiles: Array<Record<string, any>>;
  languages: Array<Record<string, any>>;
  locationPreferences: Array<Record<string, any>>;
  linkForm: Record<string, any>;
  langForm: Record<string, any>;
  locPrefForm: Record<string, any>;
  themeProfile: ThemeVisualProfile;
  cardClass: string;
  subPanelClass: string;
  inputClass: string;
  selectClass: string;
  primaryBtnClass: string;
  eyebrow?: string;
}>();

defineEmits<{
  'add-link': [];
  'add-language': [];
  'add-location': [];
  'delete-item': [section: string, id: number];
}>();

const internalLinkForm = computed(() => props.linkForm);
const internalLangForm = computed(() => props.langForm);
const internalLocForm = computed(() => props.locPrefForm);
</script>
