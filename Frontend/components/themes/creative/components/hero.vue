<template>
  <section class="hero-section" v-if="isVisible" :style="containerStyle">
    <div class="container mx-auto px-4 py-20">
      <div class="text-center max-w-4xl mx-auto">
        <h1 class="hero-title" :style="headingStyle">
          {{ headingText }}
        </h1>
        <p class="hero-subtitle" :style="subheadingStyle">
          {{ subheadingText }}
        </p>

        <!-- Search Bar -->
        <div class="search-container">
          <div class="search-wrapper">
            <div class="search-input-group">
              <svg
                class="search-icon"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
              </svg>
              <input
                v-model="searchQuery"
                type="text"
                :placeholder="searchPlaceholder || 'Job title, keywords, or company'"
                class="search-input"
              />
            </div>

            <div class="search-input-group">
              <svg
                class="search-icon"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                />
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                />
              </svg>
              <input
                v-model="location"
                type="text"
                placeholder="City or state"
                class="search-input"
              />
            </div>

            <button @click="handleSearch" class="search-btn" :style="buttonStyle">
              {{ buttonText }}
            </button>
          </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
          <div class="stat-item">
            <div class="stat-number">{{ stats.jobs }}+</div>
            <div class="stat-label">Active Jobs</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">{{ stats.companies }}+</div>
            <div class="stat-label">Companies</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">{{ stats.candidates }}+</div>
            <div class="stat-label">Candidates</div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { useComponentSettings } from '~/composables/useComponentSettings';

const {isVisible, headingText, subheadingText, buttonText, textColor, containerStyle, headingStyle, subheadingStyle, buttonStyle, searchPlaceholder, locationPlaceholder} = useComponentSettings('hero-section', {
  heading_text: 'Find Your Dream Job Today',
  subheading_text: 'Discover thousands of job opportunities from top companies around the world',
  button_text: 'Search Jobs',
  bg_color: '#faf5ff',
  heading_color: '#581c87',
  subheading_color: '#7e22ce',
  button_bg_color: '#9333ea',
  button_text_color: '#ffffff'
});

const searchQuery = ref("");
const location = ref("");

const stats = {
  jobs: "10,000",
  companies: "5,000",
  candidates: "50,000",
};

const handleSearch = () => {
  navigateTo({
    path: "/jobs",
    query: {
      q: searchQuery.value,
      location: location.value,
    },
  });
};
</script>
