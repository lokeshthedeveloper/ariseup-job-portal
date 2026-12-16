<template>
  <section :class="[sectionSurfaceClass, 'py-12 md:py-16 min-h-[70vh]']">
    <div class="section-width-contained space-y-6">
      <article class="overflow-hidden" :class="shellCardClass">
        <div
          v-if="normalizedSlug === 'creative'"
          class="bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white p-8 md:p-10"
        >
          <p class="text-xs uppercase tracking-widest font-bold text-white/80">
            Data Governance &amp; Privacy Notice
          </p>
          <h1 class="mt-2 text-3xl md:text-4xl font-extrabold text-white">
            Privacy Policy &amp; Resume Data Protection
          </h1>
          <p class="text-xs text-white/80 mt-2">
            Portal: {{ portalName }} &bull; Effective Policy Version {{ policyVersion }}
          </p>
        </div>

        <div
          v-else-if="normalizedSlug === 'bold'"
          class="bg-amber-300 border-b-4 border-slate-950 p-6 md:p-8"
        >
          <p class="text-xs uppercase tracking-widest font-black text-slate-950">
            Data Governance &amp; Privacy Notice
          </p>
          <h1 class="mt-1 text-3xl md:text-5xl font-black uppercase text-slate-950">
            Privacy Policy
          </h1>
          <p class="text-xs font-black uppercase text-slate-800 mt-2">
            {{ portalName }} &bull; Version {{ policyVersion }}
          </p>
        </div>

        <div
          v-else-if="normalizedSlug === 'classic'"
          class="p-8 md:p-10 text-center border-b-2 border-stone-200 bg-stone-50/40"
        >
          <p class="text-xs font-serif italic text-stone-500">
            Official Privacy &amp; Data Protection Charter
          </p>
          <h1 class="mt-1 text-3xl md:text-4xl font-serif font-bold text-stone-900">
            Privacy Policy &amp; Resume Data Protection
          </h1>
          <p class="text-xs font-serif italic text-stone-500 mt-2">
            {{ portalName }} &bull; Effective Policy Version {{ policyVersion }}
          </p>
        </div>

        <div class="p-6 sm:p-8 md:p-10 space-y-8">
          <header
            v-if="!['creative', 'bold', 'classic'].includes(normalizedSlug)"
            class="border-b pb-6 space-y-2"
            :class="profile.dividerClass"
          >
            <p class="text-xs font-bold uppercase tracking-wider text-primary-600">
              Data Governance &amp; Privacy Notice
            </p>
            <h1 class="text-3xl md:text-4xl" :class="profile.headingClass">
              Privacy Policy &amp; Resume Data Protection
            </h1>
            <p class="text-xs" :class="profile.mutedTextClass">
              Active Portal: <strong :class="profile.headingClass">{{ portalName }}</strong> &bull;
              Policy Version {{ policyVersion }}
            </p>
          </header>

          <p class="text-sm md:text-base leading-relaxed" :class="profile.bodyTextClass">
            This Privacy Policy explains how <strong>{{ portalName }}</strong> and the underlying
            multi-tenant recruitment platform collect, isolate, parse, store, and share candidate,
            recruiter, and partner personal information across tenant domains, in accordance with
            explicit user consent and strict company privacy policies.
          </p>

          <div
            class="p-4 sm:p-5 border space-y-2 text-xs sm:text-sm"
            :class="[profile.subPanelClass, profile.dividerClass, profile.bodyTextClass]"
          >
            <p class="font-bold" :class="profile.headingClass">
              Summary of Core Privacy Guarantees
            </p>
            <ul class="list-disc pl-5 space-y-1">
              <li>
                <strong>Private by Default:</strong> Every candidate account is created in
                <strong>Private</strong> mode. Only companies where you apply can view your
                application and resume.
              </li>
              <li>
                <strong>Company Policy Governance:</strong> Each portal company decides whether
                cross-company sharing options are offered at all; by default, portals enforce
                <strong>Private Only</strong>.
              </li>
              <li>
                <strong>Strict Multi-Tenant Isolation:</strong> Applications, recruiter pipelines,
                interview notes, and internal data are isolated per company domain.
              </li>
              <li>
                <strong>No Automatic Unverified Merging:</strong> Existing accounts matched across
                domains require explicit password or OTP ownership verification before linking.
              </li>
              <li>
                <strong>Instant Revocation &amp; View-Only Previews:</strong> Where sharing is
                enabled and approved, permissions are granular, logged, time-bound, and revocable
                immediately.
              </li>
            </ul>
          </div>

          <div
            class="space-y-6 text-sm md:text-base leading-relaxed"
            :class="profile.bodyTextClass"
          >
            <section class="space-y-2">
              <h2 class="text-lg md:text-xl font-bold" :class="profile.headingClass">
                1. Global Candidate Identity &amp; Multi-Company Isolation
              </h2>
              <p>
                Our platform supports one global candidate identity so professionals can sign in
                across participating employer and consultancy portals without duplicating accounts.
                Your original registration company reference is preserved permanently, while each
                company portal you join receives an isolated tenant membership record. Company A
                cannot inspect your applications, recruiter comments, or membership status on
                Company B.
              </p>
              <p>
                We never automatically link or merge accounts solely from matching names or
                unverified email/phone claims. Whenever an email or mobile number already exists,
                you must verify ownership via your existing password or a one-time verification code
                (OTP) sent to your verified email or mobile number before activating access on a new
                tenant portal.
              </p>
            </section>

            <section class="space-y-2">
              <h2 class="text-lg md:text-xl font-bold" :class="profile.headingClass">
                2. Information We Collect
              </h2>
              <ul class="list-disc pl-5 space-y-1.5">
                <li>
                  <strong>Identity &amp; Contact Information:</strong> First name, last name, email
                  address, mobile number, and securely hashed password credentials.
                </li>
                <li>
                  <strong>Professional Profile &amp; Resume Data:</strong> Uploaded resume documents
                  (PDF, DOC, DOCX), work history, projects, skills, education records,
                  expected/current compensation, availability, and location preferences.
                </li>
                <li>
                  <strong>Social Authentication Details:</strong> When using Google or LinkedIn
                  login, we receive your verified OAuth identifier, name, email address, and
                  encrypted access/refresh tokens strictly needed to authenticate your session.
                </li>
                <li>
                  <strong>Consent &amp; Audit Metadata:</strong> Policy version accepted, source
                  tenant portal identifier, timestamp, IP address, and browser user agent recorded
                  for compliance audits.
                </li>
              </ul>
            </section>

            <section class="space-y-2">
              <h2 class="text-lg md:text-xl font-bold" :class="profile.headingClass">
                3. Resume Upload Security, Private Storage &amp; Automated Parsing
              </h2>
              <p>
                Uploaded resumes undergo strict extension, MIME type, size limit (5 MB), and
                file-signature (magic-byte) security checks to block executable or tampered files.
                Accepted resumes are stored inside non-public private storage directories using
                SHA-256 content deduplication so identical files are not redundantly duplicated.
              </p>
              <p>
                To improve profile completion and search relevance, resumes are processed
                asynchronously by our internal parsing pipeline (ResumeReaderMs) to extract skills,
                education, work experience, and searchable raw text, as well as generating
                normalized inline PDF preview copies. Registration remains responsive even if
                background parsing retries later.
              </p>
            </section>

            <section class="space-y-2">
              <h2 class="text-lg md:text-xl font-bold" :class="profile.headingClass">
                4. Resume &amp; Profile Privacy Controls &amp; Company Governance
              </h2>
              <p>
                Privacy settings are managed inside your Candidate Profile (and are always set to
                <strong>Private</strong> during initial registration):
              </p>
              <ul class="list-disc pl-5 space-y-1.5">
                <li>
                  <strong>A. Private (Default):</strong> Only companies where you directly apply can
                  access your relevant application information and resume.
                </li>
                <li>
                  <strong>B. Discoverable With My Permission:</strong> When permitted by company and
                  platform policy, other verified registered companies can search limited anonymized
                  summary attributes (without contact details or unapproved resume access) and send
                  a formal Resume Access Request.
                </li>
                <li>
                  <strong>C. Selected Companies:</strong> When permitted, discovery and access
                  requests are restricted exclusively to the specific verified companies you
                  explicitly approve.
                </li>
              </ul>
              <p>
                <strong>Company Policy Override:</strong> Each company administrator controls
                whether candidates registered under its portal are presented with options B and C or
                kept strictly in <strong>Private Only</strong> mode. Platform Super Administrators
                may also disable cross-tenant discovery globally across all tenants.
              </p>
            </section>

            <section class="space-y-2">
              <h2 class="text-lg md:text-xl font-bold" :class="profile.headingClass">
                5. Granular Access Requests, Resume Preview, Expiry &amp; Instant Revocation
              </h2>
              <p>
                Privacy Policy acceptance and Cross-Company Sharing consent are separate legal
                records. Even when a candidate enables discovery, no external company can view your
                email, mobile number, full profile, or resume file unless you explicitly approve its
                request. When approving a request, you choose exact permissions:
              </p>
              <ul class="list-disc pl-5 space-y-1">
                <li>Full Professional Profile visibility</li>
                <li>Inline Resume Preview (rendered securely without enabling file download)</li>
                <li>Email Address disclosure</li>
                <li>Mobile Number disclosure</li>
                <li>Direct Resume Download permission (disabled unless explicitly granted)</li>
              </ul>
              <p>
                Approved permissions carry an automatic expiration date, trigger access audit
                entries whenever a preview or download occurs, and send notifications to your
                account. You can revoke any company's permission immediately with one click inside
                <NuxtLink to="/employee/resume-sharing" class="underline text-primary-600">
                  Resume Sharing &amp; Access Requests
                </NuxtLink>
                or inside
                <NuxtLink to="/employee/profile?tab=privacy" class="underline text-primary-600">
                  Candidate Profile &gt; Privacy </NuxtLink
                >.
              </p>
            </section>

            <section class="space-y-2">
              <h2 class="text-lg md:text-xl font-bold" :class="profile.headingClass">
                6. Education &amp; Skills Data Normalization
              </h2>
              <p>
                To keep job matching accurate (for example, grouping aliases like
                <em>B.Tech</em> / <em>BTech</em> or <em>ReactJS</em> / <em>React</em>), platform
                administrators may standardize skill and education labels into canonical master
                records. Your originally entered values are preserved safely for auditability and
                reversible normalization history.
              </p>
            </section>

            <section class="space-y-2">
              <h2 class="text-lg md:text-xl font-bold" :class="profile.headingClass">
                7. Google &amp; LinkedIn Social Login
              </h2>
              <p>
                Companies configure which login options (Google, LinkedIn, Email/Password) appear on
                their portal, subject to platform-level governance. Signing in with a social
                provider only links to an existing account after verified email/ownership checks.
                New social sign-ups without an uploaded resume are guided through a one-step resume
                onboarding flow before accessing portal applications.
              </p>
            </section>

            <section class="space-y-2">
              <h2 class="text-lg md:text-xl font-bold" :class="profile.headingClass">
                8. Your Rights, Account Deletion &amp; Contact Information
              </h2>
              <p>
                You may update your profile details, upload a replacement resume, switch back to
                <strong>Private</strong> mode, withdraw sharing consent, revoke active access
                grants, or disable discovery and request account deletion at any time. Submitting an
                account deletion request immediately revokes active sharing permissions and
                invalidates active API session tokens.
              </p>
              <div
                class="p-4 border space-y-1 text-xs sm:text-sm"
                :class="[profile.subPanelClass, profile.dividerClass]"
              >
                <p><strong>Portal Operator:</strong> {{ portalName }}</p>
                <p v-if="company?.company_email">
                  <strong>Privacy Contact Email:</strong> {{ company.company_email }}
                </p>
                <p v-if="company?.website"><strong>Website:</strong> {{ company.website }}</p>
                <p class="pt-1">
                  Need assistance?
                  <NuxtLink to="/contact" class="underline font-semibold text-primary-600">
                    Contact Support
                  </NuxtLink>
                </p>
              </div>
            </section>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

const { company, companyName, themeSlug } = useThemeConfig();

const normalizedSlug = computed(() => normalizeThemeSlug(themeSlug.value));
const profile = computed(() => getThemeProfile(normalizedSlug.value));
const portalName = computed(() => company.value?.name || companyName.value || 'Job Portal');
const policyVersion = '2026.1';

const sectionSurfaceClass = computed(() => {
  if (normalizedSlug.value === 'classic') return 'bg-stone-50 text-stone-900';
  if (normalizedSlug.value === 'light-theme') return 'bg-sky-50/30 text-slate-900';
  return profile.value.pageBgClass;
});

const shellCardClass = computed(() => {
  switch (normalizedSlug.value) {
    case 'bold':
      return 'bg-white border-4 border-slate-950 shadow-[8px_8px_0px_0px_rgba(15,23,42,1)]';
    case 'classic':
      return 'bg-white border border-stone-200 rounded-lg shadow-sm';
    case 'corporate-theme':
      return 'bg-white border border-slate-300 border-t-4 border-t-primary-700 rounded-none';
    case 'creative':
      return 'rounded-[2rem] bg-white border-2 border-primary-100 shadow-sm';
    case 'light-theme':
      return 'rounded-3xl bg-white border border-sky-100 shadow-sm';
    case 'modern':
      return 'rounded-2xl bg-white border border-zinc-200 shadow-xs';
    case 'professional':
      return 'rounded-r-xl bg-white border border-slate-200 border-l-4 border-l-primary-600 shadow-xs';
    default:
      return profile.value.surfaceClass;
  }
});
</script>
