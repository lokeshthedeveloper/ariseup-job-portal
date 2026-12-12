<template>
  <div class="w-full space-y-6">
    <!-- Success Banner -->
    <div
      v-if="isSuccess"
      class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md p-4 flex items-center justify-between shadow-sm text-sm"
    >
      <div class="flex items-center gap-2">
        <svg
          class="w-5 h-5 text-emerald-600 shrink-0"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
          />
        </svg>
        <span class="font-medium">{{ successMessage }}</span>
      </div>
      <button
        type="button"
        @click="reset"
        class="text-emerald-700 hover:text-emerald-900 font-semibold text-xs"
      >
        Dismiss
      </button>
    </div>

    <!-- Error Banner -->
    <div
      v-if="isError"
      class="bg-red-50 border border-red-200 text-red-800 rounded-md p-4 flex items-center justify-between shadow-sm text-sm"
    >
      <div class="flex items-center gap-2">
        <svg
          class="w-5 h-5 text-red-600 shrink-0"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
          />
        </svg>
        <div>
          <div class="font-medium">
            {{ error?.response?.data?.message || 'Failed to save role permissions.' }}
          </div>
          <ul
            v-if="validationErrors.length > 0"
            class="mt-1 list-disc list-inside text-xs space-y-0.5"
          >
            <li v-for="(errMsg, idx) in validationErrors" :key="idx">{{ errMsg }}</li>
          </ul>
        </div>
      </div>
      <button
        type="button"
        @click="reset"
        class="text-red-700 hover:text-red-900 font-semibold text-xs"
      >
        Dismiss
      </button>
    </div>

    <form @submit.prevent="submitForm" class="space-y-6">
      <!-- Role Metadata -->
      <div
        v-if="!hideRoleMetadata"
        class="bg-white rounded-lg border border-slate-200 shadow-sm p-6 space-y-4"
      >
        <div
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100"
        >
          <div>
            <h3 class="text-base font-bold text-slate-900">{{ headerTitle }}</h3>
            <p class="text-sm text-slate-500 mt-0.5">{{ headerSubtitle }}</p>
          </div>
          <span
            class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100"
          >
            {{ internalPermissionIds.length }} permissions selected
          </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="role_name" class="block text-sm font-medium text-slate-700 mb-1">
              Role Name <span class="text-red-500">*</span>
            </label>
            <input
              id="role_name"
              v-model="internalName"
              type="text"
              required
              :disabled="readOnly"
              placeholder="e.g. HR Manager"
              class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:border-indigo-600"
            />
          </div>

          <div v-if="targetScopes.length > 0">
            <label for="target_scope" class="block text-sm font-medium text-slate-700 mb-1">
              Target Portal Scope
            </label>
            <select
              id="target_scope"
              v-model="internalTargetScope"
              :disabled="readOnly"
              class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600"
            >
              <option
                v-for="scopeOption in targetScopes"
                :key="scopeOption.value"
                :value="scopeOption.value"
              >
                {{ scopeOption.label }}
              </option>
            </select>
          </div>

          <div class="md:col-span-2">
            <label for="role_description" class="block text-sm font-medium text-slate-700 mb-1">
              Description
            </label>
            <input
              id="role_description"
              v-model="internalDescription"
              type="text"
              :disabled="readOnly"
              placeholder="Describe what responsibilities this role holds"
              class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600"
            />
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-6 pt-2">
          <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input
              v-model="internalIsActive"
              type="checkbox"
              :disabled="readOnly"
              class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-600"
            />
            <span>Active Role</span>
          </label>

          <label
            v-if="showDefaultToggle"
            class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer"
          >
            <input
              v-model="internalIsDefault"
              type="checkbox"
              :disabled="readOnly"
              class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-600"
            />
            <span>Default Role for New Accounts</span>
          </label>
        </div>
      </div>

      <!-- Feature Permission Matrix -->
      <div class="space-y-4">
        <div
          v-if="groupedFeatures.length === 0"
          class="bg-white rounded-lg border border-slate-200 shadow-sm p-8 text-center"
        >
          <p class="text-sm font-semibold text-slate-800 m-0">
            No features configured for this scope
          </p>
          <p class="text-xs text-slate-500 m-0 mt-1">
            Contact your platform administrator if expected features are missing.
          </p>
        </div>

        <div
          v-for="group in groupedFeatures"
          :key="group.name"
          class="bg-white rounded-lg border border-slate-200 shadow-sm overflow-hidden"
        >
          <button
            type="button"
            @click="toggleGroup(group.name)"
            class="w-full px-5 py-3.5 bg-slate-50 hover:bg-slate-100 border-b border-slate-200 flex items-center justify-between text-left transition-all duration-200"
          >
            <div class="flex items-center gap-3">
              <span class="text-sm font-bold text-slate-800">{{ group.name }}</span>
              <span
                class="text-xs px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600"
              >
                {{ countGroupSelected(group.items) }} /
                {{ countGroupAvailable(group.items) }} actions
              </span>
            </div>
            <svg
              class="w-4 h-4 text-slate-500 transition-transform duration-200"
              :class="collapsedGroups[group.name] ? '-rotate-90' : ''"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M19 9l-7 7-7-7"
              />
            </svg>
          </button>

          <div v-show="!collapsedGroups[group.name]" class="divide-y divide-slate-100">
            <div
              v-for="feature in group.items"
              :key="feature.id"
              class="p-4 sm:px-5 transition-colors"
              :class="isFeatureDisabled(feature.key) ? 'bg-slate-50/75 opacity-75' : 'bg-white'"
            >
              <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="min-w-0 lg:w-1/3">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold text-slate-900">{{ feature.name }}</span>
                    <span
                      v-if="isFeatureDisabled(feature.key)"
                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200"
                    >
                      <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"
                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                        />
                      </svg>
                      Disabled by Plan / Super Admin
                    </span>
                  </div>
                  <p v-if="feature.description" class="text-xs text-slate-500 mt-1">
                    {{ feature.description }}
                  </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 lg:w-2/3 lg:justify-end">
                  <button
                    v-if="
                      !readOnly && !isFeatureDisabled(feature.key) && feature.permissions.length > 0
                    "
                    type="button"
                    @click="toggleFeatureRow(feature)"
                    class="px-2.5 py-1 rounded text-xs font-semibold border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 text-slate-600 transition-all duration-200"
                  >
                    {{ isFeatureAllSelected(feature) ? 'Unselect All' : 'Enable All' }}
                  </button>

                  <label
                    v-for="perm in feature.permissions"
                    :key="perm.id"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md border text-xs font-medium select-none transition-all duration-200"
                    :class="[
                      readOnly || isFeatureDisabled(feature.key)
                        ? 'border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed'
                        : internalPermissionIds.includes(perm.id)
                          ? 'border-indigo-300 bg-indigo-50 text-indigo-800 cursor-pointer'
                          : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 cursor-pointer',
                    ]"
                  >
                    <input
                      type="checkbox"
                      :value="perm.id"
                      :checked="internalPermissionIds.includes(perm.id)"
                      :disabled="readOnly || isFeatureDisabled(feature.key)"
                      @change="togglePermission(perm.id, feature.key)"
                      class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-600"
                    />
                    <span>{{ perm.label }}</span>
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer Submit Bar -->
      <div class="flex items-center justify-between pt-2">
        <a
          v-if="cancelUrl"
          :href="cancelUrl"
          class="px-6 py-2.5 text-sm font-medium rounded-md border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 shadow-sm transition-all duration-200"
        >
          Back
        </a>
        <div v-else></div>

        <span
          v-if="readOnly"
          class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200"
        >
          Read-only view (insufficient permission to modify)
        </span>
        <button
          v-else
          type="submit"
          :disabled="isPending"
          :class="isPending ? 'opacity-75 cursor-not-allowed' : 'hover:bg-indigo-700'"
          class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold rounded-md bg-indigo-600 text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-600 transition-all duration-200"
        >
          <svg
            v-if="isPending"
            class="animate-spin h-4 w-4 text-white"
            fill="none"
            viewBox="0 0 24 24"
          >
            <circle
              class="opacity-25"
              cx="12"
              cy="12"
              r="10"
              stroke="currentColor"
              stroke-width="4"
            />
            <path
              class="opacity-75"
              fill="currentColor"
              d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
            />
          </svg>
          <span>{{ isPending ? 'Saving...' : submitLabel }}</span>
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useMutation } from '@tanstack/vue-query';
import api from '../../utils/api';

const props = defineProps({
  features: {
    type: Array,
    required: true,
    default: () => [],
  },
  selectedPermissionIds: {
    type: Array,
    default: () => [],
  },
  disabledFeatureKeys: {
    type: Array,
    default: () => [],
  },
  roleData: {
    type: Object,
    default: () => ({}),
  },
  targetScopes: {
    type: Array,
    default: () => [],
  },
  submitUrl: {
    type: String,
    required: true,
  },
  httpMethod: {
    type: String,
    default: 'post',
  },
  redirectUrl: {
    type: String,
    default: '',
  },
  cancelUrl: {
    type: String,
    default: '',
  },
  headerTitle: {
    type: String,
    default: 'Role & Feature Permissions',
  },
  headerSubtitle: {
    type: String,
    default: 'Select which features and granular actions this role may access.',
  },
  submitLabel: {
    type: String,
    default: 'Save Role Permissions',
  },
  hideRoleMetadata: {
    type: Boolean,
    default: false,
  },
  showDefaultToggle: {
    type: Boolean,
    default: true,
  },
  readOnly: {
    type: Boolean,
    default: false,
  },
});

const internalName = ref('');
const internalDescription = ref('');
const internalTargetScope = ref('company');
const internalIsActive = ref(true);
const internalIsDefault = ref(false);
const internalPermissionIds = ref([]);
const collapsedGroups = ref({});
const successMessage = ref('Permissions saved successfully.');

onMounted(() => {
  internalName.value = props.roleData?.name || '';
  internalDescription.value = props.roleData?.description || '';
  internalTargetScope.value =
    props.roleData?.target_scope || (props.targetScopes?.[0]?.value ?? 'company');
  internalIsActive.value = props.roleData?.is_active ?? true;
  internalIsDefault.value = props.roleData?.is_default ?? false;
  internalPermissionIds.value = (props.selectedPermissionIds || []).map((id) => Number(id));
});

const groupedFeatures = computed(() => {
  const groups = new Map();
  props.features.forEach((feature) => {
    const groupName = feature.module_group || 'General';
    if (!groups.has(groupName)) {
      groups.set(groupName, []);
    }
    groups.get(groupName).push(feature);
  });

  return Array.from(groups.entries()).map(([name, items]) => ({ name, items }));
});

const isFeatureDisabled = (featureKey) => {
  return props.disabledFeatureKeys.includes(featureKey);
};

const validationErrors = computed(() => {
  const errObj = error.value?.response?.data?.errors;
  if (!errObj || typeof errObj !== 'object') return [];
  return Object.values(errObj).flat().filter(Boolean);
});

const toggleGroup = (groupName) => {
  collapsedGroups.value[groupName] = !collapsedGroups.value[groupName];
};

const isFeatureAllSelected = (feature) => {
  if (!feature.permissions || feature.permissions.length === 0) return false;
  return feature.permissions.every((perm) => internalPermissionIds.value.includes(perm.id));
};

const toggleFeatureRow = (feature) => {
  if (props.readOnly || isFeatureDisabled(feature.key)) return;
  const ids = feature.permissions.map((perm) => perm.id);
  if (isFeatureAllSelected(feature)) {
    internalPermissionIds.value = internalPermissionIds.value.filter((id) => !ids.includes(id));
  } else {
    const merged = new Set([...internalPermissionIds.value, ...ids]);
    internalPermissionIds.value = Array.from(merged);
  }
};

const togglePermission = (permissionId, featureKey) => {
  if (props.readOnly || isFeatureDisabled(featureKey)) return;
  if (internalPermissionIds.value.includes(permissionId)) {
    internalPermissionIds.value = internalPermissionIds.value.filter((id) => id !== permissionId);
  } else {
    internalPermissionIds.value = [...internalPermissionIds.value, permissionId];
  }
};

const countGroupSelected = (items) => {
  let count = 0;
  items.forEach((feature) => {
    if (isFeatureDisabled(feature.key)) return;
    feature.permissions.forEach((perm) => {
      if (internalPermissionIds.value.includes(perm.id)) count++;
    });
  });
  return count;
};

const countGroupAvailable = (items) => {
  let count = 0;
  items.forEach((feature) => {
    if (!isFeatureDisabled(feature.key)) {
      count += feature.permissions.length;
    }
  });
  return count;
};

const { isPending, isError, isSuccess, error, mutate, reset } = useMutation({
  mutationFn: async (payload) => {
    const method = (props.httpMethod || 'post').toLowerCase();
    const response =
      method === 'put'
        ? await api.put(props.submitUrl, payload)
        : await api.post(props.submitUrl, payload);
    return response.data;
  },
  onSuccess: (data) => {
    successMessage.value = data?.message || 'Role permissions saved successfully.';
    window.scrollTo({ top: 0, behavior: 'smooth' });
    if (props.redirectUrl) {
      setTimeout(() => {
        window.location.href = props.redirectUrl;
      }, 600);
    } else {
      setTimeout(() => reset(), 5000);
    }
  },
  onError: () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  },
});

const submitForm = () => {
  if (props.readOnly) return;
  mutate({
    name: internalName.value,
    description: internalDescription.value,
    target_scope: internalTargetScope.value,
    is_active: internalIsActive.value,
    is_default: internalIsDefault.value,
    permission_ids: internalPermissionIds.value,
  });
};
</script>
