<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      kicker="Direct Messaging"
      title="Messages"
      :subtitle="`1-to-1 communication on ${company?.name || 'this portal'}.`"
    >
      <template #header-actions>
        <NuxtLink
          :to="isEmployer ? '/employer/candidates' : '/employee/dashboard'"
          class="px-4 py-2 text-sm"
          :class="uiProfile.outlineBtnClass"
        >
          &larr; Back
        </NuxtLink>
      </template>

      <template
        #default="{
          profile,
          cardClass,
          inputClass,
          primaryBtnClass,
          outlineBtnClass,
          subPanelClass,
        }"
      >
        <div v-if="!activeToken" class="p-10 text-center space-y-4" :class="cardClass">
          <p class="text-base font-bold" :class="profile.headingClass">
            Sign in to view conversations
          </p>
          <div class="flex justify-center gap-3">
            <NuxtLink to="/employee/login" class="px-5 py-2 text-sm" :class="primaryBtnClass">
              Candidate Login
            </NuxtLink>
            <NuxtLink to="/employer/login" class="px-5 py-2 text-sm" :class="outlineBtnClass">
              Employer Login
            </NuxtLink>
          </div>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-12 gap-6">
          <div class="md:col-span-4 overflow-hidden" :class="cardClass">
            <div
              class="p-4 border-b font-bold text-sm"
              :class="[profile.dividerClass, profile.headingClass]"
            >
              Conversations
            </div>
            <div
              v-if="conversations.length === 0"
              class="p-6 text-xs"
              :class="profile.mutedTextClass"
            >
              No messages yet.
            </div>
            <div v-else class="divide-y" :class="profile.dividerClass">
              <button
                v-for="conv in conversations"
                :key="conv.id"
                type="button"
                class="w-full text-left p-4 transition cursor-pointer"
                :class="activeConvId === conv.id ? subPanelClass : ''"
                @click="selectConversation(conv.id)"
              >
                <p class="font-bold text-sm truncate" :class="profile.headingClass">
                  {{
                    isEmployer
                      ? conv.employee?.fullname
                      : conv.employer?.company_name || conv.employer?.fullname
                  }}
                </p>
                <p class="text-xs truncate" :class="profile.mutedTextClass">
                  {{ conv.subject || conv.job_posting?.title || 'Direct Chat' }}
                </p>
              </button>
            </div>
          </div>

          <div class="md:col-span-8 flex flex-col min-h-[420px] overflow-hidden" :class="cardClass">
            <div
              v-if="!activeConvId"
              class="flex-1 flex items-center justify-center p-8 text-sm"
              :class="profile.mutedTextClass"
            >
              Select a conversation to read and send messages.
            </div>
            <template v-else>
              <div
                class="p-4 border-b font-bold text-sm"
                :class="[profile.dividerClass, profile.headingClass]"
              >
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
                        : subPanelClass
                    "
                  >
                    <p class="text-[11px] opacity-75 mb-0.5">{{ m.sender_name }}</p>
                    <p>{{ m.body }}</p>
                  </div>
                </div>
              </div>
              <form
                class="p-4 border-t flex gap-2"
                :class="profile.dividerClass"
                @submit.prevent="sendMessage"
              >
                <input
                  v-model="draftBody"
                  type="text"
                  required
                  placeholder="Write a message..."
                  class="flex-1 px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
                <button
                  type="submit"
                  :disabled="sending"
                  class="px-5 py-2.5 text-sm"
                  :class="primaryBtnClass"
                >
                  Send
                </button>
              </form>
            </template>
          </div>
        </div>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import { portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

const route = useRoute();
const { company, themeSlug } = useThemeConfig();
const { token: empToken } = useEmployeeAuth();
const { token: employerToken } = useEmployerAuth();
const uiProfile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));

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
