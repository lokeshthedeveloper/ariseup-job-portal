<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell>
      <div class="space-y-6">
        <div
          class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Messages</h1>
            <p class="text-sm text-slate-600">
              1-to-1 communication on {{ company?.name || 'this portal' }}.
            </p>
          </div>
          <NuxtLink
            :to="isEmployer ? '/employer/candidates' : '/employee/dashboard'"
            class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
          >
            ← Back
          </NuxtLink>
        </div>

        <div
          v-if="!activeToken"
          class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-3"
        >
          <p class="text-base font-bold text-slate-900">Sign in to view conversations</p>
          <div class="flex justify-center gap-3">
            <NuxtLink
              to="/employee/login"
              class="px-5 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold"
              >Candidate Login</NuxtLink
            >
            <NuxtLink
              to="/employer/login"
              class="px-5 py-2 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold"
              >Employer Login</NuxtLink
            >
          </div>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-12 gap-6">
          <div
            class="md:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden"
          >
            <div class="p-4 border-b border-slate-100 font-bold text-sm text-slate-900">
              Conversations
            </div>
            <div v-if="conversations.length === 0" class="p-6 text-xs text-slate-500">
              No messages yet.
            </div>
            <div v-else class="divide-y divide-slate-100">
              <button
                v-for="conv in conversations"
                :key="conv.id"
                type="button"
                @click="selectConversation(conv.id)"
                class="w-full text-left p-4 hover:bg-slate-50 transition cursor-pointer"
                :class="activeConvId === conv.id ? 'bg-primary-50/60' : ''"
              >
                <p class="font-bold text-sm text-slate-900 truncate">
                  {{
                    isEmployer
                      ? conv.employee?.fullname
                      : conv.employer?.company_name || conv.employer?.fullname
                  }}
                </p>
                <p class="text-xs text-slate-500 truncate">
                  {{ conv.subject || conv.job_posting?.title || 'Direct Chat' }}
                </p>
              </button>
            </div>
          </div>

          <div
            class="md:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-xs flex flex-col min-h-[420px]"
          >
            <div
              v-if="!activeConvId"
              class="flex-1 flex items-center justify-center p-8 text-sm text-slate-500"
            >
              Select a conversation to read and send messages.
            </div>
            <template v-else>
              <div class="p-4 border-b border-slate-100 font-bold text-sm text-slate-900">
                {{ activeConvSubject }}
              </div>
              <div class="flex-1 p-4 space-y-3 overflow-y-auto max-h-[420px]">
                <div
                  v-for="m in messages"
                  :key="m.id"
                  class="flex"
                  :class="
                    (isEmployer && m.sender_type === 'Employer') ||
                    (!isEmployer && m.sender_type === 'Employee')
                      ? 'justify-end'
                      : 'justify-start'
                  "
                >
                  <div
                    class="max-w-[75%] rounded-2xl px-4 py-2.5 text-sm"
                    :class="
                      (isEmployer && m.sender_type === 'Employer') ||
                      (!isEmployer && m.sender_type === 'Employee')
                        ? 'bg-primary-600 text-white'
                        : 'bg-slate-100 text-slate-900'
                    "
                  >
                    <p class="text-[11px] opacity-75 mb-0.5">{{ m.sender_name }}</p>
                    <p>{{ m.body }}</p>
                  </div>
                </div>
              </div>
              <form @submit.prevent="sendMessage" class="p-4 border-t border-slate-100 flex gap-2">
                <input
                  v-model="draftBody"
                  type="text"
                  required
                  placeholder="Write a message..."
                  class="flex-1 px-4 py-2.5 border border-slate-300 rounded-xl text-sm"
                />
                <button
                  type="submit"
                  :disabled="sending"
                  class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm cursor-pointer"
                >
                  Send
                </button>
              </form>
            </template>
          </div>
        </div>
      </div>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import { portalFetch } from '~/utils/api';

const route = useRoute();
const { company } = useThemeConfig();
const { token: empToken } = useEmployeeAuth();
const { token: employerToken } = useEmployerAuth();

definePageMeta({
  layout: false,
});

const isEmployer = computed(() => Boolean(employerToken.value));
const activeToken = computed(() => employerToken.value || empToken.value || null);
const apiPrefix = computed(() => (isEmployer.value ? '/api/employer/chat' : '/api/employee/chat'));

const conversations = ref<Array<Record<string, any>>>([]);
const activeConvId = ref<number | null>(null);
const activeConvSubject = ref('');
const messages = ref<Array<Record<string, any>>>([]);
const draftBody = ref('');
const sending = ref(false);
let pollTimer: ReturnType<typeof setInterval> | null = null;

const loadConversations = async () => {
  if (!activeToken.value) return;
  const res = await portalFetch<any>(`${apiPrefix.value}/conversations`, {
    token: activeToken.value,
  });
  conversations.value = res?.data || [];
};

const selectConversation = async (id: number) => {
  if (!activeToken.value) return;
  activeConvId.value = id;
  const res = await portalFetch<any>(`${apiPrefix.value}/conversations/${id}/messages`, {
    token: activeToken.value,
  });
  activeConvSubject.value = res?.data?.conversation?.subject || 'Conversation';
  messages.value = res?.data?.messages || [];
};

const sendMessage = async () => {
  if (!activeToken.value || !activeConvId.value || !draftBody.value.trim()) return;
  sending.value = true;
  try {
    await portalFetch(`${apiPrefix.value}/conversations/${activeConvId.value}/messages`, {
      method: 'POST',
      token: activeToken.value,
      body: { body: draftBody.value },
    });
    draftBody.value = '';
    await selectConversation(activeConvId.value);
  } finally {
    sending.value = false;
  }
};

onMounted(async () => {
  if (!activeToken.value) return;
  if (route.query.application_id) {
    try {
      const opened = await portalFetch<any>(`${apiPrefix.value}/open`, {
        method: 'POST',
        token: activeToken.value,
        body: { application_id: Number(route.query.application_id) },
      });
      await loadConversations();
      if (opened?.data?.id) {
        await selectConversation(opened.data.id);
      }
    } catch {
      await loadConversations();
    }
  } else {
    await loadConversations();
  }

  pollTimer = setInterval(() => {
    if (activeConvId.value) {
      selectConversation(activeConvId.value);
    }
  }, 8000);
});

onUnmounted(() => {
  if (pollTimer) clearInterval(pollTimer);
});

useHead({
  title: computed(() => `Messages - ${company.value?.name || 'Job Portal'}`),
});
</script>
