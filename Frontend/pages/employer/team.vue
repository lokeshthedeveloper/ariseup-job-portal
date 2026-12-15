<template>
  <NuxtLayout name="theme">
    <EmployerDashboardShell
      page-title="Sub-Recruiter Team Management"
      page-subtitle="Invite recruiters and hiring managers with granular feature permissions."
    >
      <template #default="{ profile, cardClass, inputClass, selectClass, buttonClass }">
        <ThemeAlertBanner variant="success" :message="statusMsg" />
        <ThemeAlertBanner variant="error" :message="errorMsg" />

        <!-- Add Sub-Recruiter Card -->
        <form class="p-6 space-y-4" :class="cardClass" @submit.prevent="addMember">
          <h2 class="text-lg" :class="profile.headingClass">Add Sub-Recruiter</h2>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                Full Name *
              </label>
              <input
                v-model="newForm.fullname"
                type="text"
                required
                class="w-full px-3 py-2 text-sm"
                :class="inputClass"
              />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                Work Email *
              </label>
              <input
                v-model="newForm.email"
                type="email"
                required
                class="w-full px-3 py-2 text-sm"
                :class="inputClass"
              />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                Mobile *
              </label>
              <input
                v-model="newForm.mobile_number"
                type="tel"
                required
                class="w-full px-3 py-2 text-sm"
                :class="inputClass"
              />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                Password *
              </label>
              <input
                v-model="newForm.password"
                type="password"
                required
                minlength="8"
                class="w-full px-3 py-2 text-sm"
                :class="inputClass"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                Role Label *
              </label>
              <select
                v-model="newForm.role_label"
                class="w-full px-3 py-2 text-sm"
                :class="selectClass"
              >
                <option value="recruiter">Recruiter</option>
                <option value="hiring_manager">Hiring Manager</option>
              </select>
            </div>
            <div class="md:col-span-3">
              <label class="block text-xs font-bold mb-1.5" :class="profile.bodyTextClass">
                Allowed Permissions (bounded by portal plan)
              </label>
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                <label
                  v-for="perm in availablePermissions"
                  :key="perm.key"
                  class="flex items-center gap-2 text-xs px-3 py-2 cursor-pointer"
                  :class="profile.subPanelClass"
                >
                  <input
                    v-model="newForm.permissions"
                    :value="perm.key"
                    type="checkbox"
                    :class="profile.checkboxClass"
                  />
                  <span>{{ perm.label || perm.key }}</span>
                </label>
              </div>
            </div>
          </div>

          <button
            type="submit"
            :disabled="saving"
            class="px-5 py-2.5 text-sm disabled:opacity-60"
            :class="buttonClass"
          >
            {{ saving ? 'Adding Member...' : '+ Add Team Member' }}
          </button>
        </form>

        <ThemeDataTable
          title="Recruiter Team Members"
          :loading="loadingTeam"
          :is-empty="members.length === 0"
          :skeleton-rows="3"
          empty-title="No sub-recruiters added yet"
          empty-description="Invite recruiters above to collaborate on jobs and candidate screening."
        >
          <template #head>
            <th class="py-3 px-6">Name &amp; Email</th>
            <th class="py-3 px-4">Role</th>
            <th class="py-3 px-4">Permissions</th>
            <th class="py-3 px-4">Status</th>
            <th class="py-3 px-6 text-right">Actions</th>
          </template>

          <tr v-for="m in members" :key="m.id" :class="profile.tableRowClass">
            <td class="py-3.5 px-6">
              <div class="font-semibold" :class="profile.headingClass">{{ m.fullname }}</div>
              <div class="text-xs" :class="profile.mutedTextClass">
                {{ m.email }} &bull; {{ m.mobile_number }}
              </div>
            </td>
            <td class="py-3.5 px-4 capitalize" :class="profile.bodyTextClass">
              {{ (m.role_label || 'recruiter').replace(/_/g, ' ') }}
            </td>
            <td class="py-3.5 px-4 text-xs" :class="profile.mutedTextClass">
              {{ (m.permissions || []).length }} permissions enabled
            </td>
            <td class="py-3.5 px-4">
              <ThemeStatusBadge
                :label="m.is_active ? 'Active' : 'Suspended'"
                :tone="m.is_active ? 'success' : 'danger'"
                dot
              />
            </td>
            <td class="py-3.5 px-6 text-right space-x-3 text-xs font-semibold">
              <button
                type="button"
                class="hover:underline cursor-pointer"
                :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
                @click="toggleMember(m.id)"
              >
                {{ m.is_active ? 'Deactivate' : 'Activate' }}
              </button>
              <button
                type="button"
                class="hover:underline cursor-pointer"
                :class="profile.isDark ? 'text-rose-400' : 'text-rose-600'"
                @click="removeMember(m.id)"
              >
                Remove
              </button>
            </td>
          </tr>
        </ThemeDataTable>
      </template>
    </EmployerDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeDataTable from '~/components/ui/ThemeDataTable.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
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
