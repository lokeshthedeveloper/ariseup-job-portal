<template>
  <NuxtLayout name="theme">
    <component
      :is="dashboardLayout"
      :company="employee?.company || company"
      :employee="candidateEmployee || employee"
      :show-welcome-card="false"
      kicker="Candidate Identity"
      page-title="Candidate Profile"
      :page-subtitle="`Profile Completeness: ${profile?.profile_completion_score ?? 0}%`"
    >
      <template
        #default="{
          profile: themeProfile,
          cardClass,
          inputClass,
          selectClass,
          textareaClass,
          primaryBtnClass,
          outlineBtnClass,
          subPanelClass,
        }"
      >
        <div class="space-y-6">
          <ThemeAlertBanner variant="success" :message="statusMsg" />
          <ThemeAlertBanner variant="error" :message="errorMsg" />

          <!-- Multi-Profile Switcher (Only when enabled for company) -->
          <div
            v-if="allowMultipleProfiles"
            class="p-5 flex flex-wrap items-center justify-between gap-4"
            :class="cardClass"
          >
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-xs font-bold uppercase" :class="themeProfile.mutedTextClass">
                Active Profile:
              </span>
              <button
                v-for="ap in availableProfiles"
                :key="ap.employee_profile_id"
                type="button"
                class="px-3 py-1.5 text-xs border cursor-pointer"
                :class="
                  ap.employee_profile_id === profile?.id
                    ? themeProfile.tabActiveClass
                    : themeProfile.tabInactiveClass
                "
                @click="handleSwitchProfile(ap.employee_profile_id)"
              >
                {{ ap.headline }} ({{ ap.employee_code }})
              </button>
            </div>
            <form class="flex gap-2" @submit.prevent="createSecondary">
              <input
                v-model="newProfileHeadline"
                type="text"
                required
                placeholder="New profile headline..."
                class="px-3 py-1.5 text-xs"
                :class="inputClass"
              />
              <button type="submit" class="px-3 py-1.5 text-xs" :class="primaryBtnClass">
                + Add Profile
              </button>
            </form>
          </div>

          <!-- Top Candidate Hero (Adapts architecture per theme: Classic Masthead, Corporate HRIS Bar, Bold Poster, Dark HUD, or Circular Ring) -->
          <CandidateProfileHeroCard
            :theme-slug="uiProfile.slug"
            :employee="candidateEmployee || employee"
            :profile="profile"
            :company-name="(employee?.company || company)?.name || ''"
            :latest-organization="latestEmploymentOrg"
            @edit-basic="jumpToSection('basic')"
          />

          <!-- =================================================================
               CONCEPT A: DEFAULT THEME — Guided 5-Step Wizard + Sticky Readiness Assistant
               ================================================================= -->
          <template v-if="uiProfile.slug === 'default-theme'">
            <CandidateQuickLinksRail
              :theme-slug="uiProfile.slug"
              :items="stepperItems"
              :active-id="activeStep"
              variant="stepper"
              @select="selectWizardStep"
            />

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
              <div class="lg:col-span-8 space-y-6">
                <template v-if="activeStep === 'step-docs'">
                  <ProfileResumeSection
                    :profile="profile"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :primary-btn-class="primaryBtnClass"
                    :uploading="uploadingResume"
                    eyebrow="Step 1 of 5 • Resume & Auto-Parse"
                    @upload="handleResumeFile"
                    @apply-parsed="applyParsed"
                  />
                  <ProfileHeadlineSection
                    :basic-form="basicForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :input-class="inputClass"
                    :textarea-class="textareaClass"
                    :primary-btn-class="primaryBtnClass"
                    :outline-btn-class="outlineBtnClass"
                    :saving="saving"
                    eyebrow="Step 1 of 5 • Professional Pitch"
                    @save="saveBasicProfile"
                  />
                </template>

                <template v-else-if="activeStep === 'step-career'">
                  <ProfileCareerSections
                    section="skills"
                    :items="sections.skills"
                    :form-state="skillForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :primary-btn-class="primaryBtnClass"
                    eyebrow="Step 2 of 5 • Core Stack"
                    @add-skill="addSkill"
                    @delete-item="deleteSection"
                  />
                  <ProfileCareerSections
                    section="employments"
                    :items="sections.employments"
                    :form-state="empForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :primary-btn-class="primaryBtnClass"
                    eyebrow="Step 2 of 5 • Work History"
                    @add-employment="addEmployment"
                    @delete-item="deleteSection"
                  />
                </template>

                <template v-else-if="activeStep === 'step-academic'">
                  <ProfileCareerSections
                    section="educations"
                    :items="sections.educations"
                    :form-state="eduForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :primary-btn-class="primaryBtnClass"
                    eyebrow="Step 3 of 5 • Education"
                    @add-education="addEducation"
                    @delete-item="deleteSection"
                  />
                  <ProfileCareerSections
                    section="projects"
                    :items="sections.projects"
                    :form-state="projForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :primary-btn-class="primaryBtnClass"
                    eyebrow="Step 3 of 5 • Portfolio Works"
                    @add-project="addProject"
                    @delete-item="deleteSection"
                  />
                  <ProfileAccomplishmentsSection
                    :online-profiles="sections.online_profiles"
                    :languages="sections.languages"
                    :location-preferences="sections.location_preferences"
                    :link-form="linkForm"
                    :lang-form="langForm"
                    :loc-pref-form="locPrefForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :select-class="selectClass"
                    :primary-btn-class="primaryBtnClass"
                    eyebrow="Step 3 of 5 • Links & Preferences"
                    @add-link="addOnlineLink"
                    @add-language="addLanguage"
                    @add-location="addLocationPref"
                    @delete-item="deleteSection"
                  />
                </template>

                <template v-else-if="activeStep === 'step-basic'">
                  <ProfileBasicFormSection
                    :basic-form="basicForm"
                    :meta="meta"
                    :states="states"
                    :cities="cities"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :input-class="inputClass"
                    :select-class="selectClass"
                    :textarea-class="textareaClass"
                    :primary-btn-class="primaryBtnClass"
                    :saving="saving"
                    eyebrow="Step 4 of 5 • Identity & CTC"
                    @save="saveBasicProfile"
                    @country-change="onCountryChange"
                    @state-change="onStateChange"
                  />
                </template>

                <template v-else>
                  <ProfilePrivacyPublicSections
                    section="privacy"
                    :privacy-form="privacyForm"
                    :public-form="publicForm"
                    :company-allows-sharing-options="companyAllowsSharingOptions"
                    :discoverable-companies="discoverableCompanies"
                    :shared-requests="sharedRequests"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :select-class="selectClass"
                    :primary-btn-class="primaryBtnClass"
                    :outline-btn-class="outlineBtnClass"
                    :saving="saving"
                    eyebrow="Step 5 of 5 • Privacy Governance"
                    @save-privacy="savePrivacySettings"
                  />
                  <ProfilePrivacyPublicSections
                    section="public"
                    :privacy-form="privacyForm"
                    :public-form="publicForm"
                    :company-allows-sharing-options="companyAllowsSharingOptions"
                    :discoverable-companies="discoverableCompanies"
                    :shared-requests="sharedRequests"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :select-class="selectClass"
                    :primary-btn-class="primaryBtnClass"
                    :outline-btn-class="outlineBtnClass"
                    :saving="saving"
                    eyebrow="Step 5 of 5 • Portfolio Handle"
                    @save-public="savePublicSettings"
                    @respond-shared="respondShared"
                  />
                </template>

                <!-- Wizard Pagination Footer -->
                <div class="p-4 flex items-center justify-between" :class="cardClass">
                  <button
                    type="button"
                    :disabled="currentStepIndex === 0"
                    class="px-4 py-2 text-xs font-semibold disabled:opacity-40 cursor-pointer"
                    :class="outlineBtnClass"
                    @click="stepBy(-1)"
                  >
                    &larr; Previous Step
                  </button>
                  <span class="text-xs font-medium" :class="themeProfile.mutedTextClass">
                    Stage {{ currentStepIndex + 1 }} of {{ stepperItems.length }}
                  </span>
                  <button
                    type="button"
                    :disabled="currentStepIndex === stepperItems.length - 1"
                    class="px-4 py-2 text-xs font-semibold disabled:opacity-40 cursor-pointer"
                    :class="primaryBtnClass"
                    @click="stepBy(1)"
                  >
                    Next Step &rarr;
                  </button>
                </div>
              </div>

              <!-- Sticky Profile Readiness Checklist Assistant -->
              <aside
                class="lg:col-span-4 lg:sticky lg:top-[calc(var(--portal-hero-header-h,120px)+1rem)] space-y-4"
              >
                <div class="p-5 space-y-4" :class="cardClass">
                  <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold" :class="themeProfile.headingClass">
                      Readiness Checklist
                    </h3>
                    <span class="text-sm font-extrabold text-primary-600">
                      {{ profile?.profile_completion_score ?? 0 }}%
                    </span>
                  </div>
                  <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div
                      class="h-full rounded-full bg-primary-600 transition-all duration-500"
                      :style="{
                        width: `${Math.min(100, Number(profile?.profile_completion_score || 0))}%`,
                      }"
                    />
                  </div>
                  <div class="space-y-2 pt-2">
                    <button
                      v-for="chk in checklistItems"
                      :key="chk.id"
                      type="button"
                      class="w-full flex items-center justify-between p-2.5 text-xs border rounded-xl hover:bg-slate-50 cursor-pointer text-left"
                      :class="themeProfile.dividerClass"
                      @click="jumpToSection(chk.sectionId)"
                    >
                      <span class="font-medium" :class="themeProfile.bodyTextClass">{{
                        chk.label
                      }}</span>
                      <span
                        class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                        :class="
                          chk.done ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'
                        "
                      >
                        {{ chk.done ? 'Ready' : 'Add' }}
                      </span>
                    </button>
                  </div>
                </div>
              </aside>
            </div>
          </template>

          <!-- =================================================================
               CONCEPT B: DARK THEME — Obsidian Cockpit + Career Timeline + Right Security/Resume Vault
               ================================================================= -->
          <template v-else-if="uiProfile.slug === 'dark-theme'">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
              <!-- Left Main Stack (Career Timeline & Credentials) -->
              <div class="lg:col-span-8 space-y-6 min-w-0">
                <ProfileHeadlineSection
                  :basic-form="basicForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :input-class="inputClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="01 // SUMMARY & PITCH"
                  @save="saveBasicProfile"
                />
                <ProfileCareerSections
                  section="skills"
                  visual-variant="bars"
                  :items="sections.skills"
                  :form-state="skillForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="02 // SKILL MATRIX"
                  @add-skill="addSkill"
                  @delete-item="deleteSection"
                />
                <ProfileCareerSections
                  section="employments"
                  visual-variant="timeline"
                  :items="sections.employments"
                  :form-state="empForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="03 // CAREER TIMELINE"
                  @add-employment="addEmployment"
                  @delete-item="deleteSection"
                />
                <ProfileCareerSections
                  section="educations"
                  visual-variant="timeline"
                  :items="sections.educations"
                  :form-state="eduForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="04 // ACADEMIC LOG"
                  @add-education="addEducation"
                  @delete-item="deleteSection"
                />
                <ProfileCareerSections
                  section="projects"
                  :items="sections.projects"
                  :form-state="projForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="05 // SHIPPED PROJECTS"
                  @add-project="addProject"
                  @delete-item="deleteSection"
                />
                <ProfileAccomplishmentsSection
                  :online-profiles="sections.online_profiles"
                  :languages="sections.languages"
                  :location-preferences="sections.location_preferences"
                  :link-form="linkForm"
                  :lang-form="langForm"
                  :loc-pref-form="locPrefForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="06 // LINKS & PREFERENCES"
                  @add-link="addOnlineLink"
                  @add-language="addLanguage"
                  @add-location="addLocationPref"
                  @delete-item="deleteSection"
                />
                <ProfileBasicFormSection
                  :basic-form="basicForm"
                  :meta="meta"
                  :states="states"
                  :cities="cities"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :saving="saving"
                  eyebrow="07 // IDENTITY & COMPENSATION"
                  @save="saveBasicProfile"
                  @country-change="onCountryChange"
                  @state-change="onStateChange"
                />
              </div>

              <!-- Right Sticky Dark Vault Dock (Resume Scanner + Privacy + @URL) -->
              <aside
                class="lg:col-span-4 space-y-6 lg:sticky lg:top-[calc(var(--portal-hero-header-h,120px)+1rem)] min-w-0"
              >
                <ProfileResumeSection
                  :profile="profile"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :primary-btn-class="primaryBtnClass"
                  :uploading="uploadingResume"
                  eyebrow="VAULT // RESUME FILE"
                  @upload="handleResumeFile"
                  @apply-parsed="applyParsed"
                />
                <ProfilePrivacyPublicSections
                  section="privacy"
                  :privacy-form="privacyForm"
                  :public-form="publicForm"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :discoverable-companies="discoverableCompanies"
                  :shared-requests="sharedRequests"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="SHIELD // VISIBILITY"
                  @save-privacy="savePrivacySettings"
                />
                <ProfilePrivacyPublicSections
                  section="public"
                  :privacy-form="privacyForm"
                  :public-form="publicForm"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :discoverable-companies="discoverableCompanies"
                  :shared-requests="sharedRequests"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="PUBLIC // PORTFOLIO"
                  @save-public="savePublicSettings"
                  @respond-shared="respondShared"
                />
              </aside>
            </div>
          </template>

          <!-- =================================================================
               CONCEPT C: CORPORATE THEME — Enterprise HRIS Tabs + Structured Tabular Views
               ================================================================= -->
          <template v-else-if="uiProfile.slug === 'corporate-theme'">
            <CandidateQuickLinksRail
              :theme-slug="uiProfile.slug"
              :items="corporateTabs"
              :active-id="activeCorpTab"
              variant="tabs"
              @select="selectCorporateTab"
            />

            <div v-if="activeCorpTab === 'docs'" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
              <div class="xl:col-span-7">
                <ProfileResumeSection
                  :profile="profile"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :primary-btn-class="primaryBtnClass"
                  :uploading="uploadingResume"
                  eyebrow="HRIS MODULE • DOCUMENT ARCHIVE"
                  @upload="handleResumeFile"
                  @apply-parsed="applyParsed"
                />
              </div>
              <div class="xl:col-span-5">
                <ProfileHeadlineSection
                  :basic-form="basicForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :input-class="inputClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="EXECUTIVE SUMMARY"
                  @save="saveBasicProfile"
                />
              </div>
            </div>

            <div v-else-if="activeCorpTab === 'career'" class="space-y-6">
              <ProfileCareerSections
                section="skills"
                visual-variant="bars"
                :items="sections.skills"
                :form-state="skillForm"
                :theme-profile="themeProfile"
                :card-class="cardClass"
                :sub-panel-class="subPanelClass"
                :input-class="inputClass"
                :primary-btn-class="primaryBtnClass"
                eyebrow="COMPETENCY REGISTRY"
                @add-skill="addSkill"
                @delete-item="deleteSection"
              />
              <ProfileCareerSections
                section="employments"
                visual-variant="tabular"
                :items="sections.employments"
                :form-state="empForm"
                :theme-profile="themeProfile"
                :card-class="cardClass"
                :sub-panel-class="subPanelClass"
                :input-class="inputClass"
                :primary-btn-class="primaryBtnClass"
                eyebrow="EMPLOYMENT LEDGER"
                @add-employment="addEmployment"
                @delete-item="deleteSection"
              />
              <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <ProfileCareerSections
                  section="educations"
                  :items="sections.educations"
                  :form-state="eduForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="ACADEMIC VERIFICATION"
                  @add-education="addEducation"
                  @delete-item="deleteSection"
                />
                <ProfileCareerSections
                  section="projects"
                  :items="sections.projects"
                  :form-state="projForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="DELIVERABLES"
                  @add-project="addProject"
                  @delete-item="deleteSection"
                />
              </div>
            </div>

            <div v-else-if="activeCorpTab === 'identity'" class="space-y-6">
              <ProfileBasicFormSection
                :basic-form="basicForm"
                :meta="meta"
                :states="states"
                :cities="cities"
                :theme-profile="themeProfile"
                :card-class="cardClass"
                :input-class="inputClass"
                :select-class="selectClass"
                :textarea-class="textareaClass"
                :primary-btn-class="primaryBtnClass"
                :saving="saving"
                eyebrow="MASTER EMPLOYEE RECORD"
                @save="saveBasicProfile"
                @country-change="onCountryChange"
                @state-change="onStateChange"
              />
              <ProfileAccomplishmentsSection
                :online-profiles="sections.online_profiles"
                :languages="sections.languages"
                :location-preferences="sections.location_preferences"
                :link-form="linkForm"
                :lang-form="langForm"
                :loc-pref-form="locPrefForm"
                :theme-profile="themeProfile"
                :card-class="cardClass"
                :sub-panel-class="subPanelClass"
                :input-class="inputClass"
                :select-class="selectClass"
                :primary-btn-class="primaryBtnClass"
                eyebrow="ADDITIONAL RECORDS"
                @add-link="addOnlineLink"
                @add-language="addLanguage"
                @add-location="addLocationPref"
                @delete-item="deleteSection"
              />
            </div>

            <div v-else class="grid grid-cols-1 xl:grid-cols-2 gap-6">
              <ProfilePrivacyPublicSections
                section="privacy"
                :privacy-form="privacyForm"
                :public-form="publicForm"
                :company-allows-sharing-options="companyAllowsSharingOptions"
                :discoverable-companies="discoverableCompanies"
                :shared-requests="sharedRequests"
                :theme-profile="themeProfile"
                :card-class="cardClass"
                :sub-panel-class="subPanelClass"
                :input-class="inputClass"
                :select-class="selectClass"
                :primary-btn-class="primaryBtnClass"
                :outline-btn-class="outlineBtnClass"
                :saving="saving"
                eyebrow="COMPLIANCE GOVERNANCE"
                @save-privacy="savePrivacySettings"
              />
              <ProfilePrivacyPublicSections
                section="public"
                :privacy-form="privacyForm"
                :public-form="publicForm"
                :company-allows-sharing-options="companyAllowsSharingOptions"
                :discoverable-companies="discoverableCompanies"
                :shared-requests="sharedRequests"
                :theme-profile="themeProfile"
                :card-class="cardClass"
                :sub-panel-class="subPanelClass"
                :input-class="inputClass"
                :select-class="selectClass"
                :primary-btn-class="primaryBtnClass"
                :outline-btn-class="outlineBtnClass"
                :saving="saving"
                eyebrow="PUBLIC PORTFOLIO SLUG"
                @save-public="savePublicSettings"
                @respond-shared="respondShared"
              />
            </div>
          </template>

          <!-- =================================================================
               CONCEPT D: BOLD THEME — Brutalist Numbered Strip + Asymmetric Poster Grid
               ================================================================= -->
          <template v-else-if="uiProfile.slug === 'bold'">
            <CandidateQuickLinksRail
              :theme-slug="uiProfile.slug"
              :items="quickLinkItems"
              :active-id="activeSection"
              variant="blocks"
              @select="jumpToSection"
            />

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
              <div class="lg:col-span-7">
                <ProfileResumeSection
                  :profile="profile"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :primary-btn-class="primaryBtnClass"
                  :uploading="uploadingResume"
                  eyebrow="BLOCK // 01 DOCUMENT"
                  @upload="handleResumeFile"
                  @apply-parsed="applyParsed"
                />
              </div>
              <div class="lg:col-span-5">
                <ProfileHeadlineSection
                  :basic-form="basicForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :input-class="inputClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="BLOCK // 02 PITCH"
                  @save="saveBasicProfile"
                />
              </div>
              <div class="lg:col-span-5">
                <ProfileCareerSections
                  section="skills"
                  :items="sections.skills"
                  :form-state="skillForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="BLOCK // 03 SKILLS"
                  @add-skill="addSkill"
                  @delete-item="deleteSection"
                />
              </div>
              <div class="lg:col-span-7">
                <ProfileCareerSections
                  section="employments"
                  :items="sections.employments"
                  :form-state="empForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="BLOCK // 04 EXPERIENCE"
                  @add-employment="addEmployment"
                  @delete-item="deleteSection"
                />
              </div>
              <div class="lg:col-span-6">
                <ProfileCareerSections
                  section="educations"
                  :items="sections.educations"
                  :form-state="eduForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="BLOCK // 05 EDUCATION"
                  @add-education="addEducation"
                  @delete-item="deleteSection"
                />
              </div>
              <div class="lg:col-span-6">
                <ProfileCareerSections
                  section="projects"
                  :items="sections.projects"
                  :form-state="projForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="BLOCK // 06 PROJECTS"
                  @add-project="addProject"
                  @delete-item="deleteSection"
                />
              </div>
              <div class="lg:col-span-12">
                <ProfileAccomplishmentsSection
                  :online-profiles="sections.online_profiles"
                  :languages="sections.languages"
                  :location-preferences="sections.location_preferences"
                  :link-form="linkForm"
                  :lang-form="langForm"
                  :loc-pref-form="locPrefForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="BLOCK // 07 ACCOMPLISHMENTS"
                  @add-link="addOnlineLink"
                  @add-language="addLanguage"
                  @add-location="addLocationPref"
                  @delete-item="deleteSection"
                />
              </div>
              <div class="lg:col-span-12">
                <ProfileBasicFormSection
                  :basic-form="basicForm"
                  :meta="meta"
                  :states="states"
                  :cities="cities"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :saving="saving"
                  eyebrow="BLOCK // 08 CORE RECORD"
                  @save="saveBasicProfile"
                  @country-change="onCountryChange"
                  @state-change="onStateChange"
                />
              </div>
              <div class="lg:col-span-7">
                <ProfilePrivacyPublicSections
                  section="privacy"
                  :privacy-form="privacyForm"
                  :public-form="publicForm"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :discoverable-companies="discoverableCompanies"
                  :shared-requests="sharedRequests"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="BLOCK // 09 PRIVACY"
                  @save-privacy="savePrivacySettings"
                />
              </div>
              <div class="lg:col-span-5">
                <ProfilePrivacyPublicSections
                  section="public"
                  :privacy-form="privacyForm"
                  :public-form="publicForm"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :discoverable-companies="discoverableCompanies"
                  :shared-requests="sharedRequests"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="BLOCK // 10 PUBLIC LINK"
                  @save-public="savePublicSettings"
                  @respond-shared="respondShared"
                />
              </div>
            </div>
          </template>

          <!-- =================================================================
               CONCEPT E: CLASSIC THEME — Roman Folio Index + Timeline Editorial Ledger
               ================================================================= -->
          <template v-else-if="uiProfile.slug === 'classic'">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
              <div
                class="lg:col-span-4 space-y-5 lg:sticky lg:top-[calc(var(--portal-hero-header-h,120px)+1rem)]"
              >
                <CandidateQuickLinksRail
                  :theme-slug="uiProfile.slug"
                  :items="quickLinkItems"
                  :active-id="activeSection"
                  variant="roman"
                  @select="jumpToSection"
                />
                <div
                  class="p-5 bg-stone-50 border-2 border-stone-300 rounded-md font-serif space-y-2 text-xs"
                >
                  <p class="uppercase tracking-widest text-[10px] font-bold text-stone-500">
                    Folio Summary
                  </p>
                  <p class="text-stone-800">
                    <strong>Roles Logged:</strong> {{ sections.employments.length }}
                  </p>
                  <p class="text-stone-800">
                    <strong>Qualifications:</strong> {{ sections.educations.length }}
                  </p>
                  <p class="text-stone-800">
                    <strong>Skills Catalogued:</strong> {{ sections.skills.length }}
                  </p>
                  <p class="text-stone-800">
                    <strong>Privacy Standing:</strong> {{ privacyModeBadge }}
                  </p>
                </div>
              </div>

              <div class="lg:col-span-8 space-y-6 min-w-0">
                <ProfileResumeSection
                  :profile="profile"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :primary-btn-class="primaryBtnClass"
                  :uploading="uploadingResume"
                  eyebrow="Chapter I"
                  @upload="handleResumeFile"
                  @apply-parsed="applyParsed"
                />
                <ProfileHeadlineSection
                  :basic-form="basicForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :input-class="inputClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="Chapter II"
                  @save="saveBasicProfile"
                />
                <ProfileCareerSections
                  section="skills"
                  :items="sections.skills"
                  :form-state="skillForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="Chapter III"
                  @add-skill="addSkill"
                  @delete-item="deleteSection"
                />
                <ProfileCareerSections
                  section="employments"
                  visual-variant="timeline"
                  :items="sections.employments"
                  :form-state="empForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="Chapter IV • Chronicle"
                  @add-employment="addEmployment"
                  @delete-item="deleteSection"
                />
                <ProfileCareerSections
                  section="educations"
                  visual-variant="timeline"
                  :items="sections.educations"
                  :form-state="eduForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="Chapter V"
                  @add-education="addEducation"
                  @delete-item="deleteSection"
                />
                <ProfileCareerSections
                  section="projects"
                  :items="sections.projects"
                  :form-state="projForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="Chapter VI"
                  @add-project="addProject"
                  @delete-item="deleteSection"
                />
                <ProfileAccomplishmentsSection
                  :online-profiles="sections.online_profiles"
                  :languages="sections.languages"
                  :location-preferences="sections.location_preferences"
                  :link-form="linkForm"
                  :lang-form="langForm"
                  :loc-pref-form="locPrefForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  eyebrow="Chapter VII"
                  @add-link="addOnlineLink"
                  @add-language="addLanguage"
                  @add-location="addLocationPref"
                  @delete-item="deleteSection"
                />
                <ProfileBasicFormSection
                  :basic-form="basicForm"
                  :meta="meta"
                  :states="states"
                  :cities="cities"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :saving="saving"
                  eyebrow="Chapter VIII"
                  @save="saveBasicProfile"
                  @country-change="onCountryChange"
                  @state-change="onStateChange"
                />
                <ProfilePrivacyPublicSections
                  section="privacy"
                  :privacy-form="privacyForm"
                  :public-form="publicForm"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :discoverable-companies="discoverableCompanies"
                  :shared-requests="sharedRequests"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="Chapter IX"
                  @save-privacy="savePrivacySettings"
                />
                <ProfilePrivacyPublicSections
                  section="public"
                  :privacy-form="privacyForm"
                  :public-form="publicForm"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :discoverable-companies="discoverableCompanies"
                  :shared-requests="sharedRequests"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  eyebrow="Chapter X"
                  @save-public="savePublicSettings"
                  @respond-shared="respondShared"
                />
              </div>
            </div>
          </template>

          <!-- =================================================================
               CONCEPT F: LIGHT, PROFESSIONAL, MODERN, CREATIVE
               - light-theme: Naukri Left Rail + Stacked Cards
               - professional: Right Rail + Paired Executive Career Grid
               - modern: Top Pills + 2-Col Bento Grid
               - creative: Top Pills + Studio Spotlight
               ================================================================= -->
          <template v-else>
            <CandidateQuickLinksRail
              v-if="railVariant === 'pills'"
              :theme-slug="uiProfile.slug"
              :items="quickLinkItems"
              :active-id="activeSection"
              variant="pills"
              @select="jumpToSection"
            />

            <div :class="workspaceGridClass">
              <CandidateQuickLinksRail
                v-if="railVariant !== 'pills'"
                :theme-slug="uiProfile.slug"
                :items="quickLinkItems"
                :active-id="activeSection"
                :variant="railVariant"
                :class="railVariant === 'right' ? 'lg:order-2' : 'lg:order-1'"
                @select="jumpToSection"
              />

              <div
                id="profile-sections-start"
                :class="[
                  railVariant === 'right'
                    ? 'lg:order-1'
                    : railVariant === 'left'
                      ? 'lg:order-2'
                      : '',
                  sectionsContainerClass,
                ]"
              >
                <!-- Privacy & Resume Readiness Strip -->
                <div
                  v-if="railVariant !== 'pills' || activeSection === 'all'"
                  class="p-4 sm:px-6 flex flex-wrap items-center justify-between gap-4"
                  :class="[statusStripClass, isModernBentoAll ? 'xl:col-span-2' : '']"
                >
                  <div class="flex items-center gap-3 min-w-0 flex-1">
                    <span
                      class="px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider shrink-0"
                      :class="statusBadgeClass"
                    >
                      {{ privacyModeBadge }}
                    </span>
                    <p
                      class="text-xs sm:text-sm min-w-0 truncate"
                      :class="themeProfile.bodyTextClass"
                    >
                      {{
                        profile?.resume_file_name
                          ? `Resume ready (${profile?.resume_strength_score || 0}/100 strength) — Keep your headline & skills updated.`
                          : 'Upload your resume to auto-fill skills, headline, and experience in one click.'
                      }}
                    </p>
                  </div>
                  <div class="flex flex-wrap items-center gap-2 max-w-full">
                    <button
                      type="button"
                      class="px-3.5 py-1.5 text-xs font-semibold cursor-pointer"
                      :class="outlineBtnClass"
                      @click="jumpToSection('privacy')"
                    >
                      Privacy Controls
                    </button>
                    <NuxtLink
                      to="/employee/resume-builder"
                      class="px-4 py-1.5 text-xs font-semibold"
                      :class="primaryBtnClass"
                    >
                      Open Resume Builder
                    </NuxtLink>
                  </div>
                </div>

                <ProfileResumeSection
                  v-show="isSectionVisible('resume')"
                  :profile="profile"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :primary-btn-class="primaryBtnClass"
                  :uploading="uploadingResume"
                  @upload="handleResumeFile"
                  @apply-parsed="applyParsed"
                />

                <ProfileHeadlineSection
                  v-show="isSectionVisible('headline')"
                  :basic-form="basicForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :input-class="inputClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  @save="saveBasicProfile"
                />

                <ProfileCareerSections
                  v-show="isSectionVisible('skills')"
                  section="skills"
                  :items="sections.skills"
                  :form-state="skillForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  @add-skill="addSkill"
                  @delete-item="deleteSection"
                />

                <!-- Professional pairs Employment + Education side-by-side cleanly -->
                <div
                  v-if="uiProfile.slug === 'professional'"
                  class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start"
                >
                  <ProfileCareerSections
                    section="employments"
                    :items="sections.employments"
                    :form-state="empForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :primary-btn-class="primaryBtnClass"
                    @add-employment="addEmployment"
                    @delete-item="deleteSection"
                  />
                  <ProfileCareerSections
                    section="educations"
                    :items="sections.educations"
                    :form-state="eduForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :primary-btn-class="primaryBtnClass"
                    @add-education="addEducation"
                    @delete-item="deleteSection"
                  />
                </div>

                <template v-else>
                  <ProfileCareerSections
                    v-show="isSectionVisible('employments')"
                    section="employments"
                    :items="sections.employments"
                    :form-state="empForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :primary-btn-class="primaryBtnClass"
                    @add-employment="addEmployment"
                    @delete-item="deleteSection"
                  />
                  <ProfileCareerSections
                    v-show="isSectionVisible('educations')"
                    section="educations"
                    :items="sections.educations"
                    :form-state="eduForm"
                    :theme-profile="themeProfile"
                    :card-class="cardClass"
                    :sub-panel-class="subPanelClass"
                    :input-class="inputClass"
                    :primary-btn-class="primaryBtnClass"
                    @add-education="addEducation"
                    @delete-item="deleteSection"
                  />
                </template>

                <ProfileCareerSections
                  v-show="isSectionVisible('projects')"
                  section="projects"
                  :items="sections.projects"
                  :form-state="projForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :primary-btn-class="primaryBtnClass"
                  @add-project="addProject"
                  @delete-item="deleteSection"
                />

                <ProfileAccomplishmentsSection
                  v-show="isSectionVisible('accomplishments')"
                  :online-profiles="sections.online_profiles"
                  :languages="sections.languages"
                  :location-preferences="sections.location_preferences"
                  :link-form="linkForm"
                  :lang-form="langForm"
                  :loc-pref-form="locPrefForm"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  :class="isModernBentoAll ? 'xl:col-span-2' : ''"
                  @add-link="addOnlineLink"
                  @add-language="addLanguage"
                  @add-location="addLocationPref"
                  @delete-item="deleteSection"
                />

                <ProfileBasicFormSection
                  v-show="isSectionVisible('basic')"
                  :basic-form="basicForm"
                  :meta="meta"
                  :states="states"
                  :cities="cities"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :saving="saving"
                  :class="isModernBentoAll ? 'xl:col-span-2' : ''"
                  @save="saveBasicProfile"
                  @country-change="onCountryChange"
                  @state-change="onStateChange"
                />

                <ProfilePrivacyPublicSections
                  v-show="isSectionVisible('privacy')"
                  section="privacy"
                  :privacy-form="privacyForm"
                  :public-form="publicForm"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :discoverable-companies="discoverableCompanies"
                  :shared-requests="sharedRequests"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  @save-privacy="savePrivacySettings"
                />

                <ProfilePrivacyPublicSections
                  v-show="isSectionVisible('public')"
                  section="public"
                  :privacy-form="privacyForm"
                  :public-form="publicForm"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :discoverable-companies="discoverableCompanies"
                  :shared-requests="sharedRequests"
                  :theme-profile="themeProfile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :saving="saving"
                  @save-public="savePublicSettings"
                  @respond-shared="respondShared"
                />
              </div>
            </div>
          </template>
        </div>
      </template>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import CandidateProfileHeroCard from '~/components/portal/CandidateProfileHeroCard.vue';
import CandidateQuickLinksRail, {
  type QuickLinkSectionItem,
} from '~/components/portal/CandidateQuickLinksRail.vue';
import ProfileAccomplishmentsSection from '~/components/portal/profile/ProfileAccomplishmentsSection.vue';
import ProfileBasicFormSection from '~/components/portal/profile/ProfileBasicFormSection.vue';
import ProfileCareerSections from '~/components/portal/profile/ProfileCareerSections.vue';
import ProfileHeadlineSection from '~/components/portal/profile/ProfileHeadlineSection.vue';
import ProfilePrivacyPublicSections from '~/components/portal/profile/ProfilePrivacyPublicSections.vue';
import ProfileResumeSection from '~/components/portal/profile/ProfileResumeSection.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import { portalFetch } from '~/utils/api';

const { company, authSettings, resolveThemeComponent } = useThemeConfig();
const { token, employee, fetchEmployee, switchProfile } = useEmployeeAuth();
const { profile: uiProfile } = useResolvedSectionTheme('employee-dashboard');
const dashboardLayout = computed(() => resolveThemeComponent('employee-dashboard'));

definePageMeta({
  layout: false,
  middleware: ['employee-auth'],
});

const route = useRoute();

const railVariant = computed<'left' | 'right' | 'pills'>(() => {
  const slug = uiProfile.value.slug;
  if (slug === 'professional') return 'right';
  if (slug === 'creative' || slug === 'modern') return 'pills';
  return 'left';
});

const initialSection = computed(() => {
  const queryTab = String(route.query.tab || route.query.section || '');
  if (['privacy', 'public', 'resume', 'skills', 'basic'].includes(queryTab)) return queryTab;
  return railVariant.value === 'pills' ? 'all' : 'resume';
});

const activeSection = ref<string>(initialSection.value);
const activeStep = ref<string>('step-docs');
const activeCorpTab = ref<string>('docs');

const profile = ref<Record<string, any> | null>(null);
const candidateEmployee = ref<Record<string, any> | null>(null);
const meta = ref<Record<string, any>>({});
const sections = reactive<Record<string, Array<Record<string, any>>>>({
  skills: [],
  educations: [],
  employments: [],
  projects: [],
  languages: [],
  online_profiles: [],
  location_preferences: [],
});

const latestEmploymentOrg = computed(() => sections.employments?.[0]?.organization_name || null);

const stepperItems: QuickLinkSectionItem[] = [
  { id: 'step-docs', label: 'Resume & Pitch' },
  { id: 'step-career', label: 'Skills & Work' },
  { id: 'step-academic', label: 'Edu & Projects' },
  { id: 'step-basic', label: 'Career Details' },
  { id: 'step-privacy', label: 'Privacy & @URL' },
];

const corporateTabs: QuickLinkSectionItem[] = [
  { id: 'docs', label: 'Documents & Pitch' },
  { id: 'career', label: 'Skills & Experience' },
  { id: 'identity', label: 'Basic & Preferences' },
  { id: 'governance', label: 'Privacy & Portfolio' },
];

const currentStepIndex = computed(() =>
  Math.max(
    0,
    stepperItems.findIndex((s) => s.id === activeStep.value),
  ),
);

const selectWizardStep = (stepId: string) => {
  activeStep.value = stepId;
};

const stepBy = (delta: number) => {
  const nextIdx = currentStepIndex.value + delta;
  if (nextIdx >= 0 && nextIdx < stepperItems.length) {
    activeStep.value = stepperItems[nextIdx].id;
  }
};

const selectCorporateTab = (tabId: string) => {
  activeCorpTab.value = tabId;
};

const quickLinkItems = computed<QuickLinkSectionItem[]>(() => {
  const base: QuickLinkSectionItem[] = [
    {
      id: 'resume',
      label: 'Resume',
      actionLabel: profile.value?.resume_file_name ? 'Update' : 'Add',
    },
    {
      id: 'headline',
      label: 'Resume headline',
      actionLabel: basicForm.headline ? undefined : 'Add',
    },
    {
      id: 'skills',
      label: 'Key skills',
      actionLabel: sections.skills.length > 0 ? `${sections.skills.length}` : 'Add',
      badge: sections.skills.length > 0 ? `${sections.skills.length}` : undefined,
    },
    {
      id: 'employments',
      label: 'Employment',
      actionLabel: sections.employments.length > 0 ? undefined : 'Add',
    },
    {
      id: 'educations',
      label: 'Education',
      actionLabel: sections.educations.length > 0 ? undefined : 'Add',
    },
    {
      id: 'projects',
      label: 'Projects',
      actionLabel: sections.projects.length > 0 ? undefined : 'Add',
    },
    {
      id: 'accomplishments',
      label: 'Accomplishments',
    },
    {
      id: 'basic',
      label: 'Career profile',
    },
    {
      id: 'privacy',
      label: 'Profile Privacy',
    },
    {
      id: 'public',
      label: 'Public @URL',
    },
  ];

  if (railVariant.value === 'pills') {
    return [{ id: 'all', label: 'All Sections' }, ...base];
  }
  return base;
});

const checklistItems = computed(() => [
  {
    id: 'c1',
    label: 'Resume File Uploaded',
    done: Boolean(profile.value?.resume_file_name),
    sectionId: 'resume',
  },
  { id: 'c2', label: 'Headline & Pitch', done: Boolean(basicForm.headline), sectionId: 'headline' },
  { id: 'c3', label: 'Key Skills Added', done: sections.skills.length > 0, sectionId: 'skills' },
  {
    id: 'c4',
    label: 'Work / Education',
    done: sections.employments.length > 0 || sections.educations.length > 0,
    sectionId: 'employments',
  },
  {
    id: 'c5',
    label: 'Privacy & Portfolio',
    done: Boolean(publicForm.public_slug),
    sectionId: 'privacy',
  },
]);

const isModernBentoAll = computed(
  () => uiProfile.value.slug === 'modern' && activeSection.value === 'all',
);

const workspaceGridClass = computed(() => {
  if (railVariant.value === 'pills') return 'space-y-6';
  if (railVariant.value === 'right') {
    return 'grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_260px] gap-6 items-start';
  }
  return 'grid grid-cols-1 lg:grid-cols-[260px_minmax(0,1fr)] gap-6 items-start';
});

const sectionsContainerClass = computed(() => {
  if (isModernBentoAll.value) {
    return 'grid grid-cols-1 xl:grid-cols-2 gap-6 items-start';
  }
  return 'space-y-6 min-w-0';
});

const isSectionVisible = (sectionId: string) => {
  if (railVariant.value !== 'pills') return true;
  return activeSection.value === 'all' || activeSection.value === sectionId;
};

const getProfileScrollOffset = () => {
  if (typeof window === 'undefined') return 144;
  const headerEl = document.querySelector('header');
  const headerBottom = headerEl ? Math.ceil(headerEl.getBoundingClientRect().bottom) : 120;
  let stickyRailOffset = 0;
  if (railVariant.value === 'pills') {
    const quickLinksBar = document.getElementById('candidate-quick-links-bar');
    if (quickLinksBar) {
      const barStyle = window.getComputedStyle(quickLinksBar);
      if (barStyle.position === 'sticky' || barStyle.position === 'fixed') {
        stickyRailOffset = Math.ceil(quickLinksBar.getBoundingClientRect().height) + 12;
      }
    }
  }
  return Math.max(headerBottom, 0) + stickyRailOffset + 16;
};

const scrollToProfileTarget = (el: HTMLElement | null, keepTopIfVisible = false) => {
  if (!el || typeof window === 'undefined') return;
  const safeTop = getProfileScrollOffset();
  const rect = el.getBoundingClientRect();

  // In single-section filter mode (creative/modern), keep the Hero + sticky Quick Links bar
  // undisturbed when the selected section card is already cleanly visible below them.
  if (keepTopIfVisible && rect.top >= safeTop && rect.top <= window.innerHeight - 120) {
    return;
  }

  if (Math.abs(rect.top - safeTop) <= 8) return;

  const targetY = Math.max(0, window.scrollY + rect.top - safeTop);
  window.scrollTo({ top: targetY, behavior: 'smooth' });
};

const jumpToSection = async (sectionId: string) => {
  activeSection.value = sectionId;
  if (uiProfile.value.slug === 'default-theme') {
    if (['resume', 'headline'].includes(sectionId)) activeStep.value = 'step-docs';
    else if (['skills', 'employments'].includes(sectionId)) activeStep.value = 'step-career';
    else if (['educations', 'projects', 'accomplishments'].includes(sectionId))
      activeStep.value = 'step-academic';
    else if (sectionId === 'basic') activeStep.value = 'step-basic';
    else activeStep.value = 'step-privacy';
  } else if (uiProfile.value.slug === 'corporate-theme') {
    if (['resume', 'headline'].includes(sectionId)) activeCorpTab.value = 'docs';
    else if (['skills', 'employments', 'educations', 'projects'].includes(sectionId))
      activeCorpTab.value = 'career';
    else if (['basic', 'accomplishments'].includes(sectionId)) activeCorpTab.value = 'identity';
    else activeCorpTab.value = 'governance';
  }
  await nextTick();
  if (sectionId === 'all') {
    const startEl = document.getElementById('profile-sections-start');
    scrollToProfileTarget(startEl, true);
    return;
  }
  const el = document.getElementById(`sec-${sectionId}`);
  scrollToProfileTarget(el, railVariant.value === 'pills');
};

const statusStripClass = computed(() => {
  if (uiProfile.value.slug === 'creative') {
    return 'bg-gradient-to-r from-primary-50 via-white to-secondary-50 border-2 border-primary-100 rounded-[2rem]';
  }
  return 'bg-gradient-to-r from-amber-50/90 via-white to-sky-50/70 border border-amber-200/80 rounded-2xl';
});

const statusBadgeClass = computed(() => 'bg-amber-100 text-amber-800 rounded-full');

const privacyModeBadge = computed(() => {
  if (!companyAllowsSharingOptions.value || privacyForm.privacy_mode === 'private') {
    return 'Private Mode';
  }
  if (privacyForm.privacy_mode === 'selected_companies') {
    return 'Selected Companies';
  }
  return 'Discoverable';
});

const availableProfiles = ref<Array<Record<string, any>>>([]);
const allowMultipleProfiles = ref(false);
const newProfileHeadline = ref('');

const states = ref<Array<{ id: number; name: string }>>([]);
const cities = ref<Array<{ id: number; name: string }>>([]);
const saving = ref(false);
const uploadingResume = ref(false);
const statusMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);

const basicForm = reactive({
  first_name: '',
  last_name: '',
  mobile_number: '',
  headline: '',
  summary: '',
  total_experience_years: 0,
  total_experience_months: 0,
  current_ctc: null as number | null,
  expected_ctc: null as number | null,
  notice_period_id: null as number | null,
  industry_id: null as number | null,
  department_id: null as number | null,
  availability_status: 'actively_looking',
  country_id: null as number | null,
  state_id: null as number | null,
  city_id: null as number | null,
  address_line: '',
});

const publicForm = reactive({
  public_slug: '',
  is_public_profile: false,
  share_profile_consent: false,
  profile_visibility: 'public',
  public_layout: 'classic',
  public_privacy_settings: {
    show_email: false,
    show_phone: false,
    show_resume_download: true,
    show_contact_form: true,
  },
});

const discoverableCompanies = ref<Array<{ id: number; name: string }>>([]);
const privacyPolicyEnabledByApi = ref<boolean | null>(null);
const companyAllowsSharingOptions = computed(() => {
  if (privacyPolicyEnabledByApi.value !== null) {
    return privacyPolicyEnabledByApi.value;
  }
  return Boolean(
    authSettings.value?.discovery_globally_enabled !== false &&
    authSettings.value?.allow_candidate_sharing_options,
  );
});

const privacyForm = reactive({
  sharing_consent: false,
  privacy_mode: 'private',
  selected_discovery_company_ids: [] as number[],
  allow_email_reveal: false,
  allow_mobile_reveal: false,
  allow_resume_download: false,
  allow_source_company_visibility: false,
  notify_on_access_requests: true,
  notify_on_resume_access: true,
  revoke_existing_permissions: false,
});

const skillForm = reactive({ skill_name: '', experience_years: 1 });
const empForm = reactive({ organization_name: '', designation_name: '', start_date: '' });
const eduForm = reactive({ course_name: '', institute_name: '', completion_year: 2024 });
const projForm = reactive({ project_title: '', technologies_used: '' });
const linkForm = reactive({ platform: '', url: '' });
const langForm = reactive({
  language_name: '',
  proficiency: 'Fluent',
  can_read: true,
  can_write: true,
  can_speak: true,
});
const locPrefForm = reactive({ city_name: '' });

const loadMasterList = async (path: string) => {
  try {
    const res = await portalFetch<any>(path);
    return Array.isArray(res?.data) ? res.data : [];
  } catch {
    return [];
  }
};

const applyHydrateSync = (data: Record<string, any>) => {
  if (!data) return;
  const emp = data.employee || {};
  const prof = data.profile || {};
  candidateEmployee.value = emp && Object.keys(emp).length ? emp : employee.value || null;
  profile.value = prof;
  if (data.meta) meta.value = data.meta;
  availableProfiles.value = data.available_profiles || [];
  allowMultipleProfiles.value = Boolean(data.allow_multiple_profiles);

  basicForm.first_name = emp.first_name || emp.fullname?.split(' ')?.[0] || '';
  basicForm.last_name = emp.last_name || '';
  basicForm.mobile_number = emp.mobile_number || '';
  basicForm.headline = prof.headline || '';
  basicForm.summary = prof.summary || '';
  basicForm.total_experience_years = prof.total_experience_years ?? 0;
  basicForm.total_experience_months = prof.total_experience_months ?? 0;
  basicForm.current_ctc = prof.current_ctc ? Number(prof.current_ctc) : null;
  basicForm.expected_ctc = prof.expected_ctc ? Number(prof.expected_ctc) : null;
  basicForm.notice_period_id = prof.notice_period_id || null;
  basicForm.industry_id = prof.industry_id || null;
  basicForm.department_id = prof.department_id || null;
  basicForm.availability_status = prof.availability_status || 'actively_looking';
  basicForm.country_id = prof.country_id || null;
  basicForm.state_id = prof.state_id || null;
  basicForm.city_id = prof.city_id || null;
  basicForm.address_line = prof.address_line || '';

  publicForm.public_slug = prof.public_slug || '';
  publicForm.is_public_profile = Boolean(prof.is_public_profile);
  publicForm.share_profile_consent = Boolean(prof.share_profile_consent);
  publicForm.profile_visibility = prof.profile_visibility || 'public';
  publicForm.public_layout = prof.public_layout || 'classic';
  publicForm.public_privacy_settings = {
    show_email: Boolean(prof.public_privacy_settings?.show_email),
    show_phone: Boolean(prof.public_privacy_settings?.show_phone),
    show_resume_download: prof.public_privacy_settings?.show_resume_download !== false,
    show_contact_form: prof.public_privacy_settings?.show_contact_form !== false,
  };

  privacyForm.sharing_consent = Boolean(prof.sharing_consent);
  privacyForm.privacy_mode = prof.privacy_mode || 'private';
  privacyForm.selected_discovery_company_ids = Array.isArray(prof.selected_discovery_company_ids)
    ? prof.selected_discovery_company_ids
    : [];
  privacyForm.allow_email_reveal = Boolean(prof.allow_email_reveal);
  privacyForm.allow_mobile_reveal = Boolean(prof.allow_mobile_reveal);
  privacyForm.allow_resume_download = Boolean(prof.allow_resume_download);
  privacyForm.allow_source_company_visibility = Boolean(prof.allow_source_company_visibility);
  privacyForm.notify_on_access_requests = prof.notify_on_access_requests !== false;
  privacyForm.notify_on_resume_access = prof.notify_on_resume_access !== false;

  sections.skills = data.skills || [];
  sections.educations = data.educations || [];
  sections.employments = data.employments || [];
  sections.projects = data.projects || [];
  sections.languages = data.languages || [];
  sections.online_profiles = data.online_profiles || [];
  sections.location_preferences = data.location_preferences || [];
};

const hydrateState = async (data: Record<string, any>) => {
  if (!data) return;
  applyHydrateSync(data);
  if (basicForm.country_id)
    states.value = await loadMasterList(`/api/master/states/country/${basicForm.country_id}`);
  if (basicForm.state_id)
    cities.value = await loadMasterList(`/api/master/cities/state/${basicForm.state_id}`);
};

const sharedRequests = ref<Array<Record<string, any>>>([]);

const fetchProfileBundle = async () => {
  if (!token.value) return null;
  const [res, srRes, privRes, compRes] = await Promise.all([
    portalFetch<any>('/api/employee/profile', { token: token.value }).catch(() => null),
    portalFetch<any>('/api/employee/shared-requests', { token: token.value }).catch(() => ({
      data: [],
    })),
    portalFetch<any>('/api/candidate/privacy', { token: token.value }).catch(() => ({
      data: null,
    })),
    portalFetch<any>('/api/employee/discoverable-companies').catch(() => ({
      data: [],
    })),
  ]);
  const data = res?.data || null;
  const prof = data?.profile || null;
  const [countryStates, stateCities] = await Promise.all([
    prof?.country_id
      ? loadMasterList(`/api/master/states/country/${prof.country_id}`)
      : Promise.resolve([]),
    prof?.state_id
      ? loadMasterList(`/api/master/cities/state/${prof.state_id}`)
      : Promise.resolve([]),
  ]);
  return {
    data,
    sharedRequests: srRes?.data || [],
    privacyData: privRes?.data || null,
    discoverableCompanies: compRes?.data || [],
    states: countryStates,
    cities: stateCities,
  };
};

const applyBundle = (bundle: Awaited<ReturnType<typeof fetchProfileBundle>>) => {
  if (!bundle) return;
  if (bundle.data) {
    applyHydrateSync(bundle.data);
  }
  states.value = bundle.states || [];
  cities.value = bundle.cities || [];
  sharedRequests.value = bundle.sharedRequests || [];
  discoverableCompanies.value = bundle.discoverableCompanies || [];
  if (bundle.privacyData) {
    privacyPolicyEnabledByApi.value = Boolean(bundle.privacyData.company_allows_sharing_options);
    privacyForm.privacy_mode =
      bundle.privacyData.privacy_mode || privacyForm.privacy_mode || 'private';
    privacyForm.sharing_consent = Boolean(bundle.privacyData.sharing_consent);
    privacyForm.selected_discovery_company_ids = Array.isArray(
      bundle.privacyData.selected_discovery_company_ids,
    )
      ? bundle.privacyData.selected_discovery_company_ids
      : privacyForm.selected_discovery_company_ids;
  }
};

const { data: initialBundle } = await useAsyncData('employee-profile-bundle', fetchProfileBundle);
if (initialBundle.value) {
  applyBundle(initialBundle.value);
}

const loadProfile = async () => {
  const bundle = await fetchProfileBundle();
  applyBundle(bundle);
};

const respondShared = async (id: number, status: 'approved' | 'declined') => {
  await portalFetch(`/api/employee/shared-requests/${id}/respond`, {
    method: 'PATCH',
    token: token.value,
    body: { status },
  });
  await loadProfile();
};

const onCountryChange = async () => {
  basicForm.state_id = null;
  basicForm.city_id = null;
  states.value = basicForm.country_id
    ? await loadMasterList(`/api/master/states/country/${basicForm.country_id}`)
    : [];
  cities.value = [];
};

const onStateChange = async () => {
  basicForm.city_id = null;
  cities.value = basicForm.state_id
    ? await loadMasterList(`/api/master/cities/state/${basicForm.state_id}`)
    : [];
};

const saveBasicProfile = async () => {
  saving.value = true;
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>('/api/employee/profile', {
      method: 'PUT',
      token: token.value,
      body: { ...basicForm },
    });
    await hydrateState(res?.data || {});
    statusMsg.value = res?.message || 'Profile saved.';
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to save profile.';
  } finally {
    saving.value = false;
  }
};

const savePublicSettings = async () => {
  saving.value = true;
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>('/api/employee/profile', {
      method: 'PUT',
      token: token.value,
      body: { ...publicForm },
    });
    await hydrateState(res?.data || {});
    statusMsg.value = 'Public profile settings updated.';
  } catch (err: any) {
    errorMsg.value =
      err?.data?.message || 'Unable to save public URL settings (handle may already be taken).';
  } finally {
    saving.value = false;
  }
};

const savePrivacySettings = async () => {
  saving.value = true;
  statusMsg.value = null;
  errorMsg.value = null;
  if (
    privacyForm.privacy_mode === 'selected_companies' &&
    privacyForm.selected_discovery_company_ids.length === 0
  ) {
    errorMsg.value = 'Select at least one company when using Selected Companies privacy mode.';
    saving.value = false;
    return;
  }
  try {
    const res = await portalFetch<any>('/api/candidate/privacy', {
      method: 'PUT',
      token: token.value,
      body: {
        ...privacyForm,
        sharing_consent: privacyForm.privacy_mode !== 'private',
      },
    });
    await hydrateState(res?.data || {});
    privacyForm.revoke_existing_permissions = false;
    statusMsg.value = res?.message || 'Resume & profile privacy preferences saved.';
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to save privacy consent settings.';
  } finally {
    saving.value = false;
  }
};

const handleResumeFile = async (file: File) => {
  if (!file) return;
  uploadingResume.value = true;
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const body = new FormData();
    body.append('resume', file);
    const res = await portalFetch<any>('/api/employee/profile/resume', {
      method: 'POST',
      token: token.value,
      body,
    });
    statusMsg.value = res?.message || 'Resume uploaded and parsed.';
    await loadProfile();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Failed to upload resume.';
  } finally {
    uploadingResume.value = false;
  }
};

const applyParsed = async () => {
  const res = await portalFetch<any>('/api/employee/profile/apply-parsed', {
    method: 'POST',
    token: token.value,
  });
  await hydrateState(res?.data || {});
  statusMsg.value = res?.message || 'Extracted details applied to profile.';
};

const addSkill = async () => {
  await portalFetch('/api/employee/profile/sections/skills', {
    method: 'POST',
    token: token.value,
    body: { ...skillForm },
  });
  skillForm.skill_name = '';
  await loadProfile();
};

const addEmployment = async () => {
  await portalFetch('/api/employee/profile/sections/employments', {
    method: 'POST',
    token: token.value,
    body: { ...empForm },
  });
  empForm.organization_name = '';
  empForm.designation_name = '';
  await loadProfile();
};

const addEducation = async () => {
  await portalFetch('/api/employee/profile/sections/educations', {
    method: 'POST',
    token: token.value,
    body: { ...eduForm },
  });
  eduForm.course_name = '';
  eduForm.institute_name = '';
  await loadProfile();
};

const addProject = async () => {
  await portalFetch('/api/employee/profile/sections/projects', {
    method: 'POST',
    token: token.value,
    body: { ...projForm },
  });
  projForm.project_title = '';
  projForm.technologies_used = '';
  await loadProfile();
};

const addOnlineLink = async () => {
  await portalFetch('/api/employee/profile/sections/online-profiles', {
    method: 'POST',
    token: token.value,
    body: { ...linkForm },
  });
  linkForm.platform = '';
  linkForm.url = '';
  await loadProfile();
};

const addLanguage = async () => {
  await portalFetch('/api/employee/profile/sections/languages', {
    method: 'POST',
    token: token.value,
    body: { ...langForm },
  });
  langForm.language_name = '';
  await loadProfile();
};

const addLocationPref = async () => {
  await portalFetch('/api/employee/profile/sections/location-preferences', {
    method: 'POST',
    token: token.value,
    body: { ...locPrefForm },
  });
  locPrefForm.city_name = '';
  await loadProfile();
};

const deleteSection = async (section: string, id: number) => {
  await portalFetch(`/api/employee/profile/sections/${section}/${id}`, {
    method: 'DELETE',
    token: token.value,
  });
  await loadProfile();
};

const handleSwitchProfile = async (profileId: number) => {
  await switchProfile(profileId);
  await loadProfile();
  statusMsg.value = 'Switched active candidate profile.';
};

const createSecondary = async () => {
  const res = await portalFetch<any>('/api/employee/profiles', {
    method: 'POST',
    token: token.value,
    body: { headline: newProfileHeadline.value },
  });
  newProfileHeadline.value = '';
  if (res?.data?.employee_profile_id) {
    await switchProfile(res.data.employee_profile_id);
  }
  await loadProfile();
  statusMsg.value = 'Created and activated new candidate profile.';
};

onMounted(async () => {
  if (!employee.value) {
    await fetchEmployee().catch(() => {});
  }
  if (!initialBundle.value?.data) {
    await loadProfile();
  }
  const queryTarget = String(route.query.tab || route.query.section || '');
  const hashTarget = route.hash.startsWith('#sec-') ? route.hash.replace('#sec-', '') : '';
  const initialJump = queryTarget || hashTarget;
  if (
    [
      'resume',
      'headline',
      'skills',
      'employments',
      'educations',
      'projects',
      'accomplishments',
      'basic',
      'privacy',
      'public',
    ].includes(initialJump)
  ) {
    await jumpToSection(initialJump);
  }
});

useHead({
  title: computed(() => `Candidate Profile - ${company.value?.name || 'Job Portal'}`),
});
</script>
