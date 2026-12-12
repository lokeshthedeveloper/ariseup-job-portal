<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-5xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Sub-Recruiter Team Management</h1>
            <p class="text-sm text-slate-600">
              Invite recruiters and hiring managers with granular feature permissions.
            </p>
          </div>
          <NuxtLink
            to="/employer/dashboard"
            class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
          >
            ← Back to Dashboard
          </NuxtLink>
        </div>

        <div
          v-if="statusMsg"
          class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium"
        >
          {{ statusMsg }}
        </div>
        <div
          v-if="errorMsg"
          class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium"
        >
          {{ errorMsg }}
        </div>

        <!-- Add Sub-Recruiter Card -->
        <form
          @submit.prevent="addMember"
          class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4"
        >
          <h2 class="text-lg font-bold text-slate-900">Add Sub-Recruiter</h2>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Full Name *</label>
              <input
                v-model="newForm.fullname"
                type="text"
                required
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Work Email *</label>
              <input
                v-model="newForm.email"
                type="email"
                required
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Mobile *</label>
              <input
                v-model="newForm.mobile_number"
                type="tel"
                required
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Password *</label>
              <input
                v-model="newForm.password"
                type="password"
                required
                minlength="8"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Role Label *</label>
              <select
                v-model="newForm.role_label"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white"
              >
                <option value="recruiter">Recruiter</option>
                <option value="hiring_manager">Hiring Manager</option>
              </select>
            </div>
            <div class="md:col-span-3">
              <label class="block text-xs font-bold text-slate-600 mb-1.5"
                >Allowed Permissions (bounded by portal plan)</label
              >
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                <label
                  v-for="perm in availablePermissions"
                  :key="perm.key"
                  class="flex items-center gap-2 text-xs text-slate-700 bg-slate-50 px-3 py-2 rounded-lg border border-slate-200 cursor-pointer"
                >
                  <input
                    v-model="newForm.permissions"
                    :value="perm.key"
                    type="checkbox"
                    class="rounded border-slate-300 text-primary-600"
                  />
                  <span>{{ perm.label || perm.key }}</span>
                </label>
              </div>
            </div>
          </div>

          <button
            type="submit"
            :disabled="saving"
            class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white font-semibold rounded-xl text-sm cursor-pointer"
          >
            {{ saving ? 'Adding Member...' : '+ Add Team Member' }}
          </button>
        </form>

        <!-- Team Members Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-lg font-bold text-slate-900">Recruiter Team Members</h2>
          </div>
          <div v-if="loadingTeam" class="p-8 text-sm text-slate-500">Loading team...</div>
          <div v-else-if="members.length === 0" class="p-10 text-center text-sm text-slate-500">
            No sub-recruiters added yet.
          </div>
          <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm text-left border-collapse">
              <thead>
                <tr class="border-b border-slate-200 text-xs uppercase text-slate-500 bg-slate-50">
                  <th class="py-3 px-6">Name & Email</th>
                  <th class="py-3 px-4">Role</th>
                  <th class="py-3 px-4">Permissions</th>
                  <th class="py-3 px-4">Status</th>
                  <th class="py-3 px-6 text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="m in members" :key="m.id" class="border-b border-slate-100">
                  <td class="py-3.5 px-6">
                    <div class="font-semibold text-slate-900">{{ m.fullname }}</div>
                    <div class="text-xs text-slate-500">{{ m.email }} • {{ m.mobile_number }}</div>
                  </td>
                  <td class="py-3.5 px-4 capitalize text-slate-700">
                    {{ (m.role_label || 'recruiter').replace(/_/g, ' ') }}
                  </td>
                  <td class="py-3.5 px-4">
                    <span class="text-xs text-slate-600"
                      >{{ (m.permissions || []).length }} permissions enabled</span
                    >
                  </td>
                  <td class="py-3.5 px-4">
                    <span
                      class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                      :class="
                        m.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'
                      "
                    >
                      {{ m.is_active ? 'Active' : 'Suspended' }}
                    </span>
                  </td>
                  <td class="py-3.5 px-6 text-right space-x-2">
                    <button
                      type="button"
                      @click="toggleMember(m.id)"
                      class="text-xs font-semibold text-primary-600 hover:underline cursor-pointer"
                    >
                      {{ m.is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                    <button
                      type="button"
                      @click="removeMember(m.id)"
                      class="text-xs font-semibold text-red-600 hover:underline cursor-pointer"
                    >
                      Remove
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token } = useEmployerAuth();

definePageMeta({
  layout: false,
  middleware: 'employer-auth',
});

const members = ref<Array<Record<string, any>>>([]);
const availablePermissions = ref<Array<{ key: string; label: string }>>([]);
const loadingTeam = ref(true);
const saving = ref(false);
const statusMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);

const newForm = reactive({
  fullname: '',
  email: '',
  mobile_number: '',
  password: '',
  role_label: 'recruiter',
  permissions: [] as string[],
});

const loadTeam = async () => {
  loadingTeam.value = true;
  try {
    const res = await portalFetch<any>('/api/employer/team', { token: token.value });
    members.value = res?.data?.members || [];
    availablePermissions.value = res?.data?.available_permissions || [];
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to load recruiter team.';
  } finally {
    loadingTeam.value = false;
  }
};

const addMember = async () => {
  saving.value = true;
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    await portalFetch('/api/employer/team', {
      method: 'POST',
      token: token.value,
      body: { ...newForm },
    });
    statusMsg.value = 'Sub-recruiter created successfully.';
    newForm.fullname = '';
    newForm.email = '';
    newForm.mobile_number = '';
    newForm.password = '';
    newForm.permissions = [];
    await loadTeam();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Failed to add sub-recruiter.';
  } finally {
    saving.value = false;
  }
};

const toggleMember = async (memberId: number) => {
  await portalFetch(`/api/employer/team/${memberId}/toggle-status`, {
    method: 'PATCH',
    token: token.value,
  });
  await loadTeam();
};

const removeMember = async (memberId: number) => {
  await portalFetch(`/api/employer/team/${memberId}`, {
    method: 'DELETE',
    token: token.value,
  });
  await loadTeam();
};

onMounted(loadTeam);

useHead({
  title: computed(() => `Recruiter Team - ${company.value?.name || 'Job Portal'}`),
});
</script>
