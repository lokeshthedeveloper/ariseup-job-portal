<template>
  <div class="theme-customizer w-full font-sans" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    
    <!-- Alerts -->
    <div v-if="isSuccess" class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 flex items-center justify-between mb-4 shadow-sm text-sm">
      <div class="flex items-center">
        <svg class="w-4 h-4 mr-2 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <span>Theme preferences saved successfully!</span>
      </div>
      <button @click="dismissAlerts" class="text-emerald-600 hover:text-emerald-800">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
      </button>
    </div>

    <div v-if="isError" class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-3 flex items-center justify-between mb-4 shadow-sm text-sm">
      <div class="flex items-center">
        <svg class="w-4 h-4 mr-2 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <span>{{ error?.response?.data?.message || 'Failed to save preferences. Please try again.' }}</span>
      </div>
      <button @click="dismissAlerts" class="text-red-600 hover:text-red-800">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
      </button>
    </div>

    <form @submit.prevent="savePreferences">



      <!-- Brand Colors -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6">
        <div class="mb-4">
          <h3 class="text-base font-bold text-slate-800 m-0">Brand Colors</h3>
          <p class="text-sm text-slate-500 m-0 mt-1">Select your primary and secondary brand colors to be used across the portal.</p>
        </div>
        
        <div class="flex flex-col md:flex-row gap-6">
          <!-- Primary Color -->
          <div class="flex-1 bg-slate-50 border border-slate-100 rounded-lg p-4 flex items-center">
            <div class="mr-4">
              <label for="primary_color" class="block text-base font-bold text-slate-700 mb-1">Primary Color</label>
              <p class="text-sm text-slate-500 m-0">Used for main buttons and highlights</p>
            </div>
            <div class="ml-auto flex items-center gap-3">
              <span class="text-sm font-mono text-slate-600 bg-white px-2 py-1 border border-slate-200 rounded">{{ internalPrimaryColor }}</span>
              <div class="relative w-10 h-10 rounded-full overflow-hidden shadow-sm border-2 border-white ring-1 ring-slate-200 cursor-pointer">
                <input type="color" id="primary_color" v-model="internalPrimaryColor" class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0" />
              </div>
            </div>
          </div>

          <!-- Secondary Color -->
          <div class="flex-1 bg-slate-50 border border-slate-100 rounded-lg p-4 flex items-center">
            <div class="mr-4">
              <label for="secondary_color" class="block text-base font-bold text-slate-700 mb-1">Secondary Color</label>
              <p class="text-sm text-slate-500 m-0">Used for secondary buttons and accents</p>
            </div>
            <div class="ml-auto flex items-center gap-3">
              <span class="text-sm font-mono text-slate-600 bg-white px-2 py-1 border border-slate-200 rounded">{{ internalSecondaryColor }}</span>
              <div class="relative w-10 h-10 rounded-full overflow-hidden shadow-sm border-2 border-white ring-1 ring-slate-200 cursor-pointer">
                <input type="color" id="secondary_color" v-model="internalSecondaryColor" class="absolute -top-2 -left-2 w-14 h-14 cursor-pointer border-0 p-0" />
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Component-Level Themes -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-6">
        
        <!-- Apply to All Header -->
        <div class="mb-4 pb-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between">
          <div>
            <h3 class="text-base font-bold text-slate-800 m-0">Component Themes</h3>
            <p class="text-sm text-slate-500 m-0 mt-1">Select a specific theme for each component.</p>
          </div>
          
          <div class="mt-3 md:mt-0 flex items-center bg-slate-50 p-2 rounded-lg border border-slate-100">
            <span class="text-sm font-bold text-slate-600 mr-3 whitespace-nowrap">Quick Apply All:</span>
            <div class="flex flex-wrap gap-1.5">
              <button type="button" @click="applyToAll(null)" class="px-3 py-1.5 !rounded-lg text-[13px] font-medium transition-all bg-white text-slate-500 hover:bg-slate-100 border border-slate-200">
                None
              </button>
              <button type="button" v-for="theme in themes" :key="theme.id" @click="applyToAll(theme.id)" class="px-3 py-1.5 !rounded-lg text-[13px] font-medium transition-all bg-white text-gray-800 hover:bg-indigo-50 border border-indigo-200 hover:border-indigo-300">
                {{ theme.name }}
              </button>
            </div>
          </div>
        </div>
        
        <!-- Individual Components list -->
        <div class="space-y-3">
          <div v-for="component in components" :key="component.id" 
               class="flex flex-col md:flex-row md:items-center justify-between p-3 rounded-xl border border-slate-100 bg-slate-50 hover:bg-slate-100 transition-colors">
            
            <div class="mb-3 md:mb-0 flex items-center w-56 flex-shrink-0">
              <div class="w-10 h-10 rounded bg-white shadow-sm border border-slate-200 flex items-center justify-center mr-3 shrink-0">
                <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
              </div>
              <div class="flex flex-col justify-center pt-2">
                <h4 class="font-bold text-slate-800 m-0 leading-tight !text-[14px]">{{ component.name }}</h4>
                <p class="text-[13px] text-slate-500 m-0 font-mono truncate mt-0.5">{{ component.slug }}</p>
              </div>
            </div>

            <!-- Chips container -->
            <div class="flex flex-wrap items-center gap-1.5 md:flex-1 md:justify-end">
              <label class="cursor-pointer m-0 flex items-center">
                <input type="radio" :name="'component_' + component.id" :value="null" v-model="internalSelectedComponents[component.id]" class="sr-only">
                <div class="px-3 py-1.5 rounded-md text-[13px] font-medium transition-all"
                     :class="internalSelectedComponents[component.id] === null ? 'bg-slate-200 text-slate-800 ring-1 ring-slate-400' : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-200'">
                  None
                </div>
              </label>

              <label v-for="theme in themes" :key="theme.id" class="cursor-pointer m-0 flex items-center">
                <input type="radio" :name="'component_' + component.id" :value="theme.id" v-model="internalSelectedComponents[component.id]" class="sr-only">
                <div class="px-3 py-1.5 rounded-md text-[13px] font-medium transition-all whitespace-nowrap"
                     :class="internalSelectedComponents[component.id] === theme.id ? 'bg-indigo-600 text-white shadow-sm ring-1 ring-indigo-700' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200'">
                  {{ theme.name }}
                </div>
              </label>
            </div>

          </div>
        </div>
      </div>

      <!-- Footer Actions -->
      <div class="flex justify-end pt-0 mb-8">
        <button 
          type="submit" 
          :disabled="isPending"
          class="inline-flex items-center justify-center px-6 py-2.5 text-sm font-semibold text-white transition-all duration-200 bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 hover:shadow focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-600"
          :class="isPending ? 'opacity-75 cursor-not-allowed' : ''"
        >
          <svg v-if="isPending" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
          <span>{{ isPending ? 'Saving...' : 'Save Configuration' }}</span>
        </button>
      </div>

    </form>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useMutation } from '@tanstack/vue-query';
import api from '../../../utils/api';

const props = defineProps({
  themes: {
    type: Array,
    required: true,
    default: () => []
  },
  components: {
    type: Array,
    required: true,
    default: () => []
  },
  selectedTheme: {
    type: [Number, String],
    default: null
  },
  selectedComponents: {
    type: [Array, Object],
    default: () => ({})
  },
  primaryColor: {
    type: String,
    default: '#4f46e5'
  },
  secondaryColor: {
    type: String,
    default: '#1e293b'
  },
  submitUrl: {
    type: String,
    required: true
  }
});

// Setup Initial State
const internalSelectedComponents = ref({});
const internalPrimaryColor = ref(props.primaryColor);
const internalSecondaryColor = ref(props.secondaryColor);

// Initialize selected components mapping
onMounted(() => {
  // First, set everything to null so "None" is highlighted by default
  props.components.forEach(c => {
    internalSelectedComponents.value[c.id] = null;
  });

  // Then override with the saved selections from the database
  if (props.selectedComponents && !Array.isArray(props.selectedComponents)) {
    for (const [componentId, themeId] of Object.entries(props.selectedComponents)) {
      internalSelectedComponents.value[componentId] = themeId;
    }
  }
});

// Apply to All function
const applyToAll = (themeId) => {
  props.components.forEach(c => {
    internalSelectedComponents.value[c.id] = themeId;
  });
};



// TanStack Vue Query Mutation
const { isPending, isError, isSuccess, error, mutate, reset } = useMutation({
  mutationFn: async (payload) => {
    const response = await api.put(props.submitUrl, payload);
    return response.data;
  },
  onSuccess: () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    setTimeout(() => {
      reset();
    }, 5000);
  },
  onError: () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
});

// Actions
const dismissAlerts = () => {
  reset();
};

const savePreferences = () => {
  const componentsPayload = {};
  for (const [componentId, themeId] of Object.entries(internalSelectedComponents.value)) {
    if (themeId !== null) {
      componentsPayload[componentId] = themeId;
    }
  }

  mutate({
    primary_color: internalPrimaryColor.value,
    secondary_color: internalSecondaryColor.value,
    components: componentsPayload
  });
};
</script>
