<template>
  <NuxtLayout name="theme">
    <EmployerDashboardShell>
      <template #default>
        <ThemeSkeleton v-if="loadingDashboard && !stats" variant="stats" :count="4" />

        <template v-else>
          <!-- ===============================================================
               1. CLASSIC (Editorial Broadsheet: Left Vertical Ledger, Right Charts + Table)
               =============================================================== -->
          <template v-if="themeSlug === 'classic'">
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
              <!-- Left Vertical Editorial Column (4 cols) -->
              <div v-if="showStats || showPulse || showTeam" class="xl:col-span-4 space-y-5">
                <ThemeStatsGrid v-if="showStats" :items="statCards" columns="1" />
                <EmployerWorkspaceCards v-if="showPulse" mode="pulse" :stats="stats" />
                <EmployerWorkspaceCards
                  v-if="showTeam"
                  mode="team"
                  :stats="stats"
                  :team-roster="teamRoster"
                  :wallet-summary="walletSummary"
                />
              </div>

              <!-- Right Main Editorial Broadsheet Column (8 cols) -->
              <div
                class="space-y-6 min-w-0"
                :class="showStats || showPulse || showTeam ? 'xl:col-span-8' : 'xl:col-span-12'"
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
                      kicker="Hiring Ledger"
                      title="Weekly Posting & Candidate Trend"
                      subtitle="7-day requisition velocity"
                      primary-label="Jobs"
                      secondary-label="Applications"
                      :series="trendSeries"
                      mode="editorial-line"
                    />
                  </div>
                  <div
                    v-if="showWorkModeChart"
                    :class="showTrendChart ? 'lg:col-span-5' : 'lg:col-span-12'"
                  >
                    <ThemeDonutChart
                      kicker="Channel Split"
                      title="Work Mode Share"
                      subtitle="On-site, hybrid & remote"
                      variant="bars"
                      unit-label="jobs"
                      :segments="workModeMix"
                    />
                  </div>
                </div>

                <EmployerJobsTableWidget
                  v-if="showRecentJobs"
                  :jobs="recentJobs"
                  :loading="loadingDashboard"
                  :total-count="stats?.totalJobs ?? 0"
                  :can-create-job="canCreateJob"
                />

                <div
                  v-if="showPipelineFunnel || showInterviews"
                  class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start"
                >
                  <ThemePipelineWidget
                    v-if="showPipelineFunnel"
                    kicker="ATS Funnel"
                    :stages="pipelineFunnel"
                    :applications="recentApplications"
                    mode="funnel"
                  />
                  <ThemeScheduleTimeline
                    v-if="showInterviews"
                    kicker="Calendar"
                    :interviews="upcomingInterviews"
                    mode="feed"
                  />
                </div>
              </div>
            </div>
          </template>

          <!-- ===============================================================
               2. MODERN (HirePrice Analytics: KPI Strip -> Interview & Curve Chart -> Bottom Table)
               =============================================================== -->
          <template v-else-if="themeSlug === 'modern'">
            <ThemeStatsGrid v-if="showStats" :items="statCards" columns="4" />

            <!-- Hero Analytics First (Above Table!) -->
            <div
              v-if="showInterviews || showTrendChart || showWorkModeChart || showRecentJobs"
              class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start"
            >
              <div
                v-if="showInterviews || showTrendChart"
                class="space-y-5 min-w-0"
                :class="showWorkModeChart || showRecentJobs ? 'xl:col-span-8' : 'xl:col-span-12'"
              >
                <ThemeScheduleTimeline
                  v-if="showInterviews"
                  kicker="Priority Queue"
                  title="Upcoming Interview Spotlight"
                  subtitle="Confirmed and pending candidate interview schedule"
                  :interviews="upcomingInterviews"
                  mode="feed"
                />

                <ThemeTrendChart
                  v-if="showTrendChart"
                  kicker="Vacancy Trends"
                  title="Vacancy & Application Velocity"
                  subtitle="Interactive 7-day smooth curve breakdown"
                  primary-label="Vacancies"
                  secondary-label="Applications"
                  :series="trendSeries"
                  mode="smooth-area"
                />
              </div>

              <div
                v-if="showWorkModeChart || showRecentJobs"
                class="space-y-5"
                :class="showInterviews || showTrendChart ? 'xl:col-span-4' : 'xl:col-span-12'"
              >
                <ThemeDonutChart
                  v-if="showWorkModeChart"
                  kicker="Distribution Insight"
                  title="Work Mode Breakdown"
                  subtitle="Share of openings by workplace flexibility"
                  variant="bars"
                  unit-label="openings"
                  :segments="workModeMix"
                />

                <EmployerWorkspaceCards
                  v-if="showRecentJobs"
                  mode="openings"
                  :stats="stats"
                  :recent-jobs="recentJobs"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
              <div
                v-if="showRecentJobs"
                class="min-w-0"
                :class="showPipelineFunnel ? 'xl:col-span-8' : 'xl:col-span-12'"
              >
                <EmployerJobsTableWidget
                  :jobs="recentJobs"
                  :loading="loadingDashboard"
                  :total-count="stats?.totalJobs ?? 0"
                  :can-create-job="canCreateJob"
                />
              </div>
              <div
                v-if="showPipelineFunnel"
                class="space-y-5"
                :class="showRecentJobs ? 'xl:col-span-4' : 'xl:col-span-12'"
              >
                <ThemePipelineWidget
                  title="Pipeline Stages"
                  :stages="pipelineFunnel"
                  :applications="recentApplications"
                />
              </div>
            </div>
          </template>

          <!-- ===============================================================
               3. LIGHT THEME (Pillio Mosaic: Spotlight+Stripes Left | Calendar Center | Alerts Right -> Timeline Track)
               =============================================================== -->
          <template v-else-if="themeSlug === 'light-theme'">
            <ThemeStatsGrid v-if="showStats" :items="statCards" columns="4" />

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
              <div v-if="showShortcuts || showTrendChart" class="lg:col-span-5 space-y-5">
                <EmployerWorkspaceCards
                  v-if="showShortcuts"
                  mode="shortcuts"
                  headline="Daily Hiring Pulse"
                  show-progress
                  :stats="stats"
                />
                <ThemeTrendChart
                  v-if="showTrendChart"
                  kicker="Weekly Velocity"
                  title="7-Day Activity Columns"
                  subtitle="Hover bars to inspect daily postings & applications"
                  primary-label="Jobs"
                  secondary-label="Applications"
                  :series="trendSeries"
                  mode="striped-columns"
                />
              </div>

              <div v-if="showInterviews || showWorkModeChart" class="lg:col-span-4 space-y-5">
                <ThemeScheduleTimeline
                  v-if="showInterviews"
                  title="Interviews & Calendar"
                  subtitle="This week's candidate schedule"
                  :interviews="upcomingInterviews"
                  mode="calendar-strip"
                />
                <ThemeDonutChart
                  v-if="showWorkModeChart"
                  title="Workplace Mix"
                  subtitle="Active role formats"
                  variant="ring"
                  unit-label="roles"
                  center-label="Total Jobs"
                  :center-value="stats?.totalJobs ?? 0"
                  :segments="workModeMix"
                />
              </div>

              <div v-if="showPulse || showTeam" class="lg:col-span-3 space-y-5">
                <EmployerWorkspaceCards v-if="showPulse" mode="alerts" :stats="stats" />
                <EmployerWorkspaceCards
                  v-if="showTeam"
                  mode="team"
                  :stats="stats"
                  :team-roster="teamRoster"
                  :wallet-summary="walletSummary"
                />
              </div>
            </div>

            <ThemeScheduleTimeline
              v-if="showInterviews"
              title="Hiring Activity Timeline"
              subtitle="Chronological stream of scheduled sessions & active job openings"
              :interviews="upcomingInterviews"
              :recent-jobs="recentJobs"
              mode="horizontal-track"
            />

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
              <div
                v-if="showRecentJobs"
                class="min-w-0"
                :class="showPipelineFunnel ? 'xl:col-span-8' : 'xl:col-span-12'"
              >
                <EmployerJobsTableWidget
                  :jobs="recentJobs"
                  :loading="loadingDashboard"
                  :total-count="stats?.totalJobs ?? 0"
                  :can-create-job="canCreateJob"
                />
              </div>
              <div
                v-if="showPipelineFunnel"
                :class="showRecentJobs ? 'xl:col-span-4' : 'xl:col-span-12'"
              >
                <ThemePipelineWidget
                  title="Stage Funnel"
                  :stages="pipelineFunnel"
                  :applications="recentApplications"
                />
              </div>
            </div>
          </template>

          <!-- ===============================================================
               4. CREATIVE (Prodify Studio: Greeting Banner + Quick Chips -> Stage Accordion Left | KPIs & Schedule Right)
               =============================================================== -->
          <template v-else-if="themeSlug === 'creative'">
            <section
              class="rounded-[2rem] border-2 border-primary-100 bg-white p-6 shadow-md flex flex-col lg:flex-row lg:items-center justify-between gap-4"
            >
              <div>
                <p class="text-xs font-semibold text-slate-500">{{ todayLabel }}</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-950 mt-0.5">
                  Hello, {{ employer?.fullname || employer?.company_name || 'Recruiter' }}
                  <span
                    class="block sm:inline bg-gradient-to-r from-primary-600 to-secondary-500 bg-clip-text text-transparent"
                  >
                    &mdash; how can we help hiring today?
                  </span>
                </h2>
              </div>
              <div class="flex flex-wrap gap-2">
                <NuxtLink
                  to="/employer/jobs/create"
                  class="px-4 py-2 text-xs font-bold rounded-full bg-gradient-to-r from-primary-600 to-secondary-600 text-white shadow-sm hover:opacity-95 transition"
                >
                  + Launch Role
                </NuxtLink>
                <NuxtLink
                  to="/employer/candidates"
                  class="px-4 py-2 text-xs font-bold rounded-full border-2 border-primary-100 bg-primary-50/60 text-primary-700 hover:border-primary-300 transition"
                >
                  Pipeline Updates
                </NuxtLink>
                <NuxtLink
                  to="/employer/talent-search"
                  class="px-4 py-2 text-xs font-bold rounded-full border-2 border-slate-200 bg-white text-slate-700 hover:border-primary-300 transition"
                >
                  Discover Talent
                </NuxtLink>
                <NuxtLink
                  to="/employer/team"
                  class="px-4 py-2 text-xs font-bold rounded-full border-2 border-slate-200 bg-white text-slate-700 hover:border-primary-300 transition"
                >
                  Invite Recruiters
                </NuxtLink>
              </div>
            </section>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
              <div
                v-if="showPipelineFunnel || showPulse || showTrendChart"
                class="space-y-5 min-w-0"
                :class="
                  showStats || showInterviews || showWorkModeChart
                    ? 'xl:col-span-7'
                    : 'xl:col-span-12'
                "
              >
                <ThemePipelineWidget
                  v-if="showPipelineFunnel"
                  kicker="Pipeline Tracker"
                  title="Candidate Stage Groups"
                  subtitle="Expand stages to review recent applicants"
                  :stages="pipelineFunnel"
                  :applications="recentApplications"
                  mode="accordion"
                />

                <EmployerWorkspaceCards v-if="showPulse" mode="pulse" :stats="stats" />

                <ThemeTrendChart
                  v-if="showTrendChart"
                  kicker="Hiring Momentum"
                  title="Weekly Jobs & Applications"
                  primary-label="Jobs Posted"
                  secondary-label="Applications"
                  :series="trendSeries"
                  mode="smooth-area"
                />
              </div>

              <div
                v-if="showStats || showInterviews || showWorkModeChart"
                class="space-y-5"
                :class="
                  showPipelineFunnel || showPulse || showTrendChart
                    ? 'xl:col-span-5'
                    : 'xl:col-span-12'
                "
              >
                <ThemeStatsGrid v-if="showStats" :items="statCards" columns="2" />
                <ThemeScheduleTimeline
                  v-if="showInterviews"
                  title="Schedule & Interviews"
                  subtitle="Upcoming interviews on this workspace"
                  :interviews="upcomingInterviews"
                  mode="calendar-strip"
                />
                <ThemeDonutChart
                  v-if="showWorkModeChart"
                  title="Openings Work Mode"
                  variant="ring"
                  unit-label="roles"
                  center-label="Active"
                  :center-value="stats?.activeJobs ?? 0"
                  :segments="workModeMix"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
              <div
                v-if="showRecentJobs"
                class="min-w-0"
                :class="showShortcuts ? 'xl:col-span-8' : 'xl:col-span-12'"
              >
                <EmployerJobsTableWidget
                  :jobs="recentJobs"
                  :loading="loadingDashboard"
                  :total-count="stats?.totalJobs ?? 0"
                  :can-create-job="canCreateJob"
                />
              </div>
              <div
                v-if="showShortcuts"
                :class="showRecentJobs ? 'xl:col-span-4' : 'xl:col-span-12'"
              >
                <EmployerWorkspaceCards mode="shortcuts" :stats="stats" />
              </div>
            </div>
          </template>

          <!-- ===============================================================
               5. DARK THEME (Obsidian Command: Telemetry Graph + 2x2 KPIs FIRST -> 3-Col Ops -> Full Table)
               =============================================================== -->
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
                  kicker="Live Telemetry"
                  title="Command Hiring Velocity"
                  subtitle="7-day postings and application throughput"
                  primary-label="Postings"
                  secondary-label="Applications"
                  :series="trendSeries"
                  mode="smooth-area"
                />
              </div>
              <div v-if="showStats" :class="showTrendChart ? 'xl:col-span-4' : 'xl:col-span-12'">
                <ThemeStatsGrid :items="statCards" columns="2" />
              </div>
            </div>

            <div
              v-if="showWorkModeChart || showPipelineFunnel || showInterviews"
              class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-5 items-start"
            >
              <div v-if="showWorkModeChart" class="xl:col-span-4">
                <ThemeDonutChart
                  kicker="Mode Split"
                  title="Work Mode Telemetry"
                  variant="ring"
                  unit-label="jobs"
                  center-label="Jobs"
                  :center-value="stats?.totalJobs ?? 0"
                  :segments="workModeMix"
                />
              </div>
              <div v-if="showPipelineFunnel" class="xl:col-span-4">
                <ThemePipelineWidget
                  kicker="Stage Queue"
                  title="Pipeline Distribution"
                  :stages="pipelineFunnel"
                  :applications="recentApplications"
                />
              </div>
              <div v-if="showInterviews" class="xl:col-span-4">
                <ThemeScheduleTimeline
                  kicker="Sessions"
                  title="Scheduled Interviews"
                  :interviews="upcomingInterviews"
                  mode="feed"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
              <div
                v-if="showRecentJobs"
                class="min-w-0"
                :class="showShortcuts || showTeam ? 'xl:col-span-9' : 'xl:col-span-12'"
              >
                <EmployerJobsTableWidget
                  :jobs="recentJobs"
                  :loading="loadingDashboard"
                  :total-count="stats?.totalJobs ?? 0"
                  :can-create-job="canCreateJob"
                />
              </div>
              <div
                v-if="showShortcuts || showTeam"
                class="space-y-5"
                :class="showRecentJobs ? 'xl:col-span-3' : 'xl:col-span-12'"
              >
                <EmployerWorkspaceCards v-if="showShortcuts" mode="shortcuts" :stats="stats" />
                <EmployerWorkspaceCards
                  v-if="showTeam"
                  mode="team"
                  :stats="stats"
                  :team-roster="teamRoster"
                  :wallet-summary="walletSummary"
                />
              </div>
            </div>
          </template>

          <!-- ===============================================================
               6. BOLD THEME (Brutalist Reversed: Shortcuts + Bar Graph Top | Funnel + 2x2 Mid | Left Cards / Right Table)
               =============================================================== -->
          <template v-else-if="themeSlug === 'bold'">
            <div
              v-if="showShortcuts || showTrendChart"
              class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch"
            >
              <div
                v-if="showShortcuts"
                :class="showTrendChart ? 'xl:col-span-5' : 'xl:col-span-12'"
              >
                <EmployerWorkspaceCards
                  mode="shortcuts"
                  headline="HIRING COMMAND"
                  show-progress
                  :stats="stats"
                />
              </div>
              <div
                v-if="showTrendChart"
                class="min-w-0"
                :class="showShortcuts ? 'xl:col-span-7' : 'xl:col-span-12'"
              >
                <ThemeTrendChart
                  kicker="HIGH IMPACT METRICS"
                  title="7-DAY ACTIVITY BARS"
                  subtitle="Direct day-by-day job launches vs applicant volume"
                  primary-label="JOBS"
                  secondary-label="APPS"
                  :series="trendSeries"
                  mode="brutalist-bars"
                />
              </div>
            </div>

            <div
              v-if="showPipelineFunnel || showStats"
              class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start"
            >
              <div
                v-if="showPipelineFunnel"
                :class="showStats ? 'xl:col-span-5' : 'xl:col-span-12'"
              >
                <ThemePipelineWidget
                  kicker="ATS MATRIX"
                  title="PIPELINE STAGES"
                  :stages="pipelineFunnel"
                  mode="matrix"
                />
              </div>
              <div
                v-if="showStats"
                :class="showPipelineFunnel ? 'xl:col-span-7' : 'xl:col-span-12'"
              >
                <ThemeStatsGrid :items="statCards" columns="2" />
              </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
              <div
                v-if="showWorkModeChart || showInterviews"
                class="space-y-5"
                :class="showRecentJobs ? 'xl:col-span-4' : 'xl:col-span-12'"
              >
                <ThemeDonutChart
                  v-if="showWorkModeChart"
                  title="WORK MODE SHARE"
                  variant="bars"
                  unit-label="JOBS"
                  :segments="workModeMix"
                />
                <ThemeScheduleTimeline
                  v-if="showInterviews"
                  title="INTERVIEWS"
                  :interviews="upcomingInterviews"
                  mode="feed"
                />
              </div>
              <div
                v-if="showRecentJobs"
                class="min-w-0"
                :class="showWorkModeChart || showInterviews ? 'xl:col-span-8' : 'xl:col-span-12'"
              >
                <EmployerJobsTableWidget
                  :jobs="recentJobs"
                  :loading="loadingDashboard"
                  :total-count="stats?.totalJobs ?? 0"
                  :can-create-job="canCreateJob"
                />
              </div>
            </div>
          </template>

          <!-- ===============================================================
               7. CORPORATE THEME (Executive Matrix: Funnel+Donut Top | Table+Interviews Mid | Trend+KPIs Bottom!)
               =============================================================== -->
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
                  kicker="Enterprise ATS"
                  title="Pipeline Stage Matrix"
                  subtitle="Headcount progression by hiring stage"
                  :stages="pipelineFunnel"
                  mode="matrix"
                />
              </div>
              <div
                v-if="showWorkModeChart"
                :class="showPipelineFunnel ? 'xl:col-span-5' : 'xl:col-span-12'"
              >
                <ThemeDonutChart
                  kicker="Role Composition"
                  title="Work Mode Breakdown"
                  subtitle="Corporate work model policy allocation"
                  variant="ring"
                  unit-label="roles"
                  center-label="Openings"
                  :center-value="stats?.totalJobs ?? 0"
                  :segments="workModeMix"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
              <div
                v-if="showRecentJobs"
                class="min-w-0"
                :class="showInterviews || showTeam ? 'xl:col-span-8' : 'xl:col-span-12'"
              >
                <EmployerJobsTableWidget
                  :jobs="recentJobs"
                  :loading="loadingDashboard"
                  :total-count="stats?.totalJobs ?? 0"
                  :can-create-job="canCreateJob"
                />
              </div>
              <div
                v-if="showInterviews || showTeam"
                class="space-y-5"
                :class="showRecentJobs ? 'xl:col-span-4' : 'xl:col-span-12'"
              >
                <ThemeScheduleTimeline
                  v-if="showInterviews"
                  kicker="Reviews"
                  title="Scheduled Interviews"
                  :interviews="upcomingInterviews"
                  mode="feed"
                />
                <EmployerWorkspaceCards
                  v-if="showTeam"
                  mode="team"
                  :stats="stats"
                  :team-roster="teamRoster"
                  :wallet-summary="walletSummary"
                />
              </div>
            </div>

            <ThemeTrendChart
              v-if="showTrendChart"
              kicker="Operational Velocity"
              title="7-Day Requisition & Candidate Intake"
              primary-label="Requisitions"
              secondary-label="Candidates"
              :series="trendSeries"
              mode="smooth-area"
            />

            <ThemeStatsGrid v-if="showStats" :items="statCards" columns="4" />
          </template>

          <!-- ===============================================================
               8. PROFESSIONAL THEME (Right-Dock Executive: 2x2 KPIs + Curve Top -> Insights Left + Table Right)
               =============================================================== -->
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
                  kicker="Performance Curve"
                  title="Recruitment Trend"
                  subtitle="Weekly requisitions and candidate inflows"
                  primary-label="Jobs"
                  secondary-label="Applications"
                  :series="trendSeries"
                  mode="smooth-area"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
              <div
                v-if="showPulse || showWorkModeChart || showInterviews"
                class="space-y-5"
                :class="showRecentJobs || showPipelineFunnel ? 'xl:col-span-4' : 'xl:col-span-12'"
              >
                <EmployerWorkspaceCards v-if="showPulse" mode="pulse" :stats="stats" />
                <ThemeDonutChart
                  v-if="showWorkModeChart"
                  title="Workplace Policy"
                  variant="bars"
                  unit-label="roles"
                  :segments="workModeMix"
                />
                <ThemeScheduleTimeline
                  v-if="showInterviews"
                  title="Interview Desk"
                  :interviews="upcomingInterviews"
                  mode="feed"
                />
              </div>
              <div
                v-if="showRecentJobs || showPipelineFunnel"
                class="space-y-5 min-w-0"
                :class="
                  showPulse || showWorkModeChart || showInterviews
                    ? 'xl:col-span-8'
                    : 'xl:col-span-12'
                "
              >
                <EmployerJobsTableWidget
                  v-if="showRecentJobs"
                  :jobs="recentJobs"
                  :loading="loadingDashboard"
                  :total-count="stats?.totalJobs ?? 0"
                  :can-create-job="canCreateJob"
                />
                <ThemePipelineWidget
                  v-if="showPipelineFunnel"
                  title="Hiring Funnel Breakdown"
                  :stages="pipelineFunnel"
                  :applications="recentApplications"
                />
              </div>
            </div>
          </template>

          <!-- ===============================================================
               9. DEFAULT THEME (PolicyPilot SaaS: 4 KPIs Top | Table Left + Team/Queue Right | Charts Row Bottom)
               =============================================================== -->
          <template v-else>
            <ThemeStatsGrid v-if="showStats" :items="statCards" columns="4" />

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
              <div
                v-if="showRecentJobs"
                class="min-w-0"
                :class="showTeam || showShortcuts ? 'xl:col-span-8' : 'xl:col-span-12'"
              >
                <EmployerJobsTableWidget
                  :jobs="recentJobs"
                  :loading="loadingDashboard"
                  :total-count="stats?.totalJobs ?? 0"
                  :can-create-job="canCreateJob"
                />
              </div>

              <div
                v-if="showTeam || showShortcuts"
                class="space-y-5"
                :class="showRecentJobs ? 'xl:col-span-4' : 'xl:col-span-12'"
              >
                <EmployerWorkspaceCards
                  v-if="showTeam"
                  mode="team"
                  :stats="stats"
                  :team-roster="teamRoster"
                  :wallet-summary="walletSummary"
                />
                <EmployerWorkspaceCards v-if="showShortcuts" mode="shortcuts" :stats="stats" />
              </div>
            </div>

            <div
              v-if="showTrendChart || showPipelineFunnel"
              class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start"
            >
              <div
                v-if="showTrendChart"
                class="min-w-0"
                :class="showPipelineFunnel ? 'xl:col-span-7' : 'xl:col-span-12'"
              >
                <ThemeTrendChart
                  kicker="Analytics"
                  title="7-Day Hiring Activity Trend"
                  primary-label="Jobs Posted"
                  secondary-label="Applications"
                  :series="trendSeries"
                  mode="smooth-area"
                />
              </div>
              <div
                v-if="showPipelineFunnel"
                :class="showTrendChart ? 'xl:col-span-5' : 'xl:col-span-12'"
              >
                <ThemePipelineWidget
                  kicker="ATS Pipeline"
                  :stages="pipelineFunnel"
                  :applications="recentApplications"
                />
              </div>
            </div>

            <div
              v-if="showWorkModeChart || showInterviews"
              class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start"
            >
              <ThemeDonutChart
                v-if="showWorkModeChart"
                title="Work Mode Breakdown"
                variant="ring"
                unit-label="roles"
                center-label="Total Jobs"
                :center-value="stats?.totalJobs ?? 0"
                :segments="workModeMix"
              />
              <ThemeScheduleTimeline
                v-if="showInterviews"
                :interviews="upcomingInterviews"
                mode="feed"
              />
            </div>
          </template>
        </template>
      </template>
    </EmployerDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import EmployerJobsTableWidget from '~/components/employer/EmployerJobsTableWidget.vue';
import EmployerWorkspaceCards from '~/components/employer/EmployerWorkspaceCards.vue';
import ThemeDonutChart, { type DistributionSegment } from '~/components/ui/ThemeDonutChart.vue';
import ThemePipelineWidget, {
  type PipelineApplicationItem,
  type PipelineStageItem,
} from '~/components/ui/ThemePipelineWidget.vue';
import ThemeScheduleTimeline, {
  type InterviewScheduleItem,
} from '~/components/ui/ThemeScheduleTimeline.vue';
import ThemeSkeleton from '~/components/ui/ThemeSkeleton.vue';
import ThemeStatsGrid, { type StatItem } from '~/components/ui/ThemeStatsGrid.vue';
import ThemeTrendChart, { type TrendPoint } from '~/components/ui/ThemeTrendChart.vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
import { usePermissions } from '~/composables/usePermissions';

const { company } = useThemeConfig();
const { themeSlug, isSectionShown } = useResolvedSectionTheme('employer-dashboard');
const {
  employer,
  dashboardStats: stats,
  dashboardAnalytics: analytics,
  recentJobs,
  fetchDashboard,
} = useEmployerAuth();
const { can } = usePermissions();

definePageMeta({
  layout: false,
  middleware: 'employer-auth',
});

const loadingDashboard = ref(true);
const canCreateJob = computed(() => can('job_posting.create'));

// Theme-smart section visibility (overridable in Admin Component Customizations)
const showStats = computed(() => isSectionShown('show_stats', themeSlug.value !== 'light-theme'));
const showRecentJobs = computed(() => isSectionShown('show_recent_jobs', true));
const showTrendChart = computed(() => isSectionShown('show_trend_chart', true));
const showWorkModeChart = computed(() => isSectionShown('show_work_mode_chart', true));
const showPipelineFunnel = computed(() => isSectionShown('show_pipeline_funnel', true));
const showInterviews = computed(() => isSectionShown('show_interviews', true));
const showPulse = computed(() =>
  isSectionShown(
    'show_pulse',
    ['classic', 'light-theme', 'creative', 'professional'].includes(themeSlug.value),
  ),
);
const showTeam = computed(() =>
  isSectionShown(
    'show_team',
    ['classic', 'light-theme', 'dark-theme', 'corporate-theme', 'default-theme'].includes(
      themeSlug.value,
    ),
  ),
);
const showShortcuts = computed(() =>
  isSectionShown(
    'show_shortcuts',
    ['light-theme', 'creative', 'dark-theme', 'bold', 'default-theme'].includes(themeSlug.value),
  ),
);

const todayLabel = computed(() =>
  new Date().toLocaleDateString('en-US', {
    weekday: 'short',
    month: 'long',
    day: 'numeric',
  }),
);

const statCards = computed<StatItem[]>(() => [
  {
    key: 'totalJobs',
    label: 'Total Job Postings',
    value: stats.value?.totalJobs ?? 0,
    caption: `${stats.value?.activeJobs ?? 0} active · ${stats.value?.inactiveJobs ?? 0} paused`,
    to: '/employer/jobs',
    accent: 'default',
  },
  {
    key: 'applications',
    label: 'Total Applications',
    value: stats.value?.applications ?? 0,
    caption: 'Across your posted jobs',
    to: '/employer/candidates',
    accent: 'primary',
  },
  {
    key: 'views',
    label: 'Total Job Views',
    value: stats.value?.totalViews ?? 0,
    caption: 'Candidate page views',
    to: '/employer/jobs',
    accent: 'default',
  },
  {
    key: 'completion',
    label: 'Profile Completeness',
    value: `${stats.value?.profileCompletion ?? 0}%`,
    caption: `${stats.value?.teamMembersCount ?? 0} sub-recruiters`,
    to: '/employer/profile',
    accent: 'success',
  },
]);

const trendSeries = computed<TrendPoint[]>(() =>
  (analytics.value?.trendSeries || []).map((pt: any) => ({
    label: pt.label,
    date: pt.date,
    primary: Number(pt.jobs ?? 0),
    secondary: Number(pt.applications ?? 0),
  })),
);

const workModeMix = computed<DistributionSegment[]>(() => analytics.value?.workModeMix || []);
const pipelineFunnel = computed<PipelineStageItem[]>(() => analytics.value?.pipelineFunnel || []);
const recentApplications = computed<PipelineApplicationItem[]>(
  () => analytics.value?.recentApplications || [],
);
const upcomingInterviews = computed<InterviewScheduleItem[]>(
  () => analytics.value?.upcomingInterviews || [],
);
const teamRoster = computed<Array<Record<string, any>>>(() => analytics.value?.teamRoster || []);
const walletSummary = computed<Record<string, any> | null>(
  () => analytics.value?.walletSummary || null,
);

onMounted(async () => {
  loadingDashboard.value = true;
  try {
    await fetchDashboard();
  } finally {
    loadingDashboard.value = false;
  }
});

useHead({
  title: computed(() => `Employer Dashboard - ${company.value?.name || 'Job Portal'}`),
});
</script>
