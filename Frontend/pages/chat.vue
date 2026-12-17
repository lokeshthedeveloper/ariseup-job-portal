<template>
  <NuxtLayout name="theme">
    <component :is="chatShellComponent" v-bind="chatShellProps">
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
          textareaClass,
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

        <!-- =================================================================
             MULTI-THEME MESSENGER WORKSPACE
             - modern: 3-Pane Linear/Slack Desk (Threads | Flat Chronological Feed | Job Context)
             - corporate-theme & classic: Correspondence Mail Thread Cards + Subject Table
             - professional: Right-Rail Thread Inbox (Thread Stage Left, Inbox Right)
             - creative: Detached Rounded Studio Panels
             - bold: Neo-Brutalist Stamped Inbox
             - dark-theme: Obsidian Command Messenger
             - light-theme / default-theme: Split SaaS Bubble Messenger
             ================================================================= -->
        <div v-else :class="outerLayoutClass">
          <!-- 1. CONVERSATIONS LIST PANE -->
          <aside
            :class="[
              cardClass,
              threadListContainerClass,
              activeConvId && mobilePane === 'thread' ? 'hidden md:flex' : 'flex',
              'flex-col overflow-hidden',
            ]"
          >
            <div class="p-4 border-b space-y-3" :class="[profile.dividerClass]">
              <div class="flex items-center justify-between gap-2">
                <div>
                  <span
                    class="block text-[10px] font-bold uppercase tracking-widest"
                    :class="profile.mutedTextClass"
                  >
                    {{
                      uiProfile.slug === 'classic'
                        ? 'Dispatch Index'
                        : uiProfile.slug === 'corporate-theme'
                          ? 'Mail Queue'
                          : 'Inbox'
                    }}
                  </span>
                  <h2 class="text-sm font-bold" :class="profile.headingClass">
                    Conversations ({{ filteredConversations.length }})
                  </h2>
                </div>
                <span
                  v-if="uiProfile.slug === 'dark-theme'"
                  class="inline-flex items-center gap-1.5 text-[10px] font-mono text-emerald-400"
                >
                  <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" /> LIVE
                </span>
              </div>
              <input
                v-model="searchQuery"
                type="search"
                placeholder="Filter by name, company, role..."
                class="w-full px-3 py-1.5 text-xs"
                :class="inputClass"
              />
            </div>

            <div
              v-if="filteredConversations.length === 0"
              class="p-6 text-xs text-center flex-1"
              :class="profile.mutedTextClass"
            >
              {{ searchQuery ? 'No matching conversations found.' : 'No messages yet.' }}
            </div>

            <div
              v-else
              class="divide-y overflow-y-auto max-h-[520px]"
              :class="profile.dividerClass"
            >
              <button
                v-for="conv in filteredConversations"
                :key="conv.id"
                type="button"
                class="w-full text-left p-3.5 transition cursor-pointer flex items-start gap-3"
                :class="
                  activeConvId === conv.id
                    ? uiProfile.slug === 'bold'
                      ? 'bg-amber-200'
                      : uiProfile.slug === 'corporate-theme'
                        ? 'bg-slate-100 border-l-4 border-l-primary-700'
                        : subPanelClass
                    : ''
                "
                @click="openConversation(conv.id)"
              >
                <div
                  class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                  :class="avatarClass(conv.id)"
                >
                  {{ getInitials(conversationPartnerName(conv)) }}
                </div>
                <div class="min-w-0 flex-1">
                  <p class="font-bold text-sm truncate" :class="profile.headingClass">
                    {{ conversationPartnerName(conv) }}
                  </p>
                  <p class="text-xs truncate mt-0.5" :class="profile.mutedTextClass">
                    {{ conv.subject || conv.job_posting?.title || 'Direct Chat' }}
                  </p>
                </div>
              </button>
            </div>
          </aside>

          <!-- 2. ACTIVE THREAD / CORRESPONDENCE PANE -->
          <section
            :class="[
              cardClass,
              threadStageContainerClass,
              !activeConvId || mobilePane === 'thread' ? 'flex' : 'hidden md:flex',
              'flex-col min-h-[500px] overflow-hidden',
            ]"
          >
            <div
              v-if="!activeConvId"
              class="flex-1 flex flex-col items-center justify-center p-8 text-center space-y-2"
              :class="profile.mutedTextClass"
            >
              <p class="text-sm font-semibold" :class="profile.headingClass">
                Select a conversation to inspect messages
              </p>
              <p class="text-xs max-w-sm">
                Messages synced cleanly with employer interviews, offers, and job applications.
              </p>
            </div>

            <template v-else>
              <!-- Thread Top Bar -->
              <div
                class="p-4 border-b flex items-center justify-between gap-3"
                :class="profile.dividerClass"
              >
                <div class="flex items-center gap-3 min-w-0">
                  <button
                    type="button"
                    class="md:hidden px-2.5 py-1 text-xs cursor-pointer"
                    :class="outlineBtnClass"
                    @click="mobilePane = 'list'"
                  >
                    &larr; Inbox
                  </button>
                  <div
                    class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                    :class="avatarClass(activeConvId)"
                  >
                    {{ getInitials(conversationPartnerName(activeConversation)) }}
                  </div>
                  <div class="min-w-0">
                    <h3 class="font-bold text-sm truncate" :class="profile.headingClass">
                      {{ conversationPartnerName(activeConversation) }}
                    </h3>
                    <p class="text-xs truncate" :class="profile.mutedTextClass">
                      {{ activeConvSubject }}
                    </p>
                  </div>
                </div>

                <NuxtLink
                  v-if="activeConversation?.job_posting?.slug"
                  :to="`/jobs/${activeConversation.job_posting.slug}`"
                  class="px-3 py-1 text-xs shrink-0"
                  :class="outlineBtnClass"
                >
                  View Job &rarr;
                </NuxtLink>
              </div>

              <!-- MESSAGE FEED: 3 Visual Modes (Correspondence Cards / Linear Flat Rows / Chat Bubbles) -->
              <div class="flex-1 p-4 sm:p-5 space-y-3 overflow-y-auto max-h-[440px]">
                <!-- MODE A: Corporate / Classic -> Full-Width Correspondence Letter / Email Thread Cards -->
                <template v-if="['corporate-theme', 'classic'].includes(uiProfile.slug)">
                  <article
                    v-for="m in messages"
                    :key="m.id"
                    class="p-4 border space-y-2"
                    :class="[
                      isOwnMessage(m)
                        ? 'border-l-4 border-l-primary-700 ' + subPanelClass
                        : profile.dividerClass,
                      uiProfile.slug === 'classic' ? 'font-serif bg-[#fcfaf5]' : '',
                    ]"
                  >
                    <div
                      class="flex flex-wrap items-center justify-between gap-2 pb-1.5 border-b text-xs"
                      :class="profile.dividerClass"
                    >
                      <strong :class="profile.headingClass">
                        From: {{ m.sender_name }}
                        <span v-if="isOwnMessage(m)" class="ml-1 text-[10px] uppercase opacity-70"
                          >(You)</span
                        >
                      </strong>
                      <span v-if="m.created_at" class="text-[11px]" :class="profile.mutedTextClass">
                        {{ formatTimestamp(m.created_at) }}
                      </span>
                    </div>
                    <p
                      class="text-sm whitespace-pre-line leading-relaxed"
                      :class="profile.bodyTextClass"
                    >
                      {{ m.body }}
                    </p>
                  </article>
                </template>

                <!-- MODE B: Modern -> Linear/Slack Flat Chronological Stream -->
                <template v-else-if="uiProfile.slug === 'modern'">
                  <div
                    v-for="m in messages"
                    :key="m.id"
                    class="flex items-start gap-3 p-2.5 rounded-xl hover:bg-zinc-50 transition"
                  >
                    <div
                      class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold shrink-0"
                      :class="
                        isOwnMessage(m) ? 'bg-primary-600 text-white' : 'bg-zinc-200 text-zinc-800'
                      "
                    >
                      {{ getInitials(m.sender_name) }}
                    </div>
                    <div class="min-w-0 flex-1">
                      <div class="flex items-baseline gap-2">
                        <strong class="text-xs font-bold" :class="profile.headingClass">{{
                          m.sender_name
                        }}</strong>
                        <span
                          v-if="m.created_at"
                          class="text-[10px]"
                          :class="profile.mutedTextClass"
                        >
                          {{ formatTimestamp(m.created_at) }}
                        </span>
                      </div>
                      <p class="text-sm mt-0.5 leading-relaxed" :class="profile.bodyTextClass">
                        {{ m.body }}
                      </p>
                    </div>
                  </div>
                </template>

                <!-- MODE C: Creative, Dark, Bold, Light, Professional, Default -> Chat Bubbles -->
                <template v-else>
                  <div
                    v-for="m in messages"
                    :key="m.id"
                    class="flex"
                    :class="isOwnMessage(m) ? 'justify-end' : 'justify-start'"
                  >
                    <div
                      class="max-w-[78%] px-4 py-2.5 text-sm space-y-1"
                      :class="bubbleClass(m, subPanelClass)"
                    >
                      <div class="flex items-center justify-between gap-3 text-[10px] opacity-75">
                        <span class="font-bold">{{ m.sender_name }}</span>
                        <span v-if="m.created_at">{{ formatTimestamp(m.created_at) }}</span>
                      </div>
                      <p class="whitespace-pre-line leading-relaxed">{{ m.body }}</p>
                    </div>
                  </div>
                </template>
              </div>

              <!-- Composer Bar (Formal textarea in Corporate/Classic, Inline bar in others) -->
              <form
                class="p-4 border-t flex gap-2"
                :class="[
                  profile.dividerClass,
                  ['corporate-theme', 'classic'].includes(uiProfile.slug)
                    ? 'flex-col'
                    : 'items-center',
                ]"
                @submit.prevent="sendMessage"
              >
                <textarea
                  v-if="['corporate-theme', 'classic'].includes(uiProfile.slug)"
                  v-model="draftBody"
                  rows="2"
                  required
                  placeholder="Compose formal reply..."
                  class="w-full px-3.5 py-2.5 text-sm"
                  :class="textareaClass"
                />
                <input
                  v-else
                  v-model="draftBody"
                  type="text"
                  required
                  placeholder="Write a message..."
                  class="flex-1 px-4 py-2.5 text-sm"
                  :class="inputClass"
                />
                <div
                  :class="
                    ['corporate-theme', 'classic'].includes(uiProfile.slug)
                      ? 'flex justify-end'
                      : ''
                  "
                >
                  <button
                    type="submit"
                    :disabled="sending"
                    class="px-5 py-2.5 text-sm cursor-pointer disabled:opacity-50"
                    :class="primaryBtnClass"
                  >
                    {{ sending ? 'Sending...' : 'Send' }}
                  </button>
                </div>
              </form>
            </template>
          </section>

          <!-- 3. RIGHT THREAD CONTEXT INSPECTOR (Modern 3-Pane Only) -->
          <aside
            v-if="uiProfile.slug === 'modern'"
            class="hidden xl:flex xl:col-span-3 flex-col p-5 space-y-4 h-fit"
            :class="cardClass"
          >
            <div>
              <span
                class="block text-[10px] font-bold uppercase tracking-wider"
                :class="profile.mutedTextClass"
              >
                Thread Context
              </span>
              <h3 class="text-sm font-bold mt-0.5" :class="profile.headingClass">
                {{
                  activeConversation
                    ? conversationPartnerName(activeConversation)
                    : 'No Active Thread'
                }}
              </h3>
            </div>
            <div
              v-if="activeConversation"
              class="space-y-3 text-xs pt-3 border-t"
              :class="profile.dividerClass"
            >
              <div>
                <span class="block text-[10px] uppercase" :class="profile.mutedTextClass"
                  >Subject</span
                >
                <strong :class="profile.bodyTextClass">{{ activeConvSubject }}</strong>
              </div>
              <div v-if="activeConversation.job_posting?.title">
                <span class="block text-[10px] uppercase" :class="profile.mutedTextClass"
                  >Linked Role</span
                >
                <NuxtLink
                  v-if="activeConversation.job_posting?.slug"
                  :to="`/jobs/${activeConversation.job_posting.slug}`"
                  class="font-semibold text-primary-600 hover:underline"
                >
                  {{ activeConversation.job_posting.title }} &rarr;
                </NuxtLink>
                <span v-else :class="profile.bodyTextClass">{{
                  activeConversation.job_posting.title
                }}</span>
              </div>
              <div class="p-3 rounded-xl" :class="subPanelClass">
                <span class="block font-semibold" :class="profile.headingClass"
                  >Auto-Sync Active</span
                >
                <span class="block mt-0.5" :class="profile.mutedTextClass">
                  Messages refresh automatically every 8 seconds.
                </span>
              </div>
            </div>
          </aside>
        </div>
      </template>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import { portalFetch } from '~/utils/api';

const route = useRoute();
const { company, resolveThemeComponent } = useThemeConfig();
const { token: empToken, employee } = useEmployeeAuth();
const { token: employerToken } = useEmployerAuth();

definePageMeta({
  layout: false,
});

const isEmployer = computed(() => Boolean(employerToken.value));
const isEmployee = computed(() => !isEmployer.value && Boolean(empToken.value));
const { profile: empProfile } = useResolvedSectionTheme('employee-dashboard');
const { profile: employerProfile } = useResolvedSectionTheme('employer-dashboard');
const { profile: guestProfile } = useResolvedSectionTheme('employee-login');

const uiProfile = computed(() => {
  if (isEmployer.value) return employerProfile.value;
  if (isEmployee.value) return empProfile.value;
  return guestProfile.value;
});

const chatShellComponent = computed(() => {
  if (isEmployer.value) return EmployerDashboardShell;
  if (isEmployee.value) return resolveThemeComponent('employee-dashboard');
  return PortalWorkspaceShell;
});

const chatShellProps = computed(() => {
  const subtitle = `1-to-1 communication on ${company.value?.name || 'this portal'}.`;
  if (isEmployer.value) {
    return {
      pageTitle: 'Messages',
      pageSubtitle: subtitle,
    };
  }
  if (isEmployee.value) {
    return {
      company: employee.value?.company || company.value,
      employee: employee.value,
      showWelcomeCard: false,
      kicker: 'Direct Messaging',
      pageTitle: 'Messages',
      pageSubtitle: subtitle,
    };
  }
  return {
    kicker: 'Direct Messaging',
    title: 'Messages',
    subtitle,
  };
});

const activeToken = computed(() => employerToken.value || empToken.value || null);
const apiPrefix = computed(() => (isEmployer.value ? '/api/employer/chat' : '/api/employee/chat'));

const conversations = ref<Array<Record<string, any>>>([]);
const searchQuery = ref('');
const mobilePane = ref<'list' | 'thread'>('list');
const activeConvId = ref<number | null>(null);
const activeConvSubject = ref('');
const messages = ref<Array<Record<string, any>>>([]);
const draftBody = ref('');
const sending = ref(false);
let pollTimer: ReturnType<typeof setInterval> | null = null;

const activeConversation = computed(
  () => conversations.value.find((c) => c.id === activeConvId.value) || null,
);

const conversationPartnerName = (conv: Record<string, any> | null) => {
  if (!conv) return 'Conversation';
  return isEmployer.value
    ? conv.employee?.fullname || 'Candidate'
    : conv.employer?.company_name || conv.employer?.fullname || 'Employer';
};

const filteredConversations = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return conversations.value;
  return conversations.value.filter((conv) => {
    const partner = conversationPartnerName(conv).toLowerCase();
    const subject = String(conv.subject || conv.job_posting?.title || '').toLowerCase();
    return partner.includes(q) || subject.includes(q);
  });
});

const getInitials = (name: string) =>
  (name || 'U')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0])
    .join('')
    .toUpperCase();

const formatTimestamp = (raw: string) => {
  const dt = new Date(raw);
  if (Number.isNaN(dt.getTime())) return '';
  return dt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

const isOwnMessage = (m: Record<string, any>) =>
  (isEmployer.value && m.sender_type === 'Employer') ||
  (!isEmployer.value && m.sender_type === 'Employee');

const outerLayoutClass = computed(() => {
  const slug = uiProfile.value.slug;
  if (slug === 'creative') return 'grid grid-cols-1 md:grid-cols-12 gap-5';
  if (slug === 'modern') return 'grid grid-cols-1 md:grid-cols-12 gap-4';
  return 'grid grid-cols-1 md:grid-cols-12 gap-6';
});

const threadListContainerClass = computed(() => {
  const slug = uiProfile.value.slug;
  if (slug === 'professional') return 'md:col-span-4 md:order-2';
  if (slug === 'modern') return 'md:col-span-4 xl:col-span-3';
  return 'md:col-span-4';
});

const threadStageContainerClass = computed(() => {
  const slug = uiProfile.value.slug;
  if (slug === 'professional') return 'md:col-span-8 md:order-1';
  if (slug === 'modern') return 'md:col-span-8 xl:col-span-6';
  return 'md:col-span-8';
});

const avatarClass = (id: number | null) => {
  if (uiProfile.value.slug === 'bold')
    return 'bg-amber-300 text-slate-950 border-2 border-slate-950';
  if (uiProfile.value.slug === 'dark-theme')
    return 'bg-slate-800 text-emerald-400 border border-slate-700';
  return (id || 0) % 2 === 0 ? 'bg-primary-100 text-primary-700' : 'bg-slate-200 text-slate-700';
};

const bubbleClass = (m: Record<string, any>, subPanelClass: string) => {
  const own = isOwnMessage(m);
  if (uiProfile.value.slug === 'bold') {
    return own
      ? 'bg-slate-950 text-amber-300 border-2 border-slate-950 font-medium'
      : 'bg-amber-100 text-slate-950 border-2 border-slate-950';
  }
  if (uiProfile.value.slug === 'creative') {
    return own
      ? 'rounded-3xl bg-gradient-to-r from-primary-600 to-secondary-600 text-white shadow-sm'
      : 'rounded-3xl ' + subPanelClass;
  }
  return own ? 'rounded-2xl bg-primary-600 text-white' : 'rounded-2xl ' + subPanelClass;
};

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

const openConversation = async (id: number) => {
  mobilePane.value = 'thread';
  await selectConversation(id);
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
        await openConversation(opened.data.id);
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
