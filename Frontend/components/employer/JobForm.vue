<template>
  <form class="space-y-6" @submit.prevent="submitForm">
    <ThemeAlertBanner variant="error" :message="errorMessage" />

    <!-- Top Flotta Action Header -->
    <div
      class="p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3"
      :class="cardClass"
      :style="cardSurfaceStyle"
    >
      <div class="min-w-0">
        <h2 class="text-base sm:text-lg truncate" :class="profile.headingClass">
          {{ form.title || 'New Job Requisition' }}
        </h2>
        <p class="text-xs truncate" :class="profile.mutedTextClass">
          {{ form.display_company_name || 'Your Organization' }} &bull;
          {{ formatLabel(form.engagement_model) }}
        </p>
      </div>
      <div class="flex items-center gap-2.5 shrink-0">
        <NuxtLink
          to="/employer/jobs"
          class="px-4 py-2 text-xs sm:text-sm"
          :class="profile.outlineBtnClass"
        >
          Cancel
        </NuxtLink>
        <button
          type="submit"
          :disabled="submitting"
          class="px-5 py-2 text-xs sm:text-sm disabled:opacity-60"
          :class="buttonClass"
        >
          {{ submitting ? 'Saving Job...' : submitLabel || 'Publish Job Posting' }}
        </button>
      </div>
    </div>

    <!-- Two-Zone Flotta Layout -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
      <div class="xl:col-span-8 space-y-6">
        <!-- Section 1: Core Info -->
        <div class="p-6 space-y-4" :class="cardClass" :style="cardSurfaceStyle">
          <h3 class="text-base border-b pb-3" :class="[profile.headingClass, profile.dividerClass]">
            1. Core Role &amp; Engagement Model
          </h3>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass"
                >Job Title *</label
              >
              <input
                v-model="form.title"
                type="text"
                required
                placeholder="e.g. Senior Laravel & Vue Developer"
                class="w-full px-4 py-2.5 text-sm"
                :class="inputClass"
              />
            </div>
            <div>
              <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                Display Company Name *
              </label>
              <input
                v-model="form.display_company_name"
                type="text"
                required
                class="w-full px-4 py-2.5 text-sm"
                :class="inputClass"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Master Job Title</label
              >
              <select
                v-model="form.job_title_id"
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
              >
                <option :value="null">Custom / Other</option>
                <option v-for="jt in meta.job_titles || []" :key="jt.id" :value="jt.id">
                  {{ jt.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Employment Type *</label
              >
              <select
                v-model="form.employment_type"
                required
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
              >
                <option v-for="et in meta.employment_types || []" :key="et" :value="et">
                  {{ formatLabel(et) }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Work Mode *</label
              >
              <select
                v-model="form.work_mode"
                required
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
              >
                <option v-for="wm in meta.work_modes || []" :key="wm" :value="wm">
                  {{ formatLabel(wm) }}
                </option>
              </select>
            </div>
          </div>

          <div class="pt-3 border-t space-y-3" :class="profile.dividerClass">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                  Recruitment Engagement Model
                </label>
                <select
                  v-model="form.engagement_model"
                  class="w-full px-3 py-2.5 text-sm"
                  :class="selectClass"
                >
                  <option value="self_managed">Model 1: Self-Managed Job</option>
                  <option value="company_assisted">Model 2: Company-Assisted Recruitment</option>
                  <option value="fixed_interview_package">
                    Model 3: Fixed-Payment Interview Package
                  </option>
                  <option value="fixed_hiring_package">
                    Model 4: Fixed-Payment Hiring Package
                  </option>
                  <option value="success_fee">Model 5: Success-Fee Recruitment</option>
                  <option value="referral_campaign">Model 6: Referral Campaign</option>
                </select>
              </div>
              <div
                v-if="
                  form.engagement_model === 'fixed_interview_package' ||
                  form.engagement_model === 'fixed_hiring_package'
                "
              >
                <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                  Included Interviews Cap
                </label>
                <input
                  v-model.number="form.max_interviews"
                  type="number"
                  min="1"
                  placeholder="10 or 20"
                  class="w-full px-3 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
              <div v-if="form.engagement_model === 'success_fee'">
                <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                  Success Fee % (Annual CTC)
                </label>
                <input
                  v-model.number="form.success_fee_percentage"
                  type="number"
                  step="0.01"
                  min="0"
                  max="100"
                  placeholder="8.33"
                  class="w-full px-3 py-2.5 text-sm"
                  :class="inputClass"
                />
              </div>
              <div v-if="form.engagement_model === 'referral_campaign'">
                <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                  Campaign Budget &amp; Reward/Hire
                </label>
                <div class="grid grid-cols-2 gap-2">
                  <input
                    v-model.number="form.campaign_budget"
                    type="number"
                    min="0"
                    placeholder="Budget"
                    class="w-full px-3 py-2 text-sm"
                    :class="inputClass"
                  />
                  <input
                    v-model.number="form.reward_per_hire"
                    type="number"
                    min="0"
                    placeholder="Reward/Hire"
                    class="w-full px-3 py-2 text-sm"
                    :class="inputClass"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 2: Location -->
        <div class="p-6 space-y-4" :class="cardClass" :style="cardSurfaceStyle">
          <h3 class="text-base border-b pb-3" :class="[profile.headingClass, profile.dividerClass]">
            2. Work Location
          </h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                Country
              </label>
              <select
                v-model="form.country_id"
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
                @change="onCountryChange"
              >
                <option :value="null">Country</option>
                <option v-for="c in meta.countries || []" :key="c.id" :value="c.id">
                  {{ c.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >State</label
              >
              <select
                v-model="form.state_id"
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
                @change="onStateChange"
              >
                <option :value="null">State</option>
                <option v-for="s in states" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >District</label
              >
              <select
                v-model="form.district_id"
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
                @change="onDistrictChange"
              >
                <option :value="null">District</option>
                <option v-for="d in districts" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >City</label
              >
              <select
                v-model="form.city_id"
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
              >
                <option :value="null">City</option>
                <option v-for="ct in cities" :key="ct.id" :value="ct.id">{{ ct.name }}</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
              Locality / City Text
            </label>
            <input
              v-model="form.location_text"
              type="text"
              placeholder="e.g. Koramangala, Bengaluru (or Remote)"
              class="w-full px-4 py-2.5 text-sm"
              :class="inputClass"
            />
          </div>
        </div>

        <!-- Section 3: Experience, Salary & Benefits -->
        <div class="p-6 space-y-4" :class="cardClass" :style="cardSurfaceStyle">
          <h3 class="text-base border-b pb-3" :class="[profile.headingClass, profile.dividerClass]">
            3. Experience, Compensation &amp; Perks
          </h3>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Min Exp (Yrs)</label
              >
              <input
                v-model.number="form.exp_min_years"
                type="number"
                min="0"
                max="40"
                class="w-full px-3 py-2 text-sm"
                :class="inputClass"
              />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Max Exp (Yrs)</label
              >
              <input
                v-model.number="form.exp_max_years"
                type="number"
                min="0"
                max="40"
                class="w-full px-3 py-2 text-sm"
                :class="inputClass"
              />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Salary Basis</label
              >
              <select
                v-model="form.salary_type"
                class="w-full px-3 py-2 text-sm"
                :class="selectClass"
              >
                <option v-for="st in meta.salary_types || []" :key="st" :value="st">
                  {{ formatLabel(st) }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Currency</label
              >
              <input
                v-model="form.currency"
                type="text"
                maxlength="3"
                class="w-full px-3 py-2 text-sm uppercase"
                :class="inputClass"
              />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Salary Min</label
              >
              <input
                v-model.number="form.salary_min"
                type="number"
                min="0"
                class="w-full px-3 py-2 text-sm"
                :class="inputClass"
              />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Salary Max</label
              >
              <input
                v-model.number="form.salary_max"
                type="number"
                min="0"
                class="w-full px-3 py-2 text-sm"
                :class="inputClass"
              />
            </div>
          </div>

          <label
            class="inline-flex items-center gap-2 text-sm cursor-pointer"
            :class="profile.bodyTextClass"
          >
            <input v-model="form.hide_salary" type="checkbox" :class="profile.checkboxClass" />
            <span>Hide salary range from candidates</span>
          </label>

          <div>
            <label class="block text-xs font-bold mb-2" :class="profile.bodyTextClass"
              >Additional Benefits</label
            >
            <div class="flex flex-wrap gap-2">
              <label
                v-for="(label, key) in meta.benefits_options || {}"
                :key="key"
                class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-medium cursor-pointer border"
                :class="
                  form.benefits.includes(String(key))
                    ? profile.tabActiveClass
                    : profile.subPanelClass
                "
              >
                <input
                  v-model="form.benefits"
                  :value="String(key)"
                  type="checkbox"
                  :class="profile.checkboxClass"
                />
                <span>{{ label }}</span>
              </label>
            </div>
          </div>
        </div>

        <!-- Section 4: Qualifications, Role & Skills -->
        <div class="p-6 space-y-4" :class="cardClass" :style="cardSurfaceStyle">
          <h3 class="text-base border-b pb-3" :class="[profile.headingClass, profile.dividerClass]">
            4. Category, Qualifications &amp; Skills
          </h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Industry</label
              >
              <ThemeSearchableSelect
                v-model="form.industry_id"
                :options="meta.industries || []"
                placeholder="Search & select industry..."
                empty-label="Any Industry"
                :empty-value="null"
                :select-class="`w-full px-3 py-2 text-sm ${selectClass}`"
              />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Department</label
              >
              <select
                v-model="form.department_id"
                class="w-full px-3 py-2 text-sm"
                :class="selectClass"
              >
                <option :value="null">Any Department</option>
                <option v-for="d in meta.departments || []" :key="d.id" :value="d.id">
                  {{ d.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Job Role</label
              >
              <select
                v-model="form.job_role_id"
                class="w-full px-3 py-2 text-sm"
                :class="selectClass"
              >
                <option :value="null">Select Role</option>
                <option v-for="jr in meta.job_roles || []" :key="jr.id" :value="jr.id">
                  {{ jr.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Min Qualification</label
              >
              <select
                v-model="form.qualification_id"
                class="w-full px-3 py-2 text-sm"
                :class="selectClass"
              >
                <option :value="null">Any Qualification</option>
                <option v-for="ed in meta.educations || []" :key="ed.id" :value="ed.id">
                  {{ ed.name }}
                </option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold mb-1.5" :class="profile.bodyTextClass"
                >Required Skills</label
              >
              <div
                class="max-h-40 overflow-y-auto p-3 flex flex-wrap gap-2"
                :class="profile.subPanelClass"
              >
                <label
                  v-for="sk in meta.skills || []"
                  :key="sk.id"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs cursor-pointer border"
                  :class="
                    form.skill_ids.includes(sk.id)
                      ? profile.tabActiveClass
                      : profile.tabInactiveClass
                  "
                >
                  <input
                    v-model="form.skill_ids"
                    :value="sk.id"
                    type="checkbox"
                    :class="profile.checkboxClass"
                  />
                  <span>{{ sk.name }}</span>
                </label>
              </div>
            </div>

            <div>
              <label class="block text-xs font-bold mb-1.5" :class="profile.bodyTextClass">
                Spoken Languages (Optional)
              </label>
              <div
                class="max-h-40 overflow-y-auto p-3 flex flex-wrap gap-2"
                :class="profile.subPanelClass"
              >
                <label
                  v-for="lg in meta.languages || []"
                  :key="lg.id"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs cursor-pointer border"
                  :class="
                    form.language_ids.includes(lg.id)
                      ? profile.tabActiveClass
                      : profile.tabInactiveClass
                  "
                >
                  <input
                    v-model="form.language_ids"
                    :value="lg.id"
                    type="checkbox"
                    :class="profile.checkboxClass"
                  />
                  <span>{{ lg.name }}</span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 5: Description, Direct Call & Screening Questions -->
        <div class="p-6 space-y-5" :class="cardClass" :style="cardSurfaceStyle">
          <h3 class="text-base border-b pb-3" :class="[profile.headingClass, profile.dividerClass]">
            5. Job Description, Direct Call &amp; Screening
          </h3>

          <div>
            <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass"
              >Job Description *</label
            >
            <textarea
              v-model="form.description"
              rows="5"
              required
              placeholder="Describe the role, impact, and tech stack..."
              class="w-full px-4 py-3 text-sm"
              :class="textareaClass"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                Key Responsibilities
              </label>
              <textarea
                v-model="form.responsibilities"
                rows="4"
                class="w-full px-4 py-3 text-sm"
                :class="textareaClass"
              />
            </div>
            <div class="space-y-3">
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Eligibility Criteria
                </label>
                <textarea
                  v-model="form.eligibility"
                  rows="2"
                  class="w-full px-4 py-2 text-sm"
                  :class="textareaClass"
                />
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Tags (comma separated)
                </label>
                <input
                  v-model="form.tags_input"
                  type="text"
                  placeholder="Urgent, Immediate Joiner, Backend"
                  class="w-full px-4 py-2 text-sm"
                  :class="inputClass"
                />
              </div>
            </div>
          </div>

          <!-- Direct Call Timings -->
          <div class="p-4 space-y-3" :class="profile.subPanelClass">
            <label
              class="inline-flex items-center gap-2 text-sm font-semibold cursor-pointer"
              :class="profile.headingClass"
            >
              <input
                v-model="form.allow_direct_call"
                type="checkbox"
                :class="profile.checkboxClass"
              />
              <span>Allow candidates to call recruiter directly?</span>
            </label>
            <div v-if="form.allow_direct_call" class="grid grid-cols-1 md:grid-cols-3 gap-3">
              <input
                v-model="form.recruiter_name"
                type="text"
                required
                placeholder="Recruiter Name *"
                class="px-3 py-2 text-sm"
                :class="inputClass"
              />
              <input
                v-model="form.recruiter_phone"
                type="tel"
                required
                placeholder="Recruiter Phone *"
                class="px-3 py-2 text-sm"
                :class="inputClass"
              />
              <input
                v-model="form.call_timing"
                type="text"
                required
                placeholder="10:00 AM - 6:00 PM (Mon-Sat) *"
                class="px-3 py-2 text-sm"
                :class="inputClass"
              />
            </div>
          </div>

          <!-- Screening Questions -->
          <div class="space-y-3">
            <div class="flex items-center justify-between">
              <h4 class="text-sm uppercase tracking-wider" :class="profile.headingClass">
                Candidate Screening Questions
              </h4>
              <button
                type="button"
                class="text-xs font-semibold hover:underline cursor-pointer"
                :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
                @click="addCustomQuestion"
              >
                + Add Custom Question
              </button>
            </div>
            <div
              v-for="(q, idx) in form.screening_questions"
              :key="idx"
              class="p-3 flex flex-wrap items-center gap-3"
              :class="profile.subPanelClass"
            >
              <input
                v-model="q.question_text"
                type="text"
                required
                class="flex-1 min-w-[220px] px-3 py-1.5 text-sm"
                :class="inputClass"
              />
              <label
                class="inline-flex items-center gap-1.5 text-xs font-medium cursor-pointer"
                :class="profile.bodyTextClass"
              >
                <input v-model="q.is_enabled" type="checkbox" :class="profile.checkboxClass" />
                <span>Enabled</span>
              </label>
              <label
                class="inline-flex items-center gap-1.5 text-xs font-medium cursor-pointer"
                :class="profile.bodyTextClass"
              >
                <input v-model="q.is_required" type="checkbox" :class="profile.checkboxClass" />
                <span>Required</span>
              </label>
            </div>
          </div>
        </div>
      </div>

      <!-- Publishing Sidebar (Left on Classic/Bold/Professional/Corporate, Right Elsewhere) -->
      <aside
        class="xl:col-span-4 space-y-5 xl:sticky xl:top-24"
        :class="
          ['classic', 'bold', 'professional', 'corporate-theme'].includes(profile.slug)
            ? 'xl:order-first'
            : ''
        "
      >
        <div class="p-6 space-y-4" :class="cardClass" :style="cardSurfaceStyle">
          <h3 class="text-base border-b pb-3" :class="[profile.headingClass, profile.dividerClass]">
            Publishing Settings
          </h3>

          <div>
            <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
              >Status</label
            >
            <select v-model="form.status" class="w-full px-3 py-2.5 text-sm" :class="selectClass">
              <option value="active">Active</option>
              <option value="draft">Draft</option>
              <option value="inactive">Paused / Inactive</option>
              <option value="closed">Closed</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
              >Visibility</label
            >
            <select
              v-model="form.visibility"
              class="w-full px-3 py-2.5 text-sm"
              :class="selectClass"
            >
              <option value="tenant_only">This Portal Only</option>
              <option value="shared_network">Shared Partner Network</option>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Posting Tier</label
              >
              <select
                v-model="form.posting_tier"
                class="w-full px-3 py-2.5 text-sm"
                :class="selectClass"
              >
                <option v-for="pt in meta.posting_tiers || []" :key="pt" :value="pt">
                  {{ formatLabel(pt) }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass"
                >Vacancies *</label
              >
              <input
                v-model.number="form.vacancies"
                type="number"
                min="1"
                required
                class="w-full px-3 py-2.5 text-sm"
                :class="inputClass"
              />
            </div>
          </div>

          <div class="p-4 space-y-2 text-xs" :class="profile.subPanelClass">
            <p class="font-bold uppercase tracking-wider" :class="profile.mutedTextClass">
              Requisition Summary
            </p>
            <p :class="profile.bodyTextClass">
              <strong>Mode:</strong> {{ formatLabel(form.employment_type) }} &bull;
              {{ formatLabel(form.work_mode) }}
            </p>
            <p :class="profile.bodyTextClass">
              <strong>Skills Selected:</strong> {{ form.skill_ids.length }}
            </p>
            <p :class="profile.bodyTextClass">
              <strong>Screening Prompts:</strong>
              {{ form.screening_questions.filter((q) => q.is_enabled).length }}
            </p>
          </div>

          <div class="space-y-2.5 pt-2">
            <button
              type="submit"
              :disabled="submitting"
              class="w-full py-3 text-sm disabled:opacity-60"
              :class="buttonClass"
            >
              {{ submitting ? 'Saving Job...' : submitLabel || 'Publish Job Posting' }}
            </button>
            <NuxtLink
              to="/employer/jobs"
              class="block w-full py-2.5 text-center text-sm"
              :class="profile.outlineBtnClass"
            >
              Cancel
            </NuxtLink>
          </div>
        </div>
      </aside>
    </div>
  </form>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeSearchableSelect from '~/components/ui/ThemeSearchableSelect.vue';
import { portalFetch } from '~/utils/api';

const {
  profile,
  cardClass,
  cardSurfaceStyle,
  inputClass,
  selectClass,
  textareaClass,
  buttonClass,
} = useResolvedSectionTheme('employer-dashboard');

const props = defineProps({
  meta: {
    type: Object,
    required: true,
  },
  initialJob: {
    type: Object,
    default: null,
  },
  submitting: {
    type: Boolean,
    default: false,
  },
  submitLabel: {
    type: String,
    default: 'Publish Job Posting',
  },
  errorMessage: {
    type: String,
    default: null,
  },
});

const emit = defineEmits(['submit']);

const states = ref<Array<{ id: number; name: string }>>([]);
const districts = ref<Array<{ id: number; name: string }>>([]);
const cities = ref<Array<{ id: number; name: string }>>([]);

const form = reactive({
  title: '',
  display_company_name: '',
  job_title_id: null as number | null,
  employment_type: 'full_time',
  work_mode: 'office',
  posting_tier: 'free',
  visibility: 'tenant_only',
  engagement_model: 'self_managed',
  max_interviews: null as number | null,
  success_fee_percentage: null as number | null,
  campaign_budget: null as number | null,
  reward_per_hire: null as number | null,
  vacancies: 1,
  status: 'active',
  country_id: null as number | null,
  state_id: null as number | null,
  district_id: null as number | null,
  city_id: null as number | null,
  location_text: '',
  exp_min_years: 0,
  exp_max_years: 5 as number | null,
  salary_type: 'annual',
  currency: 'INR',
  salary_min: null as number | null,
  salary_max: null as number | null,
  hide_salary: false,
  benefits: [] as string[],
  industry_id: null as number | null,
  department_id: null as number | null,
  job_role_id: null as number | null,
  qualification_id: null as number | null,
  skill_ids: [] as number[],
  language_ids: [] as number[],
  description: '',
  responsibilities: '',
  eligibility: '',
  tags_input: '',
  allow_direct_call: false,
  recruiter_name: '',
  recruiter_phone: '',
  call_timing: '',
  screening_questions: [] as Array<Record<string, any>>,
});

const loadMasterList = async (path: string) => {
  try {
    const res = await portalFetch<{ data?: Array<{ id: number; name: string }> }>(path);
    return Array.isArray(res?.data) ? res.data : [];
  } catch {
    return [];
  }
};

const hydrate = async () => {
  const j = props.initialJob;
  if (j) {
    form.title = j.title || '';
    form.display_company_name = j.display_company_name || '';
    form.job_title_id = j.job_title_id || null;
    form.employment_type = j.employment_type || 'full_time';
    form.work_mode = j.work_mode || 'office';
    form.posting_tier = j.posting_tier || 'free';
    form.visibility = j.visibility || 'tenant_only';
    form.engagement_model = j.engagement_model || 'self_managed';
    form.max_interviews = j.engagement?.interview_limit?.max_interviews ?? null;
    form.success_fee_percentage = j.engagement?.success_fee_percentage
      ? Number(j.engagement.success_fee_percentage)
      : null;
    form.campaign_budget = j.engagement?.campaign_budget?.total_budget
      ? Number(j.engagement.campaign_budget.total_budget)
      : null;
    form.reward_per_hire = j.engagement?.campaign_budget?.reward_per_hire
      ? Number(j.engagement.campaign_budget.reward_per_hire)
      : null;
    form.vacancies = j.vacancies || 1;
    form.status = j.status || 'active';
    form.country_id = j.country_id || null;
    form.state_id = j.state_id || null;
    form.district_id = j.district_id || null;
    form.city_id = j.city_id || null;
    form.location_text = j.location_text || '';
    form.exp_min_years = j.exp_min_years ?? 0;
    form.exp_max_years = j.exp_max_years ?? null;
    form.salary_type = j.salary_type || 'annual';
    form.currency = j.currency || 'INR';
    form.salary_min = j.salary_min ? Number(j.salary_min) : null;
    form.salary_max = j.salary_max ? Number(j.salary_max) : null;
    form.hide_salary = Boolean(j.hide_salary);
    form.benefits = Array.isArray(j.benefits) ? [...j.benefits] : [];
    form.industry_id = j.industry_id || null;
    form.department_id = j.department_id || null;
    form.job_role_id = j.job_role_id || null;
    form.qualification_id = j.qualification_id || null;
    form.skill_ids = Array.isArray(j.skills) ? j.skills.map((s: any) => s.id) : [];
    form.language_ids = Array.isArray(j.languages) ? j.languages.map((l: any) => l.id) : [];
    form.description = j.description || '';
    form.responsibilities = j.responsibilities || '';
    form.eligibility = j.eligibility || '';
    form.tags_input = Array.isArray(j.tags) ? j.tags.join(', ') : '';
    form.allow_direct_call = Boolean(j.allow_direct_call);
    form.recruiter_name = j.recruiter_name || '';
    form.recruiter_phone = j.recruiter_phone || '';
    form.call_timing = j.call_timing || '';
    form.screening_questions =
      Array.isArray(j.screening_questions) && j.screening_questions.length > 0
        ? j.screening_questions.map((q: any) => ({ ...q }))
        : (props.meta.standard_screening_questions || []).map((q: any) => ({ ...q }));

    if (form.country_id)
      states.value = await loadMasterList(`/api/master/states/country/${form.country_id}`);
    if (form.state_id)
      districts.value = await loadMasterList(`/api/master/districts/state/${form.state_id}`);
    if (form.district_id)
      cities.value = await loadMasterList(`/api/master/cities/district/${form.district_id}`);
  } else {
    form.display_company_name = props.meta.default_company_name || '';
    if (
      form.screening_questions.length === 0 &&
      Array.isArray(props.meta.standard_screening_questions)
    ) {
      form.screening_questions = props.meta.standard_screening_questions.map((q: any) => ({
        ...q,
      }));
    }
  }
};

watch(() => [props.initialJob, props.meta], hydrate, { immediate: true, deep: false });
onMounted(hydrate);

const onCountryChange = async () => {
  form.state_id = null;
  form.district_id = null;
  form.city_id = null;
  states.value = form.country_id
    ? await loadMasterList(`/api/master/states/country/${form.country_id}`)
    : [];
  districts.value = [];
  cities.value = [];
};

const onStateChange = async () => {
  form.district_id = null;
  form.city_id = null;
  districts.value = form.state_id
    ? await loadMasterList(`/api/master/districts/state/${form.state_id}`)
    : [];
  cities.value = form.state_id
    ? await loadMasterList(`/api/master/cities/state/${form.state_id}`)
    : [];
};

const onDistrictChange = async () => {
  form.city_id = null;
  cities.value = form.district_id
    ? await loadMasterList(`/api/master/cities/district/${form.district_id}`)
    : [];
};

const addCustomQuestion = () => {
  form.screening_questions.push({
    question_key: `custom_${form.screening_questions.length + 1}`,
    question_text: '',
    answer_type: 'text',
    options: null,
    is_required: false,
    is_enabled: true,
  });
};

const formatLabel = (val: string) =>
  String(val || '')
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (c) => c.toUpperCase());

const submitForm = () => {
  emit('submit', { ...form });
};
</script>
