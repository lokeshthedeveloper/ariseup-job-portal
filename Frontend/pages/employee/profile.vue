<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      persona="employee"
      kicker="Candidate Identity"
      title="Candidate Profile"
      :subtitle="`Profile Completeness: ${profile?.profile_completion_score ?? 0}%`"
    >
      <template #header-actions>
        <div class="flex flex-wrap gap-2">
          <NuxtLink
            v-if="profile?.public_slug && profile?.is_public_profile"
            :to="`/@${profile.public_slug}`"
            class="px-4 py-2 text-xs font-mono"
            :class="uiProfile.outlineBtnClass"
          >
            /@{{ profile.public_slug }}
          </NuxtLink>
          <NuxtLink
            to="/employee/resume-builder"
            class="px-4 py-2 text-sm"
            :class="uiProfile.primaryBtnClass"
          >
            Resume Builder
          </NuxtLink>
        </div>
      </template>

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
        <ThemeAlertBanner variant="success" :message="statusMsg" />
        <ThemeAlertBanner variant="error" :message="errorMsg" />

        <!-- Multi-Profile Switcher & Secondary Profile Creator -->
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

        <ThemeTabs v-model="activeTab" :items="tabItems" />

        <!-- Tab 1: Basic Info -->
        <form
          v-if="activeTab === 'basic'"
          class="p-6 md:p-8 space-y-5"
          :class="cardClass"
          @submit.prevent="saveBasicProfile"
        >
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
                >First Name *</label
              >
              <input
                v-model="basicForm.first_name"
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
                v-model="basicForm.last_name"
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
                v-model="basicForm.mobile_number"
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
              v-model="basicForm.headline"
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
              v-model="basicForm.summary"
              rows="4"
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
                v-model.number="basicForm.total_experience_years"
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
                v-model.number="basicForm.total_experience_months"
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
                v-model.number="basicForm.current_ctc"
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
                v-model.number="basicForm.expected_ctc"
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
                v-model="basicForm.notice_period_id"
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
              <select
                v-model="basicForm.industry_id"
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
              >
                <option :value="null">Select Industry</option>
                <option v-for="ind in meta.industries || []" :key="ind.id" :value="ind.id">
                  {{ ind.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
                >Department</label
              >
              <select
                v-model="basicForm.department_id"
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
                v-model="basicForm.availability_status"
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
                v-model="basicForm.country_id"
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
                @change="onCountryChange"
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
                v-model="basicForm.state_id"
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
                @change="onStateChange"
              >
                <option :value="null">Select State</option>
                <option v-for="s in states" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
                >City</label
              >
              <select
                v-model="basicForm.city_id"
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
              v-model="basicForm.address_line"
              type="text"
              class="w-full px-3 py-2.5 text-sm"
              :class="inputClass"
            />
          </div>

          <button
            type="submit"
            :disabled="saving"
            class="px-6 py-2.5 text-sm disabled:opacity-60"
            :class="primaryBtnClass"
          >
            {{ saving ? 'Saving...' : 'Save Profile Details' }}
          </button>
        </form>

        <!-- Tab 2: Resume Upload & Auto-Parser -->
        <div v-if="activeTab === 'resume'" class="p-6 md:p-8 space-y-6" :class="cardClass">
          <div
            class="flex flex-wrap items-center justify-between gap-4 border-b pb-4"
            :class="themeProfile.dividerClass"
          >
            <div>
              <h2 class="text-lg" :class="themeProfile.headingClass">
                Upload &amp; Auto-Parse Resume
              </h2>
              <p class="text-xs" :class="themeProfile.mutedTextClass">
                Supports PDF, DOCX, DOC, or TXT up to 5 MB. Extracted skills and contact metadata
                can auto-fill your profile.
              </p>
            </div>
            <div
              v-if="profile?.resume_strength_score !== undefined"
              class="min-w-[160px] space-y-1"
            >
              <div class="flex items-center justify-between text-xs">
                <span :class="themeProfile.mutedTextClass">Resume Strength</span>
                <strong :class="themeProfile.headingClass">
                  {{ profile?.resume_strength_score || 0 }}/100
                </strong>
              </div>
              <div
                class="h-2 w-full rounded-full overflow-hidden"
                :class="themeProfile.isDark ? 'bg-slate-800' : 'bg-slate-100'"
              >
                <div
                  class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                  :style="{
                    width: `${Math.min(100, Number(profile?.resume_strength_score || 0))}%`,
                  }"
                />
              </div>
            </div>
          </div>

          <ThemeFileDropzone
            label="Resume Document"
            subtitle="Only .pdf, .doc, .docx, and .txt files"
            max-size-hint="Max 5 MB"
            accept=".pdf,.doc,.docx,.txt"
            action-label="Click to upload or drag & drop your resume"
            browse-label="Choose Resume File"
            uploading-label="Uploading & auto-parsing resume..."
            :uploading="uploadingResume"
            :current-file-name="profile?.resume_file_name || null"
            :current-file-url="profile?.resume_file_url || null"
            :file-meta-text="`Strength Score: ${profile?.resume_strength_score || 0}/100`"
            @select="handleResumeFile"
          />

          <div v-if="profile?.parsed_resume_data" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-sm uppercase tracking-wider" :class="themeProfile.headingClass">
                Auto-Extracted Resume Data
              </h3>
              <button
                type="button"
                class="px-4 py-2 text-xs"
                :class="primaryBtnClass"
                @click="applyParsed"
              >
                Apply Extracted Fields &amp; Skills to Profile
              </button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs p-4" :class="subPanelClass">
              <div>
                <span class="block" :class="themeProfile.mutedTextClass">Detected Name</span>
                <strong :class="themeProfile.headingClass">
                  {{ profile.parsed_resume_data.first_name || '—' }}
                  {{ profile.parsed_resume_data.last_name || '' }}
                </strong>
              </div>
              <div>
                <span class="block" :class="themeProfile.mutedTextClass">Detected Email</span>
                <strong :class="themeProfile.headingClass">{{
                  profile.parsed_resume_data.email || '—'
                }}</strong>
              </div>
              <div>
                <span class="block" :class="themeProfile.mutedTextClass">Detected Phone</span>
                <strong :class="themeProfile.headingClass">{{
                  profile.parsed_resume_data.mobile_number || '—'
                }}</strong>
              </div>
              <div>
                <span class="block" :class="themeProfile.mutedTextClass">Detected Experience</span>
                <strong :class="themeProfile.headingClass"
                  >{{ profile.parsed_resume_data.experience_years ?? '—' }} years</strong
                >
              </div>
              <div class="md:col-span-2">
                <span class="block" :class="themeProfile.mutedTextClass">Detected Skills</span>
                <strong :class="themeProfile.headingClass">
                  {{
                    (profile.parsed_resume_data.skills || [])
                      .map((s: any) => s.skill_name)
                      .join(', ') || 'None matched'
                  }}
                </strong>
              </div>
            </div>
          </div>
        </div>

        <!-- Tab 3: Skills, Education, Experience, Projects, Languages, Links -->
        <div v-if="activeTab === 'sections'" class="space-y-6">
          <div class="p-6 space-y-4" :class="cardClass">
            <h2 class="text-base" :class="themeProfile.headingClass">Skills</h2>
            <form class="flex flex-wrap gap-2" @submit.prevent="addSkill">
              <input
                v-model="skillForm.skill_name"
                type="text"
                required
                placeholder="Skill name (e.g. Laravel, React)"
                class="flex-1 min-w-[180px] px-3 py-2 text-sm"
                :class="inputClass"
              />
              <input
                v-model.number="skillForm.experience_years"
                type="number"
                min="0"
                max="40"
                placeholder="Years"
                class="w-24 px-3 py-2 text-sm"
                :class="inputClass"
              />
              <button type="submit" class="px-4 py-2 text-sm" :class="primaryBtnClass">
                + Add Skill
              </button>
            </form>
            <div class="flex flex-wrap gap-2">
              <span
                v-for="sk in sections.skills"
                :key="sk.id"
                class="inline-flex items-center gap-2 px-3 py-1 text-xs font-semibold"
                :class="themeProfile.badgeClass"
              >
                {{ sk.skill_name }} ({{ sk.experience_years }}y)
                <button
                  type="button"
                  class="text-rose-500 hover:text-rose-600 cursor-pointer"
                  @click="deleteSection('skills', sk.id)"
                >
                  &times;
                </button>
              </span>
            </div>
          </div>

          <div class="p-6 space-y-4" :class="cardClass">
            <h2 class="text-base" :class="themeProfile.headingClass">Work Experience</h2>
            <form class="grid grid-cols-1 md:grid-cols-4 gap-2" @submit.prevent="addEmployment">
              <input
                v-model="empForm.organization_name"
                type="text"
                required
                placeholder="Company Name"
                class="px-3 py-2 text-sm"
                :class="inputClass"
              />
              <input
                v-model="empForm.designation_name"
                type="text"
                required
                placeholder="Job Title"
                class="px-3 py-2 text-sm"
                :class="inputClass"
              />
              <input
                v-model="empForm.start_date"
                type="date"
                class="px-3 py-2 text-sm"
                :class="inputClass"
              />
              <button type="submit" class="px-4 py-2 text-sm" :class="primaryBtnClass">
                + Add Experience
              </button>
            </form>
            <div class="space-y-2">
              <div
                v-for="emp in sections.employments"
                :key="emp.id"
                class="p-3 flex items-center justify-between text-sm"
                :class="subPanelClass"
              >
                <div>
                  <strong :class="themeProfile.headingClass">{{ emp.designation_name }}</strong> at
                  {{ emp.organization_name }}
                </div>
                <button
                  type="button"
                  class="text-xs text-rose-500 hover:underline cursor-pointer"
                  @click="deleteSection('employments', emp.id)"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>

          <div class="p-6 space-y-4" :class="cardClass">
            <h2 class="text-base" :class="themeProfile.headingClass">Education</h2>
            <form class="grid grid-cols-1 md:grid-cols-4 gap-2" @submit.prevent="addEducation">
              <input
                v-model="eduForm.course_name"
                type="text"
                required
                placeholder="Degree / Course (e.g. B.Tech)"
                class="px-3 py-2 text-sm"
                :class="inputClass"
              />
              <input
                v-model="eduForm.institute_name"
                type="text"
                required
                placeholder="University / Institute"
                class="px-3 py-2 text-sm"
                :class="inputClass"
              />
              <input
                v-model.number="eduForm.completion_year"
                type="number"
                min="1970"
                max="2035"
                placeholder="Passing Year"
                class="px-3 py-2 text-sm"
                :class="inputClass"
              />
              <button type="submit" class="px-4 py-2 text-sm" :class="primaryBtnClass">
                + Add Education
              </button>
            </form>
            <div class="space-y-2">
              <div
                v-for="ed in sections.educations"
                :key="ed.id"
                class="p-3 flex items-center justify-between text-sm"
                :class="subPanelClass"
              >
                <div>
                  <strong :class="themeProfile.headingClass">{{ ed.course_name }}</strong> &mdash;
                  {{ ed.institute_name }} ({{ ed.completion_year || '—' }})
                </div>
                <button
                  type="button"
                  class="text-xs text-rose-500 hover:underline cursor-pointer"
                  @click="deleteSection('educations', ed.id)"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="p-6 space-y-4" :class="cardClass">
              <h2 class="text-base" :class="themeProfile.headingClass">Projects</h2>
              <form class="space-y-2" @submit.prevent="addProject">
                <input
                  v-model="projForm.project_title"
                  type="text"
                  required
                  placeholder="Project Title"
                  class="w-full px-3 py-2 text-sm"
                  :class="inputClass"
                />
                <input
                  v-model="projForm.technologies_used"
                  type="text"
                  placeholder="Tech Stack"
                  class="w-full px-3 py-2 text-sm"
                  :class="inputClass"
                />
                <button type="submit" class="px-4 py-2 text-sm" :class="primaryBtnClass">
                  + Add Project
                </button>
              </form>
              <div
                v-for="pr in sections.projects"
                :key="pr.id"
                class="p-2.5 flex justify-between text-xs"
                :class="subPanelClass"
              >
                <span
                  ><strong :class="themeProfile.headingClass">{{ pr.project_title }}</strong></span
                >
                <button
                  type="button"
                  class="text-rose-500 hover:underline cursor-pointer"
                  @click="deleteSection('projects', pr.id)"
                >
                  Remove
                </button>
              </div>
            </div>

            <div class="p-6 space-y-4" :class="cardClass">
              <h2 class="text-base" :class="themeProfile.headingClass">
                Online Profiles &amp; Links
              </h2>
              <form class="flex gap-2" @submit.prevent="addOnlineLink">
                <input
                  v-model="linkForm.platform"
                  type="text"
                  required
                  placeholder="GitHub / LinkedIn"
                  class="w-32 px-3 py-2 text-sm"
                  :class="inputClass"
                />
                <input
                  v-model="linkForm.url"
                  type="url"
                  required
                  placeholder="https://..."
                  class="flex-1 px-3 py-2 text-sm"
                  :class="inputClass"
                />
                <button type="submit" class="px-3 py-2 text-xs" :class="primaryBtnClass">
                  + Link
                </button>
              </form>
              <div
                v-for="lk in sections.online_profiles"
                :key="lk.id"
                class="p-2 flex justify-between text-xs"
                :class="subPanelClass"
              >
                <span class="truncate"
                  ><strong :class="themeProfile.headingClass">{{ lk.platform }}</strong
                  >: {{ lk.url }}</span
                >
                <button
                  type="button"
                  class="text-rose-500 hover:underline cursor-pointer shrink-0 ml-2"
                  @click="deleteSection('online-profiles', lk.id)"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="p-6 space-y-4" :class="cardClass">
              <h2 class="text-base" :class="themeProfile.headingClass">Languages Known</h2>
              <form class="space-y-2" @submit.prevent="addLanguage">
                <div class="flex gap-2">
                  <input
                    v-model="langForm.language_name"
                    type="text"
                    required
                    placeholder="Language (e.g. English, Hindi)"
                    class="flex-1 px-3 py-2 text-sm"
                    :class="inputClass"
                  />
                  <select
                    v-model="langForm.proficiency"
                    class="px-3 py-2 text-sm"
                    :class="selectClass"
                  >
                    <option value="Fluent">Fluent</option>
                    <option value="Native">Native</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Basic">Basic</option>
                  </select>
                </div>
                <div class="flex items-center gap-4 text-xs" :class="themeProfile.bodyTextClass">
                  <label class="flex items-center gap-1"
                    ><input
                      v-model="langForm.can_read"
                      type="checkbox"
                      :class="themeProfile.checkboxClass"
                    />
                    Read</label
                  >
                  <label class="flex items-center gap-1"
                    ><input
                      v-model="langForm.can_write"
                      type="checkbox"
                      :class="themeProfile.checkboxClass"
                    />
                    Write</label
                  >
                  <label class="flex items-center gap-1"
                    ><input
                      v-model="langForm.can_speak"
                      type="checkbox"
                      :class="themeProfile.checkboxClass"
                    />
                    Speak</label
                  >
                  <button
                    type="submit"
                    class="ml-auto px-3 py-1.5 text-xs"
                    :class="primaryBtnClass"
                  >
                    + Add Language
                  </button>
                </div>
              </form>
              <div
                v-for="lg in sections.languages"
                :key="lg.id"
                class="p-2.5 flex justify-between text-xs"
                :class="subPanelClass"
              >
                <span
                  ><strong :class="themeProfile.headingClass">{{ lg.language_name }}</strong> ({{
                    lg.proficiency || 'Fluent'
                  }})</span
                >
                <button
                  type="button"
                  class="text-rose-500 hover:underline cursor-pointer"
                  @click="deleteSection('languages', lg.id)"
                >
                  Remove
                </button>
              </div>
            </div>

            <div class="p-6 space-y-4" :class="cardClass">
              <h2 class="text-base" :class="themeProfile.headingClass">Preferred Work Locations</h2>
              <form class="flex gap-2" @submit.prevent="addLocationPref">
                <input
                  v-model="locPrefForm.city_name"
                  type="text"
                  required
                  placeholder="Preferred City (e.g. Bengaluru, Remote)"
                  class="flex-1 px-3 py-2 text-sm"
                  :class="inputClass"
                />
                <button type="submit" class="px-4 py-2 text-xs" :class="primaryBtnClass">
                  + Add City
                </button>
              </form>
              <div
                v-for="lp in sections.location_preferences"
                :key="lp.id"
                class="p-2.5 flex justify-between text-xs"
                :class="subPanelClass"
              >
                <span
                  ><strong :class="themeProfile.headingClass">{{ lp.city_name }}</strong></span
                >
                <button
                  type="button"
                  class="text-rose-500 hover:underline cursor-pointer"
                  @click="deleteSection('location-preferences', lp.id)"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Tab 4: Public @Profile & Privacy -->
        <div v-if="activeTab === 'public'" class="space-y-6">
          <form
            class="p-6 md:p-8 space-y-5"
            :class="cardClass"
            @submit.prevent="savePublicSettings"
          >
            <h2 class="text-lg" :class="themeProfile.headingClass">
              Public Candidate Portfolio (`/@username`)
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass">
                  Public Handle Slug (lowercase, hyphens)
                </label>
                <div class="flex items-center">
                  <span class="px-3 py-2 border border-r-0 text-sm" :class="subPanelClass">/@</span>
                  <input
                    v-model="publicForm.public_slug"
                    type="text"
                    pattern="[a-z0-9-]+"
                    required
                    class="w-full px-3 py-2 text-sm"
                    :class="inputClass"
                  />
                </div>
              </div>
              <div>
                <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
                  >Visibility Mode</label
                >
                <select
                  v-model="publicForm.profile_visibility"
                  class="w-full px-3 py-2 text-sm"
                  :class="selectClass"
                >
                  <option value="public">Public (Visible to Visitors &amp; Recruiters)</option>
                  <option value="private">Private (Contact Masked / Request-to-Contact)</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
                  >Portfolio Layout</label
                >
                <select
                  v-model="publicForm.public_layout"
                  class="w-full px-3 py-2 text-sm"
                  :class="selectClass"
                >
                  <option value="classic">Classic Editorial</option>
                  <option value="modern">Modern Gradient</option>
                  <option value="minimal">Minimalist Clean</option>
                  <option value="creative">Creative Accent</option>
                </select>
              </div>
            </div>

            <div
              class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-sm"
              :class="themeProfile.bodyTextClass"
            >
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  v-model="publicForm.is_public_profile"
                  type="checkbox"
                  :class="themeProfile.checkboxClass"
                />
                <span>Enable public URL at /@{{ publicForm.public_slug }}</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  v-model="publicForm.public_privacy_settings.show_email"
                  type="checkbox"
                  :class="themeProfile.checkboxClass"
                />
                <span>Show email address publicly</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  v-model="publicForm.public_privacy_settings.show_phone"
                  type="checkbox"
                  :class="themeProfile.checkboxClass"
                />
                <span>Show mobile number publicly</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  v-model="publicForm.public_privacy_settings.show_resume_download"
                  type="checkbox"
                  :class="themeProfile.checkboxClass"
                />
                <span>Allow direct resume PDF download on public page</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer sm:col-span-2">
                <input
                  v-model="publicForm.share_profile_consent"
                  type="checkbox"
                  :class="themeProfile.checkboxClass"
                />
                <span>
                  Opt in to share anonymized skills/headline with verified partner employers (PII
                  hidden until approved)
                </span>
              </label>
            </div>

            <div
              v-if="sharedRequests.length > 0"
              class="pt-4 border-t space-y-2"
              :class="themeProfile.dividerClass"
            >
              <h3 class="text-sm font-bold" :class="themeProfile.headingClass">
                Partner Employer Contact Access Requests
              </h3>
              <div
                v-for="sr in sharedRequests"
                :key="sr.id"
                class="p-3 flex flex-wrap items-center justify-between gap-2 text-xs"
                :class="subPanelClass"
              >
                <div>
                  <strong :class="themeProfile.headingClass">{{
                    sr.requesting_company?.name
                  }}</strong>
                  <span v-if="sr.requesting_employer?.company_name">
                    ({{ sr.requesting_employer.company_name }})</span
                  >
                  <p v-if="sr.message" class="mt-0.5" :class="themeProfile.mutedTextClass">
                    {{ sr.message }}
                  </p>
                </div>
                <div class="flex items-center gap-2">
                  <ThemeStatusBadge
                    v-if="sr.status !== 'pending'"
                    :label="sr.status"
                    :tone="sr.status === 'approved' ? 'success' : 'neutral'"
                  />
                  <template v-else>
                    <button
                      type="button"
                      class="px-3 py-1 text-xs"
                      :class="primaryBtnClass"
                      @click="respondShared(sr.id, 'approved')"
                    >
                      Approve Contact
                    </button>
                    <button
                      type="button"
                      class="px-3 py-1 text-xs"
                      :class="outlineBtnClass"
                      @click="respondShared(sr.id, 'declined')"
                    >
                      Decline
                    </button>
                  </template>
                </div>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
              <button
                type="submit"
                :disabled="saving"
                class="px-6 py-2.5 text-sm"
                :class="primaryBtnClass"
              >
                Save Public Profile Settings
              </button>
              <NuxtLink
                v-if="publicForm.is_public_profile && publicForm.public_slug"
                :to="`/@${publicForm.public_slug}`"
                class="px-5 py-2.5 text-sm"
                :class="outlineBtnClass"
              >
                Open Live /@{{ publicForm.public_slug }} &rarr;
              </NuxtLink>
            </div>
          </form>

          <!-- Resume & Profile Privacy -->
          <div class="p-6 md:p-8 space-y-5" :class="cardClass">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div>
                <h3 class="text-base font-bold" :class="themeProfile.headingClass">
                  Resume &amp; Profile Privacy
                </h3>
                <p class="text-xs mt-0.5" :class="themeProfile.mutedTextClass">
                  Choose who can discover your profile. Private is enabled by default.
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-3 text-xs">
                <NuxtLink
                  to="/privacy-policy"
                  class="font-semibold underline text-primary-600 hover:text-primary-700"
                >
                  Privacy &amp; Policy
                </NuxtLink>
                <NuxtLink
                  to="/employee/resume-sharing"
                  class="px-3 py-1.5 font-semibold"
                  :class="outlineBtnClass"
                >
                  Access Requests &amp; Audit
                </NuxtLink>
              </div>
            </div>

            <div
              v-if="!companyAllowsSharingOptions"
              class="p-4 border rounded-xl space-y-2 text-sm"
              :class="[subPanelClass, themeProfile.dividerClass]"
            >
              <div class="flex items-start gap-2.5">
                <input
                  type="radio"
                  name="profile_privacy_mode"
                  value="private"
                  checked
                  disabled
                  class="mt-1 accent-primary-600"
                />
                <div>
                  <strong :class="themeProfile.headingClass"
                    >A. Private (Default &mdash; Company Policy)</strong
                  >
                  <p class="text-xs mt-1" :class="themeProfile.mutedTextClass">
                    Only companies where you apply can access the relevant application information
                    and resume. Your company policy keeps profiles Private Only, so cross-company
                    discovery options are currently disabled.
                  </p>
                </div>
              </div>
            </div>

            <template v-else>
              <div class="space-y-3 text-sm">
                <label
                  class="flex items-start gap-2.5 cursor-pointer"
                  :class="themeProfile.bodyTextClass"
                >
                  <input
                    v-model="privacyForm.privacy_mode"
                    type="radio"
                    name="profile_privacy_mode"
                    value="private"
                    class="mt-1 accent-primary-600 cursor-pointer"
                  />
                  <span>
                    <strong :class="themeProfile.headingClass">A. Private (Default)</strong><br />
                    <span class="text-xs" :class="themeProfile.mutedTextClass">
                      Only companies where you apply can access the relevant application information
                      and resume.
                    </span>
                  </span>
                </label>

                <label
                  class="flex items-start gap-2.5 cursor-pointer"
                  :class="themeProfile.bodyTextClass"
                >
                  <input
                    v-model="privacyForm.privacy_mode"
                    type="radio"
                    name="profile_privacy_mode"
                    value="discoverable"
                    class="mt-1 accent-primary-600 cursor-pointer"
                  />
                  <span>
                    <strong :class="themeProfile.headingClass"
                      >B. Discoverable With My Permission</strong
                    ><br />
                    <span class="text-xs" :class="themeProfile.mutedTextClass">
                      Other registered companies can discover your limited professional profile and
                      request access to your resume.
                    </span>
                  </span>
                </label>

                <label
                  class="flex items-start gap-2.5 cursor-pointer"
                  :class="themeProfile.bodyTextClass"
                >
                  <input
                    v-model="privacyForm.privacy_mode"
                    type="radio"
                    name="profile_privacy_mode"
                    value="selected_companies"
                    class="mt-1 accent-primary-600 cursor-pointer"
                  />
                  <span>
                    <strong :class="themeProfile.headingClass">C. Selected Companies</strong><br />
                    <span class="text-xs" :class="themeProfile.mutedTextClass">
                      Select specific verified companies allowed to discover your summary and
                      request resume access.
                    </span>
                  </span>
                </label>
              </div>

              <div
                v-if="privacyForm.privacy_mode === 'selected_companies'"
                class="p-4 border space-y-2.5"
                :class="[subPanelClass, themeProfile.dividerClass]"
              >
                <p class="text-xs font-semibold" :class="themeProfile.headingClass">
                  Allowed Verified Companies ({{
                    privacyForm.selected_discovery_company_ids.length
                  }}
                  selected)
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs max-h-44 overflow-y-auto">
                  <label
                    v-for="comp in discoverableCompanies"
                    :key="comp.id"
                    class="flex items-center gap-2 p-2 border rounded cursor-pointer"
                    :class="themeProfile.dividerClass"
                  >
                    <input
                      v-model="privacyForm.selected_discovery_company_ids"
                      type="checkbox"
                      :value="comp.id"
                      :class="themeProfile.checkboxClass"
                    />
                    <span class="truncate" :class="themeProfile.bodyTextClass">{{
                      comp.name
                    }}</span>
                  </label>
                </div>
                <p
                  v-if="discoverableCompanies.length === 0"
                  class="text-xs"
                  :class="themeProfile.mutedTextClass"
                >
                  No verified partner companies are currently listed.
                </p>
              </div>

              <div
                class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs pt-3 border-t"
                :class="[themeProfile.bodyTextClass, themeProfile.dividerClass]"
              >
                <label class="flex items-center gap-2 cursor-pointer">
                  <input
                    v-model="privacyForm.allow_email_reveal"
                    type="checkbox"
                    :class="themeProfile.checkboxClass"
                  />
                  <span>Allow approved employers to view email</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input
                    v-model="privacyForm.allow_mobile_reveal"
                    type="checkbox"
                    :class="themeProfile.checkboxClass"
                  />
                  <span>Allow approved employers to view mobile number</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input
                    v-model="privacyForm.allow_resume_download"
                    type="checkbox"
                    :class="themeProfile.checkboxClass"
                  />
                  <span>Allow approved employers to download resume</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input
                    v-model="privacyForm.notify_on_access_requests"
                    type="checkbox"
                    :class="themeProfile.checkboxClass"
                  />
                  <span>Notify me when a company requests resume access</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input
                    v-model="privacyForm.notify_on_resume_access"
                    type="checkbox"
                    :class="themeProfile.checkboxClass"
                  />
                  <span>Notify me when a shared resume preview is viewed</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-rose-600 font-medium">
                  <input
                    v-model="privacyForm.revoke_existing_permissions"
                    type="checkbox"
                    :class="themeProfile.checkboxClass"
                  />
                  <span>Also revoke existing active permissions that conflict</span>
                </label>
              </div>

              <div class="pt-1">
                <button
                  type="button"
                  :disabled="saving"
                  class="px-5 py-2.5 text-sm cursor-pointer disabled:opacity-50"
                  :class="primaryBtnClass"
                  @click="savePrivacySettings"
                >
                  {{ saving ? 'Saving...' : 'Save Privacy Preferences' }}
                </button>
              </div>
            </template>
          </div>
        </div>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeFileDropzone from '~/components/ui/ThemeFileDropzone.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import ThemeTabs, { type ThemeTabItem } from '~/components/ui/ThemeTabs.vue';
import { portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

const { company, themeSlug, authSettings } = useThemeConfig();
const { token, switchProfile } = useEmployeeAuth();
const uiProfile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));

definePageMeta({
  layout: false,
  middleware: ['employee-auth'],
});

const route = useRoute();
const activeTab = ref<string>(
  ['privacy', 'public'].includes(String(route.query.tab || '')) ? 'public' : 'basic',
);
const tabItems: ThemeTabItem[] = [
  { key: 'basic', label: '1. Basic Details & Summary' },
  { key: 'resume', label: '2. Resume Upload & Auto-Parse' },
  { key: 'sections', label: '3. Skills, Experience & Education' },
  { key: 'public', label: '4. Privacy & Public @URL' },
];

const profile = ref<Record<string, any> | null>(null);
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

const hydrateState = async (data: Record<string, any>) => {
  if (!data) return;
  const emp = data.employee || {};
  const prof = data.profile || {};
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

  if (basicForm.country_id)
    states.value = await loadMasterList(`/api/master/states/country/${basicForm.country_id}`);
  if (basicForm.state_id)
    cities.value = await loadMasterList(`/api/master/cities/state/${basicForm.state_id}`);
};

const sharedRequests = ref<Array<Record<string, any>>>([]);

const loadProfile = async () => {
  const [res, srRes, privRes, compRes] = await Promise.all([
    portalFetch<any>('/api/employee/profile', { token: token.value }),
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
  await hydrateState(res?.data || {});
  sharedRequests.value = srRes?.data || [];
  discoverableCompanies.value = compRes?.data || [];
  if (privRes?.data) {
    privacyPolicyEnabledByApi.value = Boolean(privRes.data.company_allows_sharing_options);
    privacyForm.privacy_mode = privRes.data.privacy_mode || privacyForm.privacy_mode || 'private';
    privacyForm.sharing_consent = Boolean(privRes.data.sharing_consent);
    privacyForm.selected_discovery_company_ids = Array.isArray(
      privRes.data.selected_discovery_company_ids,
    )
      ? privRes.data.selected_discovery_company_ids
      : privacyForm.selected_discovery_company_ids;
  }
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

onMounted(loadProfile);

useHead({
  title: computed(() => `Candidate Profile - ${company.value?.name || 'Job Portal'}`),
});
</script>
