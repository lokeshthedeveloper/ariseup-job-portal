<template>
  <NuxtLayout name="theme">
    <component :is="dashboardLayout" :company="employee?.company" :employee="employee">
      <!-- =================================================================
           1. CLASSIC (Editorial Folio: Left Vertical KPIs + Identity | Right Chart + Workspace)
           ================================================================= -->
      <template v-if="themeSlug === 'classic'">
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
          <div v-if="showStats || showIdentityCard" class="xl:col-span-4 space-y-5">
            <ThemeStatsGrid v-if="showStats" :items="statCards" columns="1" />
            <EmployeeWorkspaceCards
              v-if="showIdentityCard"
              mode="identity"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              @logout="handleLogout"
            />
          </div>
          <div
            class="space-y-6 min-w-0"
            :class="showStats || showIdentityCard ? 'xl:col-span-8' : 'xl:col-span-12'"
          >
            <div
              v-if="showTrendChart || showWorkModeChart"
              class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch"
            >
              <div
                v-if="showTrendChart"
                :class="showWorkModeChart ? 'lg:col-span-7' : 'lg:col-span-12'"
              >
                <ThemeTrendChart
                  kicker="Activity Ledger"
                  title="Application & Saved Job Velocity"
                  primary-label="Applied"
                  secondary-label="Saved"
                  :series="activitySeries"
                  mode="editorial-line"
                  theme-slug="classic"
                />
              </div>
              <div
                v-if="showWorkModeChart"
                :class="showTrendChart ? 'lg:col-span-5' : 'lg:col-span-12'"
              >
                <ThemeDonutChart
                  kicker="Portal Market"
                  title="Job Mode Share"
                  variant="bars"
                  unit-label="jobs"
                  :segments="workModeDemand"
                  theme-slug="classic"
                />
              </div>
            </div>
            <EmployeeWorkspaceCards
              v-if="showWorkspaceSection"
              mode="workspace"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              :company-name="portalInfo?.companyName"
              :my-applications="myApplications"
              :recommended-jobs-list="recommendedJobsList"
              :show-applications="showApplications"
              :show-recommended-jobs="showRecommendedJobs"
              @respond-interview="respondInterview"
              @respond-offer="respondOffer"
              @download-interview-ics="downloadInterviewIcs"
              @download-offer-pdf="downloadOfferPdf"
            />
            <div
              v-if="showPipelineFunnel || showInterviews"
              class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start"
            >
              <ThemePipelineWidget
                v-if="showPipelineFunnel"
                title="Application Stages"
                :stages="stageBreakdown"
                view-all-to="/employee/profile"
                theme-slug="classic"
              />
              <ThemeScheduleTimeline
                v-if="showInterviews"
                title="Upcoming Interviews"
                :interviews="upcomingInterviews"
                cta-to="/chat"
                cta-label="Open Chat"
                theme-slug="classic"
              />
            </div>
          </div>
        </div>
      </template>

      <!-- =================================================================
           2. MODERN (HirePrice Analytics: KPI Row -> Trend Chart + Market Bars BEFORE Workspace)
           ================================================================= -->
      <template v-else-if="themeSlug === 'modern'">
        <ThemeStatsGrid
          v-if="showStats"
          :items="statCards"
          columns="4"
          :compact="statsLayout === 'compact_strip'"
        />

        <div
          v-if="showTrendChart || showWorkModeChart || showToolkitCard"
          class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start"
        >
          <div
            v-if="showTrendChart"
            class="space-y-5 min-w-0"
            :class="showWorkModeChart || showToolkitCard ? 'xl:col-span-8' : 'xl:col-span-12'"
          >
            <ThemeTrendChart
              kicker="Search Momentum"
              title="7-Day Application & Shortlist Curve"
              primary-label="Applications"
              secondary-label="Saved Roles"
              :series="activitySeries"
              mode="smooth-area"
              theme-slug="modern"
            />
          </div>
          <div
            v-if="showWorkModeChart || showToolkitCard"
            class="space-y-5"
            :class="showTrendChart ? 'xl:col-span-4' : 'xl:col-span-12'"
          >
            <ThemeDonutChart
              v-if="showWorkModeChart"
              kicker="Market Mix"
              title="Open Role Formats"
              variant="bars"
              unit-label="jobs"
              :segments="workModeDemand"
              theme-slug="modern"
            />
            <EmployeeWorkspaceCards
              v-if="showToolkitCard"
              mode="toolkit"
              :dashboard-stats="dashboardStats"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
          <div
            v-if="showWorkspaceSection"
            class="min-w-0"
            :class="showInterviews || showIdentityCard ? 'xl:col-span-8' : 'xl:col-span-12'"
          >
            <EmployeeWorkspaceCards
              mode="workspace"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              :company-name="portalInfo?.companyName"
              :my-applications="myApplications"
              :recommended-jobs-list="recommendedJobsList"
              :show-applications="showApplications"
              :show-recommended-jobs="showRecommendedJobs"
              @respond-interview="respondInterview"
              @respond-offer="respondOffer"
              @download-interview-ics="downloadInterviewIcs"
              @download-offer-pdf="downloadOfferPdf"
            />
          </div>
          <div
            v-if="showInterviews || showIdentityCard"
            class="space-y-5"
            :class="showWorkspaceSection ? 'xl:col-span-4' : 'xl:col-span-12'"
          >
            <ThemeScheduleTimeline
              v-if="showInterviews"
              title="Upcoming Interviews"
              :interviews="upcomingInterviews"
              cta-to="/chat"
              cta-label="Messages"
              theme-slug="modern"
            />
            <EmployeeWorkspaceCards
              v-if="showIdentityCard"
              mode="identity"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              @logout="handleLogout"
            />
          </div>
        </div>
      </template>

      <!-- =================================================================
           3. LIGHT THEME (Pillio Frosted Mosaic: Spotlight+Stripes | Calendar | Identity -> Workspace)
           ================================================================= -->
      <template v-else-if="themeSlug === 'light-theme'">
        <ThemeStatsGrid
          v-if="showStats"
          :items="statCards"
          columns="4"
          :compact="statsLayout === 'compact_strip'"
        />

        <div
          v-if="
            showToolkitCard ||
            showTrendChart ||
            showInterviews ||
            showWorkModeChart ||
            showPipelineFunnel ||
            showIdentityCard
          "
          class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start"
        >
          <div v-if="showToolkitCard || showTrendChart" class="lg:col-span-5 space-y-5">
            <EmployeeWorkspaceCards
              v-if="showToolkitCard"
              mode="toolkit"
              :dashboard-stats="dashboardStats"
            />
            <ThemeTrendChart
              v-if="showTrendChart"
              kicker="Weekly Streak"
              title="Daily Job Search Activity"
              primary-label="Applied"
              secondary-label="Saved"
              :series="activitySeries"
              mode="striped-columns"
              theme-slug="light-theme"
            />
          </div>
          <div v-if="showInterviews || showWorkModeChart" class="lg:col-span-4 space-y-5">
            <ThemeScheduleTimeline
              v-if="showInterviews"
              title="Interview Calendar"
              subtitle="Scheduled interviews & invitations"
              :interviews="upcomingInterviews"
              cta-to="/chat"
              cta-label="Chat"
              mode="calendar-strip"
              theme-slug="light-theme"
            />
            <ThemeDonutChart
              v-if="showWorkModeChart"
              title="Portal Work Modes"
              variant="ring"
              unit-label="jobs"
              center-label="Matches"
              :center-value="dashboardStats?.recommendedJobs || 0"
              :segments="workModeDemand"
              theme-slug="light-theme"
            />
          </div>
          <div v-if="showPipelineFunnel || showIdentityCard" class="lg:col-span-3 space-y-5">
            <ThemePipelineWidget
              v-if="showPipelineFunnel"
              title="My Stage Status"
              :stages="stageBreakdown"
              view-all-to="/jobs"
              theme-slug="light-theme"
            />
            <EmployeeWorkspaceCards
              v-if="showIdentityCard"
              mode="identity"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              @logout="handleLogout"
            />
          </div>
        </div>

        <EmployeeWorkspaceCards
          v-if="showWorkspaceSection"
          mode="workspace"
          :employee="employee"
          :dashboard-stats="dashboardStats"
          :company-name="portalInfo?.companyName"
          :my-applications="myApplications"
          :recommended-jobs-list="recommendedJobsList"
          :show-applications="showApplications"
          :show-recommended-jobs="showRecommendedJobs"
          @respond-interview="respondInterview"
          @respond-offer="respondOffer"
          @download-interview-ics="downloadInterviewIcs"
          @download-offer-pdf="downloadOfferPdf"
        />
      </template>

      <!-- =================================================================
           4. CREATIVE (Prodify Studio: Greeting Banner + Stage Accordion Left + 2x2 KPIs & Calendar Right)
           ================================================================= -->
      <template v-else-if="themeSlug === 'creative'">
        <section
          class="rounded-[2rem] border-2 border-primary-100 bg-white p-6 shadow-md flex flex-col lg:flex-row lg:items-center justify-between gap-4"
        >
          <div>
            <p class="text-xs font-semibold text-slate-500">{{ todayLabel }}</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-950 mt-0.5">
              Hello, {{ employee?.fullname || 'Candidate' }}
              <span
                class="block sm:inline bg-gradient-to-r from-primary-600 to-secondary-500 bg-clip-text text-transparent"
              >
                &mdash; track your next opportunity
              </span>
            </h2>
          </div>
          <div class="flex flex-wrap gap-2">
            <NuxtLink
              to="/jobs"
              class="px-4 py-2 text-xs font-bold rounded-full bg-gradient-to-r from-primary-600 to-secondary-600 text-white shadow-sm"
            >
              Explore Jobs
            </NuxtLink>
            <NuxtLink
              to="/employee/resume-builder"
              class="px-4 py-2 text-xs font-bold rounded-full border-2 border-primary-100 bg-primary-50/60 text-primary-700"
            >
              Resume Builder
            </NuxtLink>
            <NuxtLink
              to="/employee/profile"
              class="px-4 py-2 text-xs font-bold rounded-full border-2 border-slate-200 bg-white text-slate-700"
            >
              Edit Profile
            </NuxtLink>
          </div>
        </section>

        <div
          v-if="showPipelineFunnel || showTrendChart || showStats || showInterviews"
          class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start"
        >
          <div
            v-if="showPipelineFunnel || showTrendChart"
            class="space-y-5 min-w-0"
            :class="showStats || showInterviews ? 'xl:col-span-7' : 'xl:col-span-12'"
          >
            <ThemePipelineWidget
              v-if="showPipelineFunnel"
              kicker="Application Stages"
              title="Progress Tracker"
              :stages="stageBreakdown"
              view-all-to="/jobs"
              mode="accordion"
              theme-slug="creative"
            />
            <ThemeTrendChart
              v-if="showTrendChart"
              kicker="Career Pulse"
              title="Weekly Applications & Saved Roles"
              primary-label="Applications"
              secondary-label="Saved"
              :series="activitySeries"
              mode="smooth-area"
              theme-slug="creative"
            />
          </div>
          <div
            v-if="showStats || showInterviews"
            class="space-y-5"
            :class="showPipelineFunnel || showTrendChart ? 'xl:col-span-5' : 'xl:col-span-12'"
          >
            <ThemeStatsGrid v-if="showStats" :items="statCards" columns="2" />
            <ThemeScheduleTimeline
              v-if="showInterviews"
              title="Interview Schedule"
              :interviews="upcomingInterviews"
              cta-to="/chat"
              cta-label="Open Chat"
              mode="calendar-strip"
              theme-slug="creative"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
          <div
            v-if="showWorkspaceSection"
            class="min-w-0"
            :class="showIdentityCard || showWorkModeChart ? 'xl:col-span-8' : 'xl:col-span-12'"
          >
            <EmployeeWorkspaceCards
              mode="workspace"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              :company-name="portalInfo?.companyName"
              :my-applications="myApplications"
              :recommended-jobs-list="recommendedJobsList"
              :show-applications="showApplications"
              :show-recommended-jobs="showRecommendedJobs"
              @respond-interview="respondInterview"
              @respond-offer="respondOffer"
              @download-interview-ics="downloadInterviewIcs"
              @download-offer-pdf="downloadOfferPdf"
            />
          </div>
          <div
            v-if="showIdentityCard || showWorkModeChart"
            class="space-y-5"
            :class="showWorkspaceSection ? 'xl:col-span-4' : 'xl:col-span-12'"
          >
            <ThemeDonutChart
              v-if="showWorkModeChart"
              title="Work Mode Share"
              variant="ring"
              unit-label="jobs"
              center-label="Open"
              :center-value="dashboardStats?.recommendedJobs || 0"
              :segments="workModeDemand"
              theme-slug="creative"
            />
            <EmployeeWorkspaceCards
              v-if="showIdentityCard"
              mode="identity"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              @logout="handleLogout"
            />
          </div>
        </div>
      </template>

      <!-- =================================================================
           5. DARK THEME (Obsidian Command: Telemetry Chart + 2x2 KPIs FIRST -> Ops & Workspace)
           ================================================================= -->
      <template v-else-if="themeSlug === 'dark-theme'">
        <div
          v-if="showTrendChart || showStats"
          class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch"
        >
          <div
            v-if="showTrendChart"
            class="min-w-0"
            :class="showStats ? 'xl:col-span-8' : 'xl:col-span-12'"
          >
            <ThemeTrendChart
              kicker="Candidate Telemetry"
              title="Weekly Application Velocity"
              primary-label="Applied"
              secondary-label="Saved"
              :series="activitySeries"
              mode="smooth-area"
              theme-slug="dark-theme"
            />
          </div>
          <div v-if="showStats" :class="showTrendChart ? 'xl:col-span-4' : 'xl:col-span-12'">
            <ThemeStatsGrid :items="statCards" columns="2" />
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
          <div
            v-if="showWorkspaceSection"
            class="min-w-0"
            :class="
              showWorkModeChart || showInterviews || showIdentityCard
                ? 'xl:col-span-8'
                : 'xl:col-span-12'
            "
          >
            <EmployeeWorkspaceCards
              mode="workspace"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              :company-name="portalInfo?.companyName"
              :my-applications="myApplications"
              :recommended-jobs-list="recommendedJobsList"
              :show-applications="showApplications"
              :show-recommended-jobs="showRecommendedJobs"
              @respond-interview="respondInterview"
              @respond-offer="respondOffer"
              @download-interview-ics="downloadInterviewIcs"
              @download-offer-pdf="downloadOfferPdf"
            />
          </div>
          <div
            v-if="showWorkModeChart || showInterviews || showIdentityCard"
            class="space-y-5"
            :class="showWorkspaceSection ? 'xl:col-span-4' : 'xl:col-span-12'"
          >
            <ThemeDonutChart
              v-if="showWorkModeChart"
              title="Open Role Formats"
              variant="ring"
              unit-label="jobs"
              center-label="Open"
              :center-value="dashboardStats?.recommendedJobs || 0"
              :segments="workModeDemand"
              theme-slug="dark-theme"
            />
            <ThemeScheduleTimeline
              v-if="showInterviews"
              title="Interviews"
              :interviews="upcomingInterviews"
              cta-to="/chat"
              cta-label="Chat"
              theme-slug="dark-theme"
            />
            <EmployeeWorkspaceCards
              v-if="showIdentityCard"
              mode="identity"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              @logout="handleLogout"
            />
          </div>
        </div>
      </template>

      <!-- =================================================================
           6. BOLD THEME (Brutalist Reversed: Toolkit + Bars Left | Workspace Right)
           ================================================================= -->
      <template v-else-if="themeSlug === 'bold'">
        <div
          v-if="showToolkitCard || showTrendChart"
          class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch"
        >
          <div v-if="showToolkitCard" :class="showTrendChart ? 'xl:col-span-5' : 'xl:col-span-12'">
            <EmployeeWorkspaceCards mode="toolkit" :dashboard-stats="dashboardStats" />
          </div>
          <div
            v-if="showTrendChart"
            class="min-w-0"
            :class="showToolkitCard ? 'xl:col-span-7' : 'xl:col-span-12'"
          >
            <ThemeTrendChart
              kicker="ACTIVITY BARS"
              title="7-DAY APPLICATIONS & SAVES"
              primary-label="APPLIED"
              secondary-label="SAVED"
              :series="activitySeries"
              mode="brutalist-bars"
              theme-slug="bold"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
          <div
            v-if="showStats || showPipelineFunnel || showIdentityCard"
            class="space-y-5"
            :class="showWorkspaceSection ? 'xl:col-span-4' : 'xl:col-span-12'"
          >
            <ThemeStatsGrid v-if="showStats" :items="statCards" columns="2" />
            <ThemePipelineWidget
              v-if="showPipelineFunnel"
              title="STAGE MATRIX"
              :stages="stageBreakdown"
              mode="matrix"
              view-all-to="/jobs"
              theme-slug="bold"
            />
            <EmployeeWorkspaceCards
              v-if="showIdentityCard"
              mode="identity"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              @logout="handleLogout"
            />
          </div>
          <div
            v-if="showWorkspaceSection"
            class="min-w-0"
            :class="
              showStats || showPipelineFunnel || showIdentityCard
                ? 'xl:col-span-8'
                : 'xl:col-span-12'
            "
          >
            <EmployeeWorkspaceCards
              mode="workspace"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              :company-name="portalInfo?.companyName"
              :my-applications="myApplications"
              :recommended-jobs-list="recommendedJobsList"
              :show-applications="showApplications"
              :show-recommended-jobs="showRecommendedJobs"
              @respond-interview="respondInterview"
              @respond-offer="respondOffer"
              @download-interview-ics="downloadInterviewIcs"
              @download-offer-pdf="downloadOfferPdf"
            />
          </div>
        </div>
      </template>

      <!-- =================================================================
           7. CORPORATE THEME (Analytics + Stage Matrix Top -> Workspace Middle -> KPI Strip Bottom)
           ================================================================= -->
      <template v-else-if="themeSlug === 'corporate-theme'">
        <div
          v-if="showPipelineFunnel || showWorkModeChart"
          class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch"
        >
          <div
            v-if="showPipelineFunnel"
            :class="showWorkModeChart ? 'xl:col-span-7' : 'xl:col-span-12'"
          >
            <ThemePipelineWidget
              kicker="Candidate Status"
              title="Stage Breakdown"
              :stages="stageBreakdown"
              mode="matrix"
              view-all-to="/jobs"
              theme-slug="corporate-theme"
            />
          </div>
          <div
            v-if="showWorkModeChart"
            :class="showPipelineFunnel ? 'xl:col-span-5' : 'xl:col-span-12'"
          >
            <ThemeDonutChart
              kicker="Portal Market"
              title="Role Workplace Split"
              variant="ring"
              unit-label="openings"
              center-label="Jobs"
              :center-value="dashboardStats?.recommendedJobs || 0"
              :segments="workModeDemand"
              theme-slug="corporate-theme"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
          <div
            v-if="showWorkspaceSection"
            class="min-w-0"
            :class="showInterviews || showIdentityCard ? 'xl:col-span-8' : 'xl:col-span-12'"
          >
            <EmployeeWorkspaceCards
              mode="workspace"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              :company-name="portalInfo?.companyName"
              :my-applications="myApplications"
              :recommended-jobs-list="recommendedJobsList"
              :show-applications="showApplications"
              :show-recommended-jobs="showRecommendedJobs"
              @respond-interview="respondInterview"
              @respond-offer="respondOffer"
              @download-interview-ics="downloadInterviewIcs"
              @download-offer-pdf="downloadOfferPdf"
            />
          </div>
          <div
            v-if="showInterviews || showIdentityCard"
            class="space-y-5"
            :class="showWorkspaceSection ? 'xl:col-span-4' : 'xl:col-span-12'"
          >
            <ThemeScheduleTimeline
              v-if="showInterviews"
              title="Scheduled Interviews"
              :interviews="upcomingInterviews"
              cta-to="/chat"
              cta-label="Chat"
              theme-slug="corporate-theme"
            />
            <EmployeeWorkspaceCards
              v-if="showIdentityCard"
              mode="identity"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              @logout="handleLogout"
            />
          </div>
        </div>

        <ThemeTrendChart
          v-if="showTrendChart"
          kicker="Activity"
          title="Weekly Job Search Trend"
          primary-label="Applied"
          secondary-label="Saved"
          :series="activitySeries"
          mode="smooth-area"
          theme-slug="corporate-theme"
        />

        <ThemeStatsGrid
          v-if="showStats"
          :items="statCards"
          columns="4"
          :compact="statsLayout === 'compact_strip'"
        />
      </template>

      <!-- =================================================================
           8. PROFESSIONAL (Right Shell Dock: 2x2 KPIs + Curve Top -> Identity Left + Workspace Right)
           ================================================================= -->
      <template v-else-if="themeSlug === 'professional'">
        <div
          v-if="showStats || showTrendChart"
          class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch"
        >
          <div v-if="showStats" :class="showTrendChart ? 'xl:col-span-5' : 'xl:col-span-12'">
            <ThemeStatsGrid :items="statCards" columns="2" />
          </div>
          <div
            v-if="showTrendChart"
            class="min-w-0"
            :class="showStats ? 'xl:col-span-7' : 'xl:col-span-12'"
          >
            <ThemeTrendChart
              kicker="Search Activity"
              title="Weekly Applications & Saved Roles"
              primary-label="Applied"
              secondary-label="Saved"
              :series="activitySeries"
              mode="smooth-area"
              theme-slug="professional"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
          <div
            v-if="showIdentityCard || showWorkModeChart"
            class="space-y-5"
            :class="showWorkspaceSection ? 'xl:col-span-4' : 'xl:col-span-12'"
          >
            <EmployeeWorkspaceCards
              v-if="showIdentityCard"
              mode="identity"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              @logout="handleLogout"
            />
            <ThemeDonutChart
              v-if="showWorkModeChart"
              title="Work Mode Demand"
              variant="bars"
              unit-label="jobs"
              :segments="workModeDemand"
              theme-slug="professional"
            />
          </div>
          <div
            v-if="showWorkspaceSection"
            class="min-w-0"
            :class="showIdentityCard || showWorkModeChart ? 'xl:col-span-8' : 'xl:col-span-12'"
          >
            <EmployeeWorkspaceCards
              mode="workspace"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              :company-name="portalInfo?.companyName"
              :my-applications="myApplications"
              :recommended-jobs-list="recommendedJobsList"
              :show-applications="showApplications"
              :show-recommended-jobs="showRecommendedJobs"
              @respond-interview="respondInterview"
              @respond-offer="respondOffer"
              @download-interview-ics="downloadInterviewIcs"
              @download-offer-pdf="downloadOfferPdf"
            />
          </div>
        </div>
      </template>

      <!-- =================================================================
           9. DEFAULT THEME (4 KPIs Top -> Workspace Left + Identity/Toolkit Right -> Charts Row Bottom)
           ================================================================= -->
      <template v-else>
        <ThemeStatsGrid
          v-if="showStats"
          :items="statCards"
          columns="4"
          :compact="statsLayout === 'compact_strip'"
        />

        <div
          v-if="showWorkspaceSection || showIdentityCard || showToolkitCard"
          class="grid gap-6"
          :class="
            showWorkspaceSection && (showIdentityCard || showToolkitCard)
              ? 'lg:grid-cols-[1.2fr_0.8fr]'
              : 'grid-cols-1'
          "
        >
          <EmployeeWorkspaceCards
            v-if="showWorkspaceSection"
            mode="workspace"
            :employee="employee"
            :dashboard-stats="dashboardStats"
            :company-name="portalInfo?.companyName"
            :my-applications="myApplications"
            :recommended-jobs-list="recommendedJobsList"
            :show-applications="showApplications"
            :show-recommended-jobs="showRecommendedJobs"
            @respond-interview="respondInterview"
            @respond-offer="respondOffer"
            @download-interview-ics="downloadInterviewIcs"
            @download-offer-pdf="downloadOfferPdf"
          />

          <div v-if="showIdentityCard || showToolkitCard" class="space-y-5 h-fit">
            <EmployeeWorkspaceCards
              v-if="showIdentityCard"
              mode="identity"
              :employee="employee"
              :dashboard-stats="dashboardStats"
              @logout="handleLogout"
            />
            <EmployeeWorkspaceCards
              v-if="showToolkitCard"
              mode="toolkit"
              :dashboard-stats="dashboardStats"
            />
          </div>
        </div>

        <div
          v-if="showTrendChart || showPipelineFunnel || showWorkModeChart"
          class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start"
        >
          <div
            v-if="showTrendChart"
            class="min-w-0"
            :class="showPipelineFunnel || showWorkModeChart ? 'xl:col-span-7' : 'xl:col-span-12'"
          >
            <ThemeTrendChart
              kicker="Activity"
              title="7-Day Job Search Trend"
              primary-label="Applied"
              secondary-label="Saved"
              :series="activitySeries"
              mode="smooth-area"
              theme-slug="default-theme"
            />
          </div>
          <div
            v-if="showPipelineFunnel || showWorkModeChart"
            class="space-y-5"
            :class="showTrendChart ? 'xl:col-span-5' : 'xl:col-span-12'"
          >
            <ThemePipelineWidget
              v-if="showPipelineFunnel"
              title="Application Stage Funnel"
              :stages="stageBreakdown"
              view-all-to="/jobs"
              theme-slug="default-theme"
            />
            <ThemeDonutChart
              v-if="showWorkModeChart"
              title="Active Roles Work Mode"
              variant="ring"
              unit-label="jobs"
              center-label="Open"
              :center-value="dashboardStats?.recommendedJobs || 0"
              :segments="workModeDemand"
              theme-slug="default-theme"
            />
          </div>
        </div>
      </template>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import EmployeeWorkspaceCards from '~/components/portal/EmployeeWorkspaceCards.vue';
import ThemeDonutChart, { type DistributionSegment } from '~/components/ui/ThemeDonutChart.vue';
import ThemePipelineWidget, {
  type PipelineStageItem,
} from '~/components/ui/ThemePipelineWidget.vue';
import ThemeScheduleTimeline, {
  type InterviewScheduleItem,
} from '~/components/ui/ThemeScheduleTimeline.vue';
import ThemeStatsGrid, { type StatItem } from '~/components/ui/ThemeStatsGrid.vue';
import ThemeTrendChart, { type TrendPoint } from '~/components/ui/ThemeTrendChart.vue';
import { getApiBaseUrl, getCurrentHostname, portalFetch } from '~/utils/api';

definePageMeta({
  layout: false,
  middleware: ['employee-auth'],
});

const { resolveThemeComponent } = useThemeConfig();
const { token, employee, dashboardStats, dashboardAnalytics, portalInfo, fetchDashboard, logout } =
  useEmployeeAuth();

const { themeSlug, statsLayout, isSectionShown } = useResolvedSectionTheme('employee-dashboard');

// Theme-smart auto visibility (overridable individually via Admin Component Customizations)
const showStats = computed(() => isSectionShown('show_stats', themeSlug.value !== 'light-theme'));
const showTrendChart = computed(() =>
  isSectionShown('show_trend_chart', themeSlug.value !== 'corporate-theme'),
);
const showWorkModeChart = computed(() =>
  isSectionShown(
    'show_work_mode_chart',
    themeSlug.value !== 'creative' && themeSlug.value !== 'bold',
  ),
);
const showPipelineFunnel = computed(() =>
  isSectionShown(
    'show_pipeline_funnel',
    themeSlug.value !== 'modern' &&
      themeSlug.value !== 'dark-theme' &&
      themeSlug.value !== 'professional',
  ),
);
const showInterviews = computed(() =>
  isSectionShown(
    'show_interviews',
    themeSlug.value !== 'bold' && themeSlug.value !== 'professional',
  ),
);
const showApplications = computed(() => isSectionShown('show_applications', true));
const showRecommendedJobs = computed(() => isSectionShown('show_recommended_jobs', true));
const showWorkspaceSection = computed(() => showApplications.value || showRecommendedJobs.value);
const showIdentityCard = computed(() => isSectionShown('show_identity_card', true));
const showToolkitCard = computed(() =>
  isSectionShown(
    'show_toolkit_card',
    ['light-theme', 'modern', 'bold', 'default-theme'].includes(themeSlug.value),
  ),
);

const dashData: any = await fetchDashboard();
const recommendedJobsList = computed<Array<Record<string, any>>>(
  () => dashData?.recommendedJobsList || [],
);
const myApplications = ref<Array<Record<string, any>>>([]);

const todayLabel = computed(() =>
  new Date().toLocaleDateString('en-US', {
    weekday: 'short',
    month: 'long',
    day: 'numeric',
  }),
);

const loadApplications = async () => {
  if (!token.value) return;
  try {
    const res = await portalFetch<any>('/api/employee/applications', { token: token.value });
    myApplications.value = res?.data?.data || [];
  } catch {
    myApplications.value = [];
  }
};

const respondInterview = async (id: number, status: 'accepted' | 'declined') => {
  await portalFetch(`/api/employee/interviews/${id}/respond`, {
    method: 'PATCH',
    token: token.value,
    body: { status },
  });
  await loadApplications();
};

const respondOffer = async (id: number, status: 'accepted' | 'declined') => {
  await portalFetch(`/api/employee/offers/${id}/respond`, {
    method: 'PATCH',
    token: token.value,
    body: { status },
  });
  await loadApplications();
};

const downloadAuthFile = async (apiPath: string, filename: string) => {
  const baseUrl = getApiBaseUrl().replace(/\/$/, '');
  const resp = await fetch(`${baseUrl}${apiPath}`, {
    headers: {
      Authorization: `Bearer ${token.value}`,
      'X-Portal-Hostname': getCurrentHostname(),
    },
  });
  if (!resp.ok) return;
  const blob = await resp.blob();
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
};

const downloadInterviewIcs = (id: number) =>
  downloadAuthFile(`/api/employee/interviews/${id}/ics`, `interview-${id}.ics`);
const downloadOfferPdf = (id: number) =>
  downloadAuthFile(`/api/employee/offers/${id}/pdf`, `offer-letter-${id}.pdf`);

onMounted(loadApplications);

const dashboardLayout = computed(() => resolveThemeComponent('employee-dashboard'));

const activitySeries = computed<TrendPoint[]>(() =>
  (dashboardAnalytics.value?.activityTrend || []).map((pt: any) => ({
    label: pt.label,
    date: pt.date,
    primary: Number(pt.applications ?? 0),
    secondary: Number(pt.saved ?? 0),
  })),
);

const stageBreakdown = computed<PipelineStageItem[]>(() =>
  (dashboardAnalytics.value?.stageBreakdown || []).map((st: any) => ({
    name: st.label,
    color: st.color,
    count: Number(st.count ?? 0),
    percentage: Number(st.percentage ?? 0),
  })),
);

const workModeDemand = computed<DistributionSegment[]>(
  () => dashboardAnalytics.value?.workModeDemand || [],
);

const upcomingInterviews = computed<InterviewScheduleItem[]>(
  () => dashboardAnalytics.value?.upcomingInterviews || [],
);

const statCards = computed<StatItem[]>(() => [
  {
    key: 'profileCompletion',
    label: 'Profile Completion',
    value: `${dashboardStats.value?.profileCompletion || 0}%`,
    caption: 'Keep your profile ready for faster applications.',
    to: '/employee/profile',
    accent: 'success',
  },
  {
    key: 'recommendedJobs',
    label: 'Recommended Jobs',
    value: dashboardStats.value?.recommendedJobs || 0,
    caption: 'Fresh matches across this portal.',
    to: '/jobs',
    accent: 'primary',
  },
  {
    key: 'savedJobs',
    label: 'Saved Jobs',
    value: dashboardStats.value?.savedJobs || 0,
    caption: 'Shortlisted opportunities.',
    to: '/jobs',
    accent: 'default',
  },
  {
    key: 'applications',
    label: 'Applications',
    value: dashboardStats.value?.applications || 0,
    caption: 'Roles you have pursued.',
    to: '/chat',
    accent: 'primary',
  },
]);

const handleLogout = async () => {
  await logout();
  await navigateTo('/employee/login');
};

useHead({
  title: 'Employee Dashboard',
});
</script>
