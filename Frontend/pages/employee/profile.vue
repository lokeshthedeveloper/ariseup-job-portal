<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell>
      <div class="space-y-6">
        <div
          class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Candidate Profile</h1>
            <p class="text-sm text-slate-600">
              Profile Completeness:
              <span class="font-bold text-primary-600"
                >{{ profile?.profile_completion_score ?? 0 }}%</span
              >
              <span v-if="profile?.public_slug && profile?.is_public_profile" class="ml-3">
                • Public URL:
                <NuxtLink
                  :to="`/@${profile.public_slug}`"
                  class="text-primary-600 hover:underline font-mono text-xs"
                >
                  /@{{ profile.public_slug }}
                </NuxtLink>
              </span>
            </p>
          </div>
          <div class="flex flex-wrap gap-2">
            <NuxtLink
              to="/employee/resume-builder"
              class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/employee/dashboard"
              class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
              ← Dashboard
            </NuxtLink>
          </div>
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

        <!-- Multi-Profile Switcher & Secondary Profile Creator -->
        <div
          v-if="allowMultipleProfiles"
          class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-4"
        >
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold uppercase text-slate-500">Active Profile:</span>
            <button
              v-for="ap in availableProfiles"
              :key="ap.employee_profile_id"
              type="button"
              @click="handleSwitchProfile(ap.employee_profile_id)"
              class="px-3 py-1.5 rounded-xl text-xs font-semibold border cursor-pointer"
              :class="
                ap.employee_profile_id === profile?.id
                  ? 'bg-primary-600 text-white border-primary-600'
                  : 'bg-slate-50 text-slate-700 border-slate-200'
              "
            >
              {{ ap.headline }} ({{ ap.employee_code }})
            </button>
          </div>
          <form @submit.prevent="createSecondary" class="flex gap-2">
            <input
              v-model="newProfileHeadline"
              type="text"
              required
              placeholder="New profile headline..."
              class="px-3 py-1.5 border border-slate-300 rounded-xl text-xs"
            />
            <button
              type="submit"
              class="px-3 py-1.5 bg-slate-900 text-white rounded-xl text-xs font-semibold cursor-pointer"
            >
              + Add Profile
            </button>
          </form>
        </div>

        <!-- Tabs -->
        <div class="flex flex-wrap gap-2">
          <button
            v-for="t in tabs"
            :key="t.key"
            type="button"
            @click="activeTab = t.key"
            class="px-4 py-2 rounded-xl text-sm font-semibold border transition cursor-pointer"
            :class="
              activeTab === t.key
                ? 'bg-primary-600 text-white border-primary-600'
                : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
            "
          >
            {{ t.label }}
          </button>
        </div>

        <!-- Tab 1: Basic Info -->
        <form
          v-if="activeTab === 'basic'"
          @submit.prevent="saveBasicProfile"
          class="bg-white rounded-2xl border border-slate-200 p-6 md:p-8 shadow-xs space-y-5"
        >
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">First Name *</label>
              <input
                v-model="basicForm.first_name"
                type="text"
                required
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Last Name</label>
              <input
                v-model="basicForm.last_name"
                type="text"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Mobile Number *</label>
              <input
                v-model="basicForm.mobile_number"
                type="tel"
                required
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm"
              />
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Professional Headline</label>
            <input
              v-model="basicForm.headline"
              type="text"
              placeholder="e.g. Full-Stack Laravel & Vue Engineer (5 yrs)"
              class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Career Summary</label>
            <textarea
              v-model="basicForm.summary"
              rows="4"
              placeholder="Summarize your experience, strengths, and achievements..."
              class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm"
            ></textarea>
          </div>

          <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Exp (Years)</label>
              <input
                v-model.number="basicForm.total_experience_years"
                type="number"
                min="0"
                max="50"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Exp (Months)</label>
              <input
                v-model.number="basicForm.total_experience_months"
                type="number"
                min="0"
                max="11"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Current CTC</label>
              <input
                v-model.number="basicForm.current_ctc"
                type="number"
                min="0"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Expected CTC</label>
              <input
                v-model.number="basicForm.expected_ctc"
                type="number"
                min="0"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Notice Period</label>
              <select
                v-model="basicForm.notice_period_id"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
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
              <label class="block text-xs font-bold text-slate-600 mb-1">Industry</label>
              <select
                v-model="basicForm.industry_id"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl bg-white text-sm"
              >
                <option :value="null">Select Industry</option>
                <option v-for="ind in meta.industries || []" :key="ind.id" :value="ind.id">
                  {{ ind.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Department</label>
              <select
                v-model="basicForm.department_id"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl bg-white text-sm"
              >
                <option :value="null">Select Department</option>
                <option v-for="dept in meta.departments || []" :key="dept.id" :value="dept.id">
                  {{ dept.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Availability</label>
              <select
                v-model="basicForm.availability_status"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl bg-white text-sm"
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
              <label class="block text-xs font-bold text-slate-600 mb-1">Country</label>
              <select
                v-model="basicForm.country_id"
                @change="onCountryChange"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl bg-white text-sm"
              >
                <option :value="null">Select Country</option>
                <option v-for="c in meta.countries || []" :key="c.id" :value="c.id">
                  {{ c.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">State</label>
              <select
                v-model="basicForm.state_id"
                @change="onStateChange"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl bg-white text-sm"
              >
                <option :value="null">Select State</option>
                <option v-for="s in states" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">City</label>
              <select
                v-model="basicForm.city_id"
                class="w-full px-3 py-2.5 border border-slate-300 rounded-xl bg-white text-sm"
              >
                <option :value="null">Select City</option>
                <option v-for="ct in cities" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Address</label>
            <input
              v-model="basicForm.address_line"
              type="text"
              class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm"
            />
          </div>

          <button
            type="submit"
            :disabled="saving"
            class="px-6 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm cursor-pointer"
          >
            {{ saving ? 'Saving...' : 'Save Profile Details' }}
          </button>
        </form>

        <!-- Tab 2: Resume Upload & Auto-Parser -->
        <div
          v-if="activeTab === 'resume'"
          class="bg-white rounded-2xl border border-slate-200 p-6 md:p-8 shadow-xs space-y-6"
        >
          <div
            class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4"
          >
            <div>
              <h2 class="text-lg font-bold text-slate-900">Upload & Auto-Parse Resume</h2>
              <p class="text-xs text-slate-600">
                Supports PDF, DOCX, DOC, or TXT up to 5 MB. Extracted skills and contact metadata
                can auto-fill your profile.
              </p>
            </div>
            <label
              class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm cursor-pointer"
            >
              {{ uploadingResume ? 'Uploading & Parsing...' : 'Upload Resume File' }}
              <input
                type="file"
                accept=".pdf,.doc,.docx,.txt"
                class="hidden"
                @change="handleResumeUpload"
              />
            </label>
          </div>

          <div
            v-if="profile?.resume_file_name"
            class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-4"
          >
            <div class="text-sm">
              <p class="font-bold text-slate-900">Current File: {{ profile.resume_file_name }}</p>
              <p class="text-xs text-slate-500">
                Resume Strength Score: {{ profile.resume_strength_score || 0 }}/100
              </p>
            </div>
            <a
              v-if="profile.resume_file_url"
              :href="profile.resume_file_url"
              target="_blank"
              rel="noopener noreferrer"
              class="text-xs font-semibold text-primary-600 hover:underline"
            >
              Download Current Resume →
            </a>
          </div>

          <div v-if="profile?.parsed_resume_data" class="space-y-4">
            <div class="flex items-center justify-between">
              <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700">
                Auto-Extracted Resume Data
              </h3>
              <button
                type="button"
                @click="applyParsed"
                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl text-xs cursor-pointer"
              >
                Apply Extracted Fields & Skills to Profile
              </button>
            </div>
            <div
              class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200"
            >
              <div>
                <span class="text-slate-500 block">Detected Name</span
                ><strong
                  >{{ profile.parsed_resume_data.first_name || '—' }}
                  {{ profile.parsed_resume_data.last_name || '' }}</strong
                >
              </div>
              <div>
                <span class="text-slate-500 block">Detected Email</span
                ><strong>{{ profile.parsed_resume_data.email || '—' }}</strong>
              </div>
              <div>
                <span class="text-slate-500 block">Detected Phone</span
                ><strong>{{ profile.parsed_resume_data.mobile_number || '—' }}</strong>
              </div>
              <div>
                <span class="text-slate-500 block">Detected Experience</span
                ><strong>{{ profile.parsed_resume_data.experience_years ?? '—' }} years</strong>
              </div>
              <div class="md:col-span-2">
                <span class="text-slate-500 block">Detected Skills</span>
                <strong>{{
                  (profile.parsed_resume_data.skills || [])
                    .map((s: any) => s.skill_name)
                    .join(', ') || 'None matched'
                }}</strong>
              </div>
            </div>
          </div>
        </div>

        <!-- Tab 3: Skills, Education, Experience, Projects, Languages, Links -->
        <div v-if="activeTab === 'sections'" class="space-y-6">
          <!-- Skills -->
          <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-slate-900">Skills</h2>
            <form @submit.prevent="addSkill" class="flex flex-wrap gap-2">
              <input
                v-model="skillForm.skill_name"
                type="text"
                required
                placeholder="Skill name (e.g. Laravel, React)"
                class="flex-1 min-w-[180px] px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
              <input
                v-model.number="skillForm.experience_years"
                type="number"
                min="0"
                max="40"
                placeholder="Years"
                class="w-24 px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
              <button
                type="submit"
                class="px-4 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold cursor-pointer"
              >
                + Add Skill
              </button>
            </form>
            <div class="flex flex-wrap gap-2">
              <span
                v-for="sk in sections.skills"
                :key="sk.id"
                class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-50 text-primary-700 text-xs font-semibold"
              >
                {{ sk.skill_name }} ({{ sk.experience_years }}y)
                <button
                  type="button"
                  @click="deleteSection('skills', sk.id)"
                  class="text-red-500 hover:text-red-700 cursor-pointer"
                >
                  ×
                </button>
              </span>
            </div>
          </div>

          <!-- Employment History -->
          <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-slate-900">Work Experience</h2>
            <form @submit.prevent="addEmployment" class="grid grid-cols-1 md:grid-cols-4 gap-2">
              <input
                v-model="empForm.organization_name"
                type="text"
                required
                placeholder="Company Name"
                class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
              <input
                v-model="empForm.designation_name"
                type="text"
                required
                placeholder="Job Title"
                class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
              <input
                v-model="empForm.start_date"
                type="date"
                class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
              <button
                type="submit"
                class="px-4 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold cursor-pointer"
              >
                + Add Experience
              </button>
            </form>
            <div class="space-y-2">
              <div
                v-for="emp in sections.employments"
                :key="emp.id"
                class="p-3 rounded-xl border border-slate-200 flex items-center justify-between text-sm"
              >
                <div>
                  <strong class="text-slate-900">{{ emp.designation_name }}</strong> at
                  {{ emp.organization_name }}
                </div>
                <button
                  type="button"
                  @click="deleteSection('employments', emp.id)"
                  class="text-xs text-red-600 hover:underline cursor-pointer"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>

          <!-- Education -->
          <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-slate-900">Education</h2>
            <form @submit.prevent="addEducation" class="grid grid-cols-1 md:grid-cols-4 gap-2">
              <input
                v-model="eduForm.course_name"
                type="text"
                required
                placeholder="Degree / Course (e.g. B.Tech)"
                class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
              <input
                v-model="eduForm.institute_name"
                type="text"
                required
                placeholder="University / Institute"
                class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
              <input
                v-model.number="eduForm.completion_year"
                type="number"
                min="1970"
                max="2035"
                placeholder="Passing Year"
                class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
              />
              <button
                type="submit"
                class="px-4 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold cursor-pointer"
              >
                + Add Education
              </button>
            </form>
            <div class="space-y-2">
              <div
                v-for="ed in sections.educations"
                :key="ed.id"
                class="p-3 rounded-xl border border-slate-200 flex items-center justify-between text-sm"
              >
                <div>
                  <strong class="text-slate-900">{{ ed.course_name }}</strong> —
                  {{ ed.institute_name }} ({{ ed.completion_year || '—' }})
                </div>
                <button
                  type="button"
                  @click="deleteSection('educations', ed.id)"
                  class="text-xs text-red-600 hover:underline cursor-pointer"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>

          <!-- Projects & Links -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
              <h2 class="text-base font-bold text-slate-900">Projects</h2>
              <form @submit.prevent="addProject" class="space-y-2">
                <input
                  v-model="projForm.project_title"
                  type="text"
                  required
                  placeholder="Project Title"
                  class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
                />
                <input
                  v-model="projForm.technologies_used"
                  type="text"
                  placeholder="Tech Stack"
                  class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
                />
                <button
                  type="submit"
                  class="px-4 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold cursor-pointer"
                >
                  + Add Project
                </button>
              </form>
              <div
                v-for="pr in sections.projects"
                :key="pr.id"
                class="p-2.5 rounded-xl border border-slate-200 flex justify-between text-xs"
              >
                <span
                  ><strong>{{ pr.project_title }}</strong></span
                >
                <button
                  type="button"
                  @click="deleteSection('projects', pr.id)"
                  class="text-red-600 hover:underline cursor-pointer"
                >
                  Remove
                </button>
              </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
              <h2 class="text-base font-bold text-slate-900">Online Profiles & Languages</h2>
              <form @submit.prevent="addOnlineLink" class="flex gap-2">
                <input
                  v-model="linkForm.platform"
                  type="text"
                  required
                  placeholder="GitHub / LinkedIn"
                  class="w-32 px-3 py-2 border border-slate-300 rounded-xl text-sm"
                />
                <input
                  v-model="linkForm.url"
                  type="url"
                  required
                  placeholder="https://..."
                  class="flex-1 px-3 py-2 border border-slate-300 rounded-xl text-sm"
                />
                <button
                  type="submit"
                  class="px-3 py-2 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
                >
                  + Link
                </button>
              </form>
              <div
                v-for="lk in sections.online_profiles"
                :key="lk.id"
                class="p-2 rounded-xl border border-slate-200 flex justify-between text-xs"
              >
                <span
                  ><strong>{{ lk.platform }}</strong
                  >: {{ lk.url }}</span
                >
                <button
                  type="button"
                  @click="deleteSection('online-profiles', lk.id)"
                  class="text-red-600 hover:underline cursor-pointer"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>

          <!-- Languages & Location Preferences -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
              <h2 class="text-base font-bold text-slate-900">Languages Known</h2>
              <form @submit.prevent="addLanguage" class="space-y-2">
                <div class="flex gap-2">
                  <input
                    v-model="langForm.language_name"
                    type="text"
                    required
                    placeholder="Language (e.g. English, Hindi)"
                    class="flex-1 px-3 py-2 border border-slate-300 rounded-xl text-sm"
                  />
                  <select
                    v-model="langForm.proficiency"
                    class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
                  >
                    <option value="Fluent">Fluent</option>
                    <option value="Native">Native</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Basic">Basic</option>
                  </select>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-700">
                  <label class="flex items-center gap-1"
                    ><input v-model="langForm.can_read" type="checkbox" /> Read</label
                  >
                  <label class="flex items-center gap-1"
                    ><input v-model="langForm.can_write" type="checkbox" /> Write</label
                  >
                  <label class="flex items-center gap-1"
                    ><input v-model="langForm.can_speak" type="checkbox" /> Speak</label
                  >
                  <button
                    type="submit"
                    class="ml-auto px-3 py-1.5 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
                  >
                    + Add Language
                  </button>
                </div>
              </form>
              <div
                v-for="lg in sections.languages"
                :key="lg.id"
                class="p-2.5 rounded-xl border border-slate-200 flex justify-between text-xs"
              >
                <span
                  ><strong>{{ lg.language_name }}</strong> ({{ lg.proficiency || 'Fluent' }})</span
                >
                <button
                  type="button"
                  @click="deleteSection('languages', lg.id)"
                  class="text-red-600 hover:underline cursor-pointer"
                >
                  Remove
                </button>
              </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
              <h2 class="text-base font-bold text-slate-900">Preferred Work Locations</h2>
              <form @submit.prevent="addLocationPref" class="flex gap-2">
                <input
                  v-model="locPrefForm.city_name"
                  type="text"
                  required
                  placeholder="Preferred City (e.g. Bengaluru, Remote)"
                  class="flex-1 px-3 py-2 border border-slate-300 rounded-xl text-sm"
                />
                <button
                  type="submit"
                  class="px-4 py-2 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
                >
                  + Add City
                </button>
              </form>
              <div
                v-for="lp in sections.location_preferences"
                :key="lp.id"
                class="p-2.5 rounded-xl border border-slate-200 flex justify-between text-xs"
              >
                <span
                  ><strong>{{ lp.city_name }}</strong></span
                >
                <button
                  type="button"
                  @click="deleteSection('location-preferences', lp.id)"
                  class="text-red-600 hover:underline cursor-pointer"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Tab 4: Public @Profile & Privacy -->
        <form
          v-if="activeTab === 'public'"
          @submit.prevent="savePublicSettings"
          class="bg-white rounded-2xl border border-slate-200 p-6 md:p-8 shadow-xs space-y-5"
        >
          <h2 class="text-lg font-bold text-slate-900">
            Public Candidate Portfolio (`/@username`)
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1"
                >Public Handle Slug (lowercase, hyphens)</label
              >
              <div class="flex items-center">
                <span
                  class="px-3 py-2 bg-slate-100 border border-r-0 border-slate-300 rounded-l-xl text-sm text-slate-500"
                  >/@</span
                >
                <input
                  v-model="publicForm.public_slug"
                  type="text"
                  pattern="[a-z0-9-]+"
                  required
                  class="w-full px-3 py-2 border border-slate-300 rounded-r-xl text-sm"
                />
              </div>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Visibility Mode</label>
              <select
                v-model="publicForm.profile_visibility"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
              >
                <option value="public">Public (Visible to Visitors & Recruiters)</option>
                <option value="private">Private (Contact Masked / Request-to-Contact)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Portfolio Layout</label>
              <select
                v-model="publicForm.public_layout"
                class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
              >
                <option value="classic">Classic Editorial</option>
                <option value="modern">Modern Gradient</option>
                <option value="minimal">Minimalist Clean</option>
                <option value="creative">Creative Accent</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-sm text-slate-700">
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="publicForm.is_public_profile"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>Enable public URL at /@{{ publicForm.public_slug }}</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="publicForm.public_privacy_settings.show_email"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>Show email address publicly</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="publicForm.public_privacy_settings.show_phone"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>Show mobile number publicly</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="publicForm.public_privacy_settings.show_resume_download"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>Allow direct resume PDF download on public page</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer sm:col-span-2">
              <input
                v-model="publicForm.share_profile_consent"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span
                >Opt in to share anonymized skills/headline with verified partner employers (PII
                hidden until approved)</span
              >
            </label>
          </div>

          <div v-if="sharedRequests.length > 0" class="pt-4 border-t border-slate-200 space-y-2">
            <h3 class="text-sm font-bold text-slate-900">
              Partner Employer Contact Access Requests
            </h3>
            <div
              v-for="sr in sharedRequests"
              :key="sr.id"
              class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs"
            >
              <div>
                <strong>{{ sr.requesting_company?.name }}</strong>
                <span v-if="sr.requesting_employer?.company_name">
                  ({{ sr.requesting_employer.company_name }})</span
                >
                <p v-if="sr.message" class="text-slate-600 mt-0.5">{{ sr.message }}</p>
              </div>
              <div class="flex items-center gap-2">
                <span
                  v-if="sr.status !== 'pending'"
                  class="px-2 py-0.5 rounded-full font-semibold capitalize"
                  :class="
                    sr.status === 'approved'
                      ? 'bg-emerald-50 text-emerald-700'
                      : 'bg-slate-200 text-slate-700'
                  "
                  >{{ sr.status }}</span
                >
                <template v-else>
                  <button
                    type="button"
                    @click="respondShared(sr.id, 'approved')"
                    class="px-3 py-1 bg-emerald-600 text-white rounded-lg font-semibold cursor-pointer"
                  >
                    Approve Contact
                  </button>
                  <button
                    type="button"
                    @click="respondShared(sr.id, 'declined')"
                    class="px-3 py-1 bg-slate-200 text-slate-700 rounded-lg font-semibold cursor-pointer"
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
              class="px-6 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm cursor-pointer"
            >
              Save Public Profile Settings
            </button>
            <NuxtLink
              v-if="publicForm.is_public_profile && publicForm.public_slug"
              :to="`/@${publicForm.public_slug}`"
              class="px-5 py-2.5 bg-white border border-slate-300 text-slate-700 font-semibold rounded-xl text-sm"
            >
              Open Live /@{{ publicForm.public_slug }} →
            </NuxtLink>
          </div>
        </form>

        <!-- Cross-Company Resume Network Privacy & Consent -->
        <div class="pt-6 border-t border-slate-200 space-y-4">
          <div>
            <h3 class="text-base font-bold text-slate-900">
              Resume Discovery &amp; Network Consent
            </h3>
            <p class="text-xs text-slate-500">
              Control whether partner companies in the Talent Network can discover your skills and
              unlock your resume.
            </p>
          </div>
          <div class="grid gap-4 md:grid-cols-2 text-sm text-slate-700">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1"
                >Network Privacy Mode</label
              >
              <select
                v-model="privacyForm.privacy_mode"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
              >
                <option value="private">Private (Do Not Share Externally)</option>
                <option value="network_discoverable">
                  Network Discoverable (Masked Until Unlocked)
                </option>
                <option value="contact_restricted">Contact Restricted (Skills Only)</option>
                <option value="network_allowed">Network Access Allowed</option>
              </select>
            </div>
            <div class="flex items-center pt-5">
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  v-model="privacyForm.sharing_consent"
                  type="checkbox"
                  class="rounded border-slate-300 text-primary-600"
                />
                <span>Grant Talent Network Sharing Consent</span>
              </label>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm text-slate-700">
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="privacyForm.allow_email_reveal"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>Allow unlocked employers to view email</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="privacyForm.allow_mobile_reveal"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>Allow unlocked employers to view mobile number</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="privacyForm.allow_resume_download"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>Allow unlocked employers to download resume</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="privacyForm.allow_source_company_visibility"
                type="checkbox"
                class="rounded border-slate-300 text-primary-600"
              />
              <span>Allow showing my originating consultancy name</span>
            </label>
          </div>
          <div>
            <button
              type="button"
              :disabled="saving"
              @click="savePrivacySettings"
              class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl text-sm cursor-pointer"
            >
              Save Privacy Consent
            </button>
          </div>
        </div>
      </div>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token, switchProfile } = useEmployeeAuth();

definePageMeta({
  layout: false,
  middleware: ['employee-auth'],
});

const activeTab = ref<'basic' | 'resume' | 'sections' | 'public'>('basic');
const tabs = [
  { key: 'basic', label: '1. Basic Details & Summary' },
  { key: 'resume', label: '2. Resume Upload & Auto-Parse' },
  { key: 'sections', label: '3. Skills, Experience & Education' },
  { key: 'public', label: '4. Public @URL & Privacy' },
] as const;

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

const privacyForm = reactive({
  sharing_consent: true,
  privacy_mode: 'network_allowed',
  allow_email_reveal: true,
  allow_mobile_reveal: true,
  allow_resume_download: true,
  allow_source_company_visibility: true,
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

  privacyForm.sharing_consent = prof.sharing_consent !== false;
  privacyForm.privacy_mode = prof.privacy_mode || 'network_allowed';
  privacyForm.allow_email_reveal = prof.allow_email_reveal !== false;
  privacyForm.allow_mobile_reveal = prof.allow_mobile_reveal !== false;
  privacyForm.allow_resume_download = prof.allow_resume_download !== false;
  privacyForm.allow_source_company_visibility = prof.allow_source_company_visibility !== false;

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
  const [res, srRes] = await Promise.all([
    portalFetch<any>('/api/employee/profile', { token: token.value }),
    portalFetch<any>('/api/employee/shared-requests', { token: token.value }).catch(() => ({
      data: [],
    })),
  ]);
  await hydrateState(res?.data || {});
  sharedRequests.value = srRes?.data || [];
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
  try {
    const res = await portalFetch<any>('/api/employee/profile/privacy', {
      method: 'PUT',
      token: token.value,
      body: { ...privacyForm },
    });
    await hydrateState(res?.data || {});
    statusMsg.value = res?.message || 'Privacy consent settings updated.';
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to save privacy consent settings.';
  } finally {
    saving.value = false;
  }
};

const handleResumeUpload = async (event: Event) => {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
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
