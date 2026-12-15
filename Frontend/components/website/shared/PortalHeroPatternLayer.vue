<template>
  <div
    v-if="!disabled"
    ref="layerRef"
    aria-hidden="true"
    class="pointer-events-none absolute inset-0 overflow-hidden z-0 select-none"
  >
    <!-- 1. Auto-Floating Rising Bubbles (+ gentle mouse parallax sway) -->
    <template v-if="pattern === 'floating-bubbles' || pattern === 'fluid-blobs'">
      <div
        class="absolute inset-0 transition-transform duration-300 ease-out"
        :style="{
          transform: `translate3d(${parallaxOffsetX * -14}px, ${parallaxOffsetY * -10}px, 0)`,
        }"
      >
        <span
          v-for="b in bubbles"
          :key="b.id"
          class="portal-anim-bubble absolute bottom-0 rounded-full border backdrop-blur-[1px]"
          :class="
            isDark
              ? 'border-white/30 bg-white/15 shadow-lg shadow-primary-500/20'
              : 'border-primary-400/35 bg-primary-500/15 shadow-md shadow-primary-500/10'
          "
          :style="{
            left: b.left,
            width: `${b.size}px`,
            height: `${b.size}px`,
            '--bubble-dur': b.dur,
            '--bubble-delay': b.delay,
          }"
        />
      </div>
    </template>

    <!-- 2. Auto-Orbiting Bokeh Spheres (+ hover reactive scale/shift) -->
    <template v-else-if="pattern === 'orbital-bokeh'">
      <div
        class="absolute inset-0 transition-transform duration-500 ease-out"
        :style="{
          transform: `translate3d(${parallaxOffsetX * 20}px, ${parallaxOffsetY * 14}px, 0)`,
        }"
      >
        <span
          v-for="orb in bokehOrbs"
          :key="orb.id"
          class="portal-anim-bokeh absolute rounded-full blur-xl transition-transform duration-300"
          :class="orb.tone === 'primary' ? 'bg-primary-500/35' : 'bg-secondary-500/30'"
          :style="{
            left: orb.left,
            top: orb.top,
            width: `${orb.size}px`,
            height: `${orb.size}px`,
            '--bokeh-dur': orb.dur,
            '--bokeh-delay': orb.delay,
          }"
        />
      </div>
    </template>

    <!-- 3. Interactive Mouse-Tracking Spotlight Halo -->
    <template v-else-if="pattern === 'hover-spotlight'">
      <div
        class="absolute inset-0 transition-opacity duration-300"
        :style="{
          background: `radial-gradient(560px circle at ${pointerX}% ${pointerY}%, rgba(var(--color-primary-500), ${isHovering ? 0.38 : 0.2}), rgba(var(--color-secondary-500), ${isHovering ? 0.2 : 0.1}) 42%, transparent 72%)`,
        }"
      />
      <div
        class="absolute w-72 h-72 -translate-x-1/2 -translate-y-1/2 rounded-full border border-white/20 transition-all duration-150 ease-out"
        :style="{
          left: `${pointerX}%`,
          top: `${pointerY}%`,
          opacity: isHovering ? 0.65 : 0.22,
          transform: `translate(-50%, -50%) scale(${isHovering ? 1.08 : 0.9})`,
        }"
      />
    </template>

    <!-- 4. Interactive Parallax Depth Waves (Slimmer Hover Shift + Slow Auto Drift) -->
    <template v-else-if="pattern === 'parallax-waves'">
      <div class="absolute inset-x-0 bottom-0 h-[44%] opacity-90">
        <svg
          viewBox="0 0 1440 240"
          preserveAspectRatio="none"
          class="portal-anim-wave absolute inset-0 w-[108%] -left-[4%] h-full transition-transform duration-300 ease-out"
          :style="{
            transform: `translate3d(${parallaxOffsetX * -18}px, ${parallaxOffsetY * 8}px, 0)`,
          }"
        >
          <path
            d="M0 95 C280 25 540 165 840 90 C1120 25 1290 120 1440 68 L1440 240 L0 240 Z"
            fill="rgb(var(--color-primary-500))"
            :fill-opacity="isDark ? 0.2 : 0.12"
          />
        </svg>

        <svg
          viewBox="0 0 1440 240"
          preserveAspectRatio="none"
          class="absolute inset-0 w-[108%] -left-[4%] h-full transition-transform duration-300 ease-out"
          :style="{
            transform: `translate3d(${parallaxOffsetX * 24}px, ${parallaxOffsetY * -10}px, 0)`,
          }"
        >
          <path
            d="M0 145 C315 198 570 92 895 145 C1150 188 1300 118 1440 140 L1440 240 L0 240 Z"
            fill="rgb(var(--color-secondary-500))"
            :fill-opacity="isDark ? 0.28 : 0.18"
          />
        </svg>

        <svg
          viewBox="0 0 1440 240"
          preserveAspectRatio="none"
          class="absolute inset-0 w-[108%] -left-[4%] h-full transition-transform duration-200 ease-out"
          :style="{
            transform: `translate3d(${parallaxOffsetX * -32}px, ${parallaxOffsetY * 12}px, 0)`,
          }"
        >
          <path
            d="M0 192 C285 156 595 224 940 180 C1195 150 1340 196 1440 176 L1440 240 L0 240 Z"
            fill="rgb(var(--color-primary-600))"
            :fill-opacity="isDark ? 0.36 : 0.24"
          />
        </svg>
      </div>
    </template>

    <!-- 5. Rotating Spiral Vortex Aura + Mouse Drift -->
    <template v-else-if="pattern === 'spiral-vortex'">
      <div
        class="absolute right-[8%] top-1/2 -translate-y-1/2 w-[360px] h-[360px] transition-transform duration-500 ease-out"
        :style="{
          transform: `translate3d(${parallaxOffsetX * 22}px, calc(-50% + ${parallaxOffsetY * 16}px), 0)`,
        }"
      >
        <div
          class="portal-anim-spin w-full h-full rounded-full border border-dashed opacity-30"
          :class="isDark ? 'border-white/50' : 'border-primary-500/45'"
        />
        <div
          class="portal-anim-spin absolute inset-12 rounded-full border opacity-35"
          :class="isDark ? 'border-primary-400/50' : 'border-secondary-500/45'"
        />
      </div>
    </template>

    <!-- 6. Mouse-Hover Spider Constellation Node Highlights -->
    <template v-else-if="pattern === 'spider-web'">
      <div
        class="absolute inset-0 transition-opacity duration-200"
        :style="{
          background: `radial-gradient(360px circle at ${pointerX}% ${pointerY}%, rgba(var(--color-primary-500), ${isHovering ? 0.24 : 0.08}), transparent 68%)`,
        }"
      />
    </template>

    <!-- 7. Subtle Light Shift for Geometric Prism Beams -->
    <template v-else-if="pattern === 'prism-beams'">
      <div
        class="absolute inset-0 transition-transform duration-500 ease-out"
        :style="{
          transform: `translate3d(${parallaxOffsetX * 14}px, 0, 0)`,
        }"
      />
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

interface Props {
  pattern?: string;
  isDark?: boolean;
  disabled?: boolean;
}

withDefaults(defineProps<Props>(), {
  pattern: 'mesh-glow',
  isDark: false,
  disabled: false,
});

const layerRef = ref<HTMLElement | null>(null);
const pointerX = ref(50);
const pointerY = ref(42);
const isHovering = ref(false);

const parallaxOffsetX = computed(() => (pointerX.value - 50) / 50);
const parallaxOffsetY = computed(() => (pointerY.value - 50) / 50);

const bubbles = [
  { id: 1, left: '6%', size: 22, dur: '9s', delay: '0s' },
  { id: 2, left: '15%', size: 38, dur: '13s', delay: '1.8s' },
  { id: 3, left: '24%', size: 16, dur: '8s', delay: '0.7s' },
  { id: 4, left: '36%', size: 46, dur: '15s', delay: '2.4s' },
  { id: 5, left: '49%', size: 24, dur: '10.5s', delay: '0.4s' },
  { id: 6, left: '61%', size: 34, dur: '12s', delay: '3.1s' },
  { id: 7, left: '72%', size: 18, dur: '8.5s', delay: '1.3s' },
  { id: 8, left: '83%', size: 42, dur: '14s', delay: '2.9s' },
  { id: 9, left: '92%', size: 26, dur: '11s', delay: '0.9s' },
];

const bokehOrbs = [
  { id: 1, left: '8%', top: '14%', size: 130, dur: '13s', delay: '0s', tone: 'primary' },
  { id: 2, left: '28%', top: '58%', size: 170, dur: '16s', delay: '1.5s', tone: 'secondary' },
  { id: 3, left: '54%', top: '20%', size: 145, dur: '14s', delay: '0.8s', tone: 'primary' },
  { id: 4, left: '74%', top: '52%', size: 185, dur: '17s', delay: '2.2s', tone: 'secondary' },
  { id: 5, left: '86%', top: '16%', size: 120, dur: '12s', delay: '1.1s', tone: 'primary' },
];

let attachedTarget: HTMLElement | null = null;

const handlePointerMove = (e: PointerEvent) => {
  if (!attachedTarget) return;
  const rect = attachedTarget.getBoundingClientRect();
  if (rect.width <= 0 || rect.height <= 0) return;
  pointerX.value = Math.max(0, Math.min(100, ((e.clientX - rect.left) / rect.width) * 100));
  pointerY.value = Math.max(0, Math.min(100, ((e.clientY - rect.top) / rect.height) * 100));
  isHovering.value = true;
};

const handlePointerLeave = () => {
  isHovering.value = false;
  pointerX.value = 50;
  pointerY.value = 42;
};

onMounted(() => {
  const parent = layerRef.value?.parentElement || null;
  if (!parent) return;
  attachedTarget = parent;
  parent.addEventListener('pointermove', handlePointerMove, { passive: true });
  parent.addEventListener('pointerleave', handlePointerLeave, { passive: true });
});

onBeforeUnmount(() => {
  if (!attachedTarget) return;
  attachedTarget.removeEventListener('pointermove', handlePointerMove);
  attachedTarget.removeEventListener('pointerleave', handlePointerLeave);
  attachedTarget = null;
});
</script>
