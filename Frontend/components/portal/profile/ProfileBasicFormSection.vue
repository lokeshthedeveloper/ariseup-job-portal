<template>
  <form
    id="sec-basic"
    class="p-6 md:p-7 space-y-5 scroll-mt-36"
    :class="cardClass"
    @submit.prevent="$emit('save')"
  >
    <div class="border-b pb-3" :class="themeProfile.dividerClass">
      <span
        v-if="eyebrow"
        class="block text-[10px] font-bold uppercase tracking-widest mb-1"
        :class="themeProfile.mutedTextClass"
      >
        {{ eyebrow }}
      </span>
      <h2 class="text-lg" :class="themeProfile.headingClass">Career profile &amp; basic details</h2>
      <p class="text-xs mt-0.5" :class="themeProfile.mutedTextClass">
        Powers your identity card, compensation expectations, and location match.
      </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >First Name *</label
        >
        <input
          v-model="internalForm.first_name"
          type="text"
          required
          class="w-full px-3 py-2.5 text-sm"
          :class="inputClass"
        />
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Last Name</label
        >
        <input
          v-model="internalForm.last_name"
          type="text"
          class="w-full px-3 py-2.5 text-sm"
          :class="inputClass"
        />
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Mobile Number *</label
        >
        <input
          v-model="internalForm.mobile_number"
          type="tel"
          required
          class="w-full px-3 py-2.5 text-sm"
          :class="inputClass"
        />
      </div>
    </div>

    <div>
      <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
        >Professional Headline</label
      >
      <input
        v-model="internalForm.headline"
        type="text"
        placeholder="e.g. Full-Stack Laravel & Vue Engineer (5 yrs)"
        class="w-full px-3 py-2.5 text-sm"
        :class="inputClass"
      />
    </div>

    <div>
      <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
        >Career Summary</label
      >
      <textarea
        v-model="internalForm.summary"
        rows="3"
        placeholder="Summarize your experience, strengths, and achievements..."
        class="w-full px-3 py-2.5 text-sm"
        :class="textareaClass"
      />
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Exp (Years)</label
        >
        <input
          v-model.number="internalForm.total_experience_years"
          type="number"
          min="0"
          max="50"
          class="w-full px-3 py-2 text-sm"
          :class="inputClass"
        />
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Exp (Months)</label
        >
        <input
          v-model.number="internalForm.total_experience_months"
          type="number"
          min="0"
          max="11"
          class="w-full px-3 py-2 text-sm"
          :class="inputClass"
        />
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Current CTC</label
        >
        <input
          v-model.number="internalForm.current_ctc"
          type="number"
          min="0"
          class="w-full px-3 py-2 text-sm"
          :class="inputClass"
        />
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Expected CTC</label
        >
        <input
          v-model.number="internalForm.expected_ctc"
          type="number"
          min="0"
          class="w-full px-3 py-2 text-sm"
          :class="inputClass"
        />
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Notice Period</label
        >
        <select
          v-model="internalForm.notice_period_id"
          class="w-full px-3 py-2 text-sm"
          :class="selectClass"
        >
          <option :value="null">Select</option>
          <option v-for="np in meta.notice_periods || []" :key="np.id" :value="np.id">
            {{ np.name }}
          </option>
        </select>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Industry</label
        >
        <ThemeSearchableSelect
          v-model="internalForm.industry_id"
          :options="meta.industries || []"
          placeholder="Search & select industry..."
          empty-label="Select Industry"
          :empty-value="null"
          :select-class="`w-full px-3 py-2.5 text-sm ${selectClass}`"
        />
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Department</label
        >
        <select
          v-model="internalForm.department_id"
          class="w-full px-3 py-2.5 text-sm"
          :class="selectClass"
        >
          <option :value="null">Select Department</option>
          <option v-for="dept in meta.departments || []" :key="dept.id" :value="dept.id">
            {{ dept.name }}
          </option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Availability</label
        >
        <select
          v-model="internalForm.availability_status"
          class="w-full px-3 py-2.5 text-sm"
          :class="selectClass"
        >
          <option value="immediately_available">Immediately Available</option>
          <option value="actively_looking">Actively Looking</option>
          <option value="open_to_offers">Open to Offers</option>
          <option value="not_looking">Not Looking</option>
        </select>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Country</label
        >
        <select
          v-model="internalForm.country_id"
          class="w-full px-3 py-2.5 text-sm"
          :class="selectClass"
          @change="$emit('country-change')"
        >
          <option :value="null">Select Country</option>
          <option v-for="c in meta.countries || []" :key="c.id" :value="c.id">
            {{ c.name }}
          </option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >State</label
        >
        <select
          v-model="internalForm.state_id"
          class="w-full px-3 py-2.5 text-sm"
          :class="selectClass"
          @change="$emit('state-change')"
        >
          <option :value="null">Select State</option>
          <option v-for="s in states" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass">City</label>
        <select
          v-model="internalForm.city_id"
          class="w-full px-3 py-2.5 text-sm"
          :class="selectClass"
        >
          <option :value="null">Select City</option>
          <option v-for="ct in cities" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
        </select>
      </div>
    </div>

    <div>
      <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
        >Address</label
      >
      <input
        v-model="internalForm.address_line"
        type="text"
        class="w-full px-3 py-2.5 text-sm"
        :class="inputClass"
      />
    </div>

    <button
      type="submit"
      :disabled="saving"
      class="px-6 py-2.5 text-sm cursor-pointer disabled:opacity-60"
      :class="primaryBtnClass"
    >
      {{ saving ? 'Saving...' : 'Save Profile Details' }}
    </button>
  </form>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ThemeSearchableSelect from '~/components/ui/ThemeSearchableSelect.vue';
import type { ThemeVisualProfile } from '~/utils/themeTokens';

const props = defineProps<{
  basicForm: Record<string, any>;
  meta: Record<string, any>;
  states: Array<{ id: number; name: string }>;
  cities: Array<{ id: number; name: string }>;
  themeProfile: ThemeVisualProfile;
  cardClass: string;
  inputClass: string;
  selectClass: string;
  textareaClass: string;
  primaryBtnClass: string;
  saving: boolean;
  eyebrow?: string;
}>();

defineEmits<{
  save: [];
  'country-change': [];
  'state-change': [];
}>();

const internalForm = computed(() => props.basicForm);
</script>
