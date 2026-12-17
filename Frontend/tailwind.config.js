import { createRequire } from 'module';

const require = createRequire(import.meta.url);

/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './components/**/*.{js,vue,ts}',
    './layouts/**/*.vue',
    './pages/**/*.vue',
    './plugins/**/*.{js,ts}',
    './composables/**/*.{js,ts}',
    './utils/**/*.{js,ts}',
    './app.vue',
  ],
  theme: {
    extend: {
      colors: {
        primary: {
          50: 'rgba(var(--color-primary-50), <alpha-value>)',
          100: 'rgba(var(--color-primary-100), <alpha-value>)',
          200: 'rgba(var(--color-primary-200), <alpha-value>)',
          300: 'rgba(var(--color-primary-300), <alpha-value>)',
          400: 'rgba(var(--color-primary-400), <alpha-value>)',
          500: 'rgba(var(--color-primary-500), <alpha-value>)',
          600: 'rgba(var(--color-primary-600), <alpha-value>)',
          700: 'rgba(var(--color-primary-700), <alpha-value>)',
          800: 'rgba(var(--color-primary-800), <alpha-value>)',
          900: 'rgba(var(--color-primary-900), <alpha-value>)',
          950: 'rgba(var(--color-primary-950), <alpha-value>)',
          DEFAULT: 'rgba(var(--color-primary-DEFAULT), <alpha-value>)',
        },
        secondary: {
          50: 'rgba(var(--color-secondary-50), <alpha-value>)',
          100: 'rgba(var(--color-secondary-100), <alpha-value>)',
          200: 'rgba(var(--color-secondary-200), <alpha-value>)',
          300: 'rgba(var(--color-secondary-300), <alpha-value>)',
          400: 'rgba(var(--color-secondary-400), <alpha-value>)',
          500: 'rgba(var(--color-secondary-500), <alpha-value>)',
          600: 'rgba(var(--color-secondary-600), <alpha-value>)',
          700: 'rgba(var(--color-secondary-700), <alpha-value>)',
          800: 'rgba(var(--color-secondary-800), <alpha-value>)',
          900: 'rgba(var(--color-secondary-900), <alpha-value>)',
          950: 'rgba(var(--color-secondary-950), <alpha-value>)',
          DEFAULT: 'rgba(var(--color-secondary-DEFAULT), <alpha-value>)',
        },
      },
      fontFamily: {
        sans: [
          'var(--portal-font-sans, "Plus Jakarta Sans")',
          'Inter',
          'system-ui',
          '-apple-system',
          'BlinkMacSystemFont',
          'Segoe UI',
          'Roboto',
          'Helvetica Neue',
          'Arial',
          'sans-serif',
        ],
        serif: [
          'var(--portal-font-serif, "Playfair Display")',
          'Georgia',
          'Cambria',
          '"Times New Roman"',
          'Times',
          'serif',
        ],
      },
      borderRadius: {
        xs: '0.125rem',
      },
      boxShadow: {
        '2xs': '0 1px 1px 0 rgb(0 0 0 / 0.04)',
        xs: '0 1px 2px 0 rgb(0 0 0 / 0.05)',
      },
      backdropBlur: {
        xs: '2px',
      },
    },
  },
  plugins: [],
};
