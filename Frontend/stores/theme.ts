import { defineStore } from 'pinia'
import type { ThemeConfig } from '~/types/theme'

// Helper to convert hex to RGB values
function hexToRgbVals(hex: string): [number, number, number] {
  if (!hex) return [37, 99, 235]; // Default blue
  hex = hex.trim().replace(/^#/, '');
  
  // Check if it is a valid hex color format
  if (!/^[0-9a-fA-F]{3,8}$/.test(hex)) {
    return [37, 99, 235];
  }
  
  let r = 37, g = 99, b = 235;
  if (hex.length === 3) {
    r = parseInt(hex.charAt(0) + hex.charAt(0), 16);
    g = parseInt(hex.charAt(1) + hex.charAt(1), 16);
    b = parseInt(hex.charAt(2) + hex.charAt(2), 16);
  } else if (hex.length === 6 || hex.length === 8) {
    r = parseInt(hex.substring(0, 2), 16);
    g = parseInt(hex.substring(2, 4), 16);
    b = parseInt(hex.substring(4, 6), 16);
  }
  
  if (isNaN(r) || isNaN(g) || isNaN(b)) {
    return [37, 99, 235];
  }
  
  return [r, g, b];
}

// Interpolate between two colors
function mixRgb(color1: [number, number, number], color2: [number, number, number], weight: number): string {
  const w = Math.min(Math.max(weight, 0), 1);
  const r = Math.round(color1[0] * (1 - w) + color2[0] * w);
  const g = Math.round(color1[1] * (1 - w) + color2[1] * w);
  const b = Math.round(color1[2] * (1 - w) + color2[2] * w);
  return `${r}, ${g}, ${b}`;
}

// Generate full Tailwind shade palette (50-900)
function generatePalette(hex: string): Record<string, string> {
  const base = hexToRgbVals(hex);
  const white: [number, number, number] = [255, 255, 255];
  const black: [number, number, number] = [0, 0, 0];
  
  return {
    '50': mixRgb(base, white, 0.95),
    '100': mixRgb(base, white, 0.9),
    '200': mixRgb(base, white, 0.7),
    '300': mixRgb(base, white, 0.5),
    '400': mixRgb(base, white, 0.3),
    '500': mixRgb(base, white, 0.1),
    '600': mixRgb(base, black, 0.0), // Base color
    '700': mixRgb(base, black, 0.2),
    '800': mixRgb(base, black, 0.4),
    '900': mixRgb(base, black, 0.6),
    '950': mixRgb(base, black, 0.7),
    'DEFAULT': mixRgb(base, black, 0.0),
  };
}

export const useThemeStore = defineStore('theme', {
  state: () => ({
    config: null as ThemeConfig | null,
    loading: false,
    error: null as string | null,
  }),
  getters: {
    primaryColor: (state) => state.config?.company?.primary_color || '#2563eb',
    secondaryColor: (state) => state.config?.company?.secondary_color || '#4f46e5',
    
    cssVariables(state): Record<string, string> {
      const primaryColor = state.config?.company?.primary_color || '#2563eb';
      const secondaryColor = state.config?.company?.secondary_color || '#4f46e5';
      
      const primaryShades = generatePalette(primaryColor);
      const secondaryShades = generatePalette(secondaryColor);
      
      const vars: Record<string, string> = {};
      
      // Inject all shades into CSS variables
      for (const [shade, rgb] of Object.entries(primaryShades)) {
        vars[`--color-primary-${shade}`] = rgb;
      }
      for (const [shade, rgb] of Object.entries(secondaryShades)) {
        vars[`--color-secondary-${shade}`] = rgb;
      }
      
      return vars;
    }
  },
  actions: {
    setConfig(config: ThemeConfig | null) {
      this.config = config
    },
    setLoading(loading: boolean) {
      this.loading = loading
    },
    setError(error: string | null) {
      this.error = error
    }
  }
})
