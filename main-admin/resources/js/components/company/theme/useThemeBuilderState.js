import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useMutation } from '@tanstack/vue-query';
import api from '../../../utils/api';
import {
  HOME_BANNER_PATTERNS,
  getComponentSchema,
  getDefaultSettings,
  getPatternPreviewStyle,
} from './themeSchemaConfig';

export const THEME_BUILDER_PROPS = {
  themes: { type: Array, required: false, default: () => [] },
  components: { type: Array, required: false, default: () => [] },
  selectedTheme: { type: [Number, String], default: null },
  selectedComponents: { type: [Array, Object], default: () => ({}) },
  componentSettings: { type: [Array, Object], default: () => ({}) },
  primaryColor: { type: String, default: '#2563eb' },
  secondaryColor: { type: String, default: '#4f46e5' },
  tenantSetting: { type: Object, default: () => ({}) },
  canEdit: { type: Boolean, default: true },
  canManageForms: { type: Boolean, default: true },
  faviconPreviewUrl: { type: String, default: '' },
  faviconUploadUrl: { type: String, default: '' },
  faviconDeleteUrl: { type: String, default: '' },
  logoPreviewUrl: { type: String, default: '' },
  logoUploadUrl: { type: String, default: '' },
  logoDeleteUrl: { type: String, default: '' },
  homeBannerPreviewUrl: { type: String, default: '' },
  homeBannerUploadUrl: { type: String, default: '' },
  homeBannerDeleteUrl: { type: String, default: '' },
  sectionImageUploadUrl: { type: String, default: '' },
  sectionImageDeleteUrl: { type: String, default: '' },
  previewBaseUrl: { type: String, default: 'http://localhost' },
  previewTokenUrl: { type: String, default: '' },
  companyHost: { type: String, default: 'localhost' },
  companyName: { type: String, default: 'Company Portal' },
  submitUrl: { type: String, required: true },
};

/**
 * Shared state, uploads, persistence, and real-time iframe preview bridge for
 * both the classic Theme Selection screen and the split-screen Website Builder.
 */
export function useThemeBuilderState(props, options = {}) {
  const {
    isPreviewOpen = null,
    debounceMs = 150,
    scrollOnSave = true,
    onRouteSync = null,
  } = options;

  const internalSelectedComponents = ref({});
  const internalComponentSettings = ref({});
  const internalPrimaryColor = ref(props.primaryColor || '#2563eb');
  const internalSecondaryColor = ref(props.secondaryColor || '#4f46e5');
  const internalSelectedThemeId = ref(null);
  const internalFontFamily = ref('Plus Jakarta Sans');
  const internalLayoutStructure = ref('default');
  const internalFaviconUrl = ref('');
  const internalLogoUrl = ref('');
  const internalLogoSize = ref('medium');
  const internalHomeBannerUrl = ref('');
  const internalHomeBannerPattern = ref('auto');
  const faviconNotice = ref('');

  const internalHeaderConfig = ref({
    show_employer_menu: true,
    show_referral_menu: true,
    sticky_header: true,
  });
  const internalFooterConfig = ref({ tagline: '' });
  const internalRegistrationConfig = ref({
    show_profile_label: true,
    show_social_login: false,
    consent_note: '',
  });
  const internalPageMappings = ref({
    job_list: 'standard',
    job_details: 'standard',
    blog_list: 'cards',
    blog_details: 'standard',
    pages_details: 'standard',
    pricing_list: 'cards',
    resume_writing_service: 'cards',
  });

  const previewViewport = ref('desktop');
  const previewRoute = ref('/');
  const previewIframeSrc = ref('');
  const previewIframeRef = ref(null);
  const previewError = ref('');
  const previewBasePayload = ref(null);
  const previewCompanyData = ref(null);
  const previewEnabledFeatures = ref([]);

  const showApplyDefaultsModal = ref(false);
  const showRevertModal = ref(false);
  const lastSavedSnapshot = ref(null);

  const previewFrameWidthClass = computed(() => {
    if (previewViewport.value === 'mobile') return 'w-[390px] max-w-full';
    if (previewViewport.value === 'tablet') return 'w-[768px] max-w-full';
    return 'w-full';
  });

  const getThemeById = (themeId) => {
    if (!themeId) return null;
    return props.themes.find((t) => Number(t.id) === Number(themeId)) || null;
  };

  const activeBaseThemeName = computed(() => {
    const match = getThemeById(internalSelectedThemeId.value);
    return match ? match.name : 'None / Custom';
  });

  const activePatternLabel = computed(() => {
    const match = HOME_BANNER_PATTERNS.find((p) => p.value === internalHomeBannerPattern.value);
    return match ? match.label : internalHomeBannerPattern.value;
  });

  const activeColorFields = (slug) => {
    const schema = getComponentSchema(slug);
    const fields = [
      { key: 'bg_color', label: 'Background', fallback: '#ffffff' },
      { key: 'text_color', label: 'Body Text', fallback: '#334155' },
    ];
    if (schema.has_heading)
      fields.push({ key: 'heading_color', label: 'Heading', fallback: '#0f172a' });
    if (schema.has_subheading)
      fields.push({ key: 'subheading_color', label: 'Subtitle', fallback: '#475569' });
    if (schema.has_button) {
      fields.push({ key: 'button_bg_color', label: 'Button BG', fallback: '#2563eb' });
      fields.push({ key: 'button_text_color', label: 'Button Text', fallback: '#ffffff' });
    }
    if (schema.has_link_color)
      fields.push({ key: 'link_color', label: 'Links', fallback: '#2563eb' });
    fields.push({ key: 'border_color', label: 'Border', fallback: '#cbd5e1' });
    if (schema.has_cards) {
      fields.push({ key: 'card_bg_color', label: 'Card BG', fallback: '#ffffff' });
      fields.push({ key: 'card_border_color', label: 'Card Border', fallback: '#e2e8f0' });
    }
    return fields;
  };

  const getColorPickerValue = (val, fallback = '#ffffff') => {
    if (
      val &&
      typeof val === 'string' &&
      val.startsWith('#') &&
      (val.length === 7 || val.length === 4)
    ) {
      if (val.length === 4) return `#${val[1]}${val[1]}${val[2]}${val[2]}${val[3]}${val[3]}`;
      return val;
    }
    return fallback;
  };

  const patternStyleFor = (patternKey) =>
    getPatternPreviewStyle(patternKey, internalPrimaryColor.value, internalSecondaryColor.value);

  const buildCurrentStateObject = () => ({
    themeId: internalSelectedThemeId.value,
    primaryColor: internalPrimaryColor.value,
    secondaryColor: internalSecondaryColor.value,
    logoSize: internalLogoSize.value,
    homeBannerPattern: internalHomeBannerPattern.value,
    fontFamily: internalFontFamily.value,
    layoutStructure: internalLayoutStructure.value,
    headerConfig: internalHeaderConfig.value,
    footerConfig: internalFooterConfig.value,
    registrationConfig: internalRegistrationConfig.value,
    pageMappings: internalPageMappings.value,
    selectedComponents: internalSelectedComponents.value,
    componentSettings: internalComponentSettings.value,
  });

  const takeSnapshot = () => {
    lastSavedSnapshot.value = JSON.stringify(buildCurrentStateObject());
  };

  const hasUnsavedChanges = computed(() => {
    if (!lastSavedSnapshot.value) return false;
    return JSON.stringify(buildCurrentStateObject()) !== lastSavedSnapshot.value;
  });

  const confirmRevert = () => {
    if (lastSavedSnapshot.value) {
      const snap = JSON.parse(lastSavedSnapshot.value);
      internalSelectedThemeId.value = snap.themeId;
      internalPrimaryColor.value = snap.primaryColor;
      internalSecondaryColor.value = snap.secondaryColor;
      internalLogoSize.value = snap.logoSize || 'medium';
      internalHomeBannerPattern.value = snap.homeBannerPattern || 'auto';
      internalFontFamily.value = snap.fontFamily;
      internalLayoutStructure.value = snap.layoutStructure;
      internalHeaderConfig.value = snap.headerConfig;
      internalFooterConfig.value = snap.footerConfig;
      internalRegistrationConfig.value = snap.registrationConfig;
      internalPageMappings.value = snap.pageMappings;
      internalSelectedComponents.value = snap.selectedComponents;
      internalComponentSettings.value = snap.componentSettings;
    }
    showRevertModal.value = false;
  };

  const openApplyDefaultsModal = () => {
    showApplyDefaultsModal.value = true;
  };

  const openRevertModal = () => {
    showRevertModal.value = true;
  };

  const resetComponentDefaults = (component) => {
    internalComponentSettings.value[component.id] = getDefaultSettings(component.slug);
  };

  const confirmApplyDefaults = () => {
    props.components.forEach((c) => {
      resetComponentDefaults(c);
    });
    showApplyDefaultsModal.value = false;
  };

  const applyToAll = (themeId) => {
    if (!props.canEdit) return;
    internalSelectedThemeId.value = themeId;
    props.components.forEach((c) => {
      internalSelectedComponents.value[c.id] = themeId;
    });
  };

  const buildDraftRequestPayload = () => {
    const componentsPayload = {};
    const settingsPayload = {};

    props.components.forEach((c) => {
      const themeId = internalSelectedComponents.value[c.id];
      componentsPayload[c.id] = themeId !== null && themeId !== undefined ? Number(themeId) : null;
      if (internalComponentSettings.value[c.id]) {
        settingsPayload[c.id] = internalComponentSettings.value[c.id];
      }
    });

    const payload = {
      theme_id: internalSelectedThemeId.value ? Number(internalSelectedThemeId.value) : null,
      primary_color: internalPrimaryColor.value,
      secondary_color: internalSecondaryColor.value,
      logo_size: internalLogoSize.value,
      home_banner_pattern: internalHomeBannerPattern.value,
      font_family: internalFontFamily.value,
      layout_structure: internalLayoutStructure.value,
      header_config: internalHeaderConfig.value,
      footer_config: internalFooterConfig.value,
      theme_page_mappings: internalPageMappings.value,
      components: componentsPayload,
      component_settings: settingsPayload,
    };

    if (props.canManageForms) {
      payload.registration_form_config = internalRegistrationConfig.value;
    }

    return payload;
  };

  const buildLivePreviewConfigObject = () => {
    const baseTheme = getThemeById(internalSelectedThemeId.value) || {
      id: 0,
      name: 'Default Theme',
      slug: 'default-theme',
    };

    const componentsMap = {};
    props.components.forEach((c) => {
      const selectedId = internalSelectedComponents.value[c.id];
      const overrideTheme = selectedId ? getThemeById(selectedId) : null;
      const effectiveSlug = overrideTheme ? overrideTheme.slug : 'default-theme';

      componentsMap[c.slug] = {
        id: c.id,
        slug: c.slug,
        name: c.name,
        theme_id: selectedId ?? null,
        theme_slug: effectiveSlug,
        component_path: `${effectiveSlug}.components.${c.slug}`,
        settings: { ...(internalComponentSettings.value[c.id] || {}) },
      };
    });

    return {
      ...(previewBasePayload.value || {}),
      company: {
        ...(previewCompanyData.value || {}),
        name: previewCompanyData.value?.name || props.companyName,
        logo_url: internalLogoUrl.value || null,
        subdomain: previewCompanyData.value?.subdomain || props.companyHost,
        primary_color: internalPrimaryColor.value || '#2563eb',
        secondary_color: internalSecondaryColor.value || '#4f46e5',
      },
      tenant_settings: {
        ...(previewBasePayload.value?.tenant_settings || {}),
        favicon_path: internalFaviconUrl.value || null,
        logo_size: internalLogoSize.value || 'medium',
        home_banner_image: internalHomeBannerUrl.value || null,
        home_banner_pattern: internalHomeBannerPattern.value || 'auto',
        font_family: internalFontFamily.value,
        layout_structure: internalLayoutStructure.value,
        header_config: { ...internalHeaderConfig.value },
        footer_config: { ...internalFooterConfig.value },
        registration_form_config: { ...internalRegistrationConfig.value },
        theme_page_mappings: { ...internalPageMappings.value },
      },
      enabled_features: previewEnabledFeatures.value,
      theme: {
        id: baseTheme.id,
        name: baseTheme.name,
        slug: baseTheme.slug,
      },
      components: componentsMap,
      is_preview: true,
      cached_at: new Date().toISOString(),
    };
  };

  const toPlainClone = (value) => {
    try {
      return JSON.parse(JSON.stringify(value));
    } catch {
      return value;
    }
  };

  const getPreviewTargetOrigin = () => {
    const rawUrl = previewIframeSrc.value || props.previewBaseUrl || '';
    if (rawUrl) {
      try {
        const origin = new URL(rawUrl, window.location.origin).origin;
        if (origin && origin !== 'null') {
          return origin;
        }
      } catch {
        // Fallback to same-origin when URL parsing fails
      }
    }
    return window.location.origin;
  };

  const pushPreviewDraft = () => {
    if (!previewIframeRef.value?.contentWindow) return;
    const targetOrigin = getPreviewTargetOrigin();
    previewIframeRef.value.contentWindow.postMessage(
      {
        type: 'DEMO_PORTAL_THEME_PREVIEW',
        config: toPlainClone(buildLivePreviewConfigObject()),
      },
      targetOrigin,
    );
  };

  const navigatePreviewRoute = (targetPath = null) => {
    if (typeof targetPath === 'string' && targetPath.startsWith('/')) {
      previewRoute.value = targetPath;
    }
    if (!previewIframeRef.value?.contentWindow) {
      if (props.previewTokenUrl) {
        refreshLivePreview();
      }
      return;
    }
    previewIframeRef.value.contentWindow.postMessage(
      {
        type: 'DEMO_PORTAL_NAVIGATE',
        path: previewRoute.value,
      },
      getPreviewTargetOrigin(),
    );
  };

  const focusComponentInPreview = (slug) => {
    if (!slug || !previewIframeRef.value?.contentWindow) return;
    previewIframeRef.value.contentWindow.postMessage(
      {
        type: 'DEMO_PORTAL_FOCUS_COMPONENT',
        slug,
      },
      getPreviewTargetOrigin(),
    );
  };

  const { isPending: isGeneratingPreview, mutate: refreshLivePreview } = useMutation({
    mutationFn: async () => {
      if (!props.previewTokenUrl) return null;
      const response = await api.post(props.previewTokenUrl, buildDraftRequestPayload());
      return response.data;
    },
    onSuccess: async (data) => {
      previewError.value = '';
      if (data?.preview_token) {
        try {
          const res = await api.get(`/api/company/config/preview/${data.preview_token}`);
          if (res?.data?.data) {
            previewBasePayload.value = res.data.data;
            previewCompanyData.value = res.data.data.company || null;
            previewEnabledFeatures.value = res.data.data.enabled_features || [];
          }
        } catch {
          // Optional hydration fallback
        }
        const base = (props.previewBaseUrl || 'http://localhost').replace(/\/$/, '');
        const routePath = previewRoute.value === '/' ? '' : previewRoute.value;
        const hostParam = props.companyHost
          ? `&preview_host=${encodeURIComponent(props.companyHost)}`
          : '';
        previewIframeSrc.value = `${base}${routePath}?preview_token=${encodeURIComponent(data.preview_token)}${hostParam}`;
      }
    },
    onError: (err) => {
      previewError.value =
        err?.response?.data?.message || 'Unable to generate preview token right now.';
    },
  });

  const handleIframeMessage = (event) => {
    if (!event?.data || typeof event.data !== 'object') return;
    if (event.origin !== getPreviewTargetOrigin()) {
      return;
    }
    if (
      previewIframeRef.value?.contentWindow &&
      event.source !== previewIframeRef.value.contentWindow
    ) {
      return;
    }

    if (event.data.type === 'DEMO_PORTAL_PREVIEW_READY') {
      pushPreviewDraft();
      return;
    }

    if (event.data.type === 'DEMO_PORTAL_ROUTE_CHANGED' && typeof event.data.path === 'string') {
      previewRoute.value = event.data.path;
      if (typeof onRouteSync === 'function') {
        onRouteSync(event.data.path);
      }
    }
  };

  let previewTimer = null;
  watch(
    [
      internalSelectedThemeId,
      internalPrimaryColor,
      internalSecondaryColor,
      internalLogoUrl,
      internalLogoSize,
      internalHomeBannerUrl,
      internalHomeBannerPattern,
      internalFontFamily,
      internalLayoutStructure,
      internalFaviconUrl,
      internalHeaderConfig,
      internalFooterConfig,
      internalRegistrationConfig,
      internalPageMappings,
      internalSelectedComponents,
      internalComponentSettings,
    ],
    () => {
      if (isPreviewOpen && !isPreviewOpen.value) return;
      if (!previewIframeSrc.value) return;
      clearTimeout(previewTimer);
      previewTimer = setTimeout(pushPreviewDraft, debounceMs);
    },
    { deep: true },
  );

  onMounted(() => {
    window.addEventListener('message', handleIframeMessage);

    internalSelectedThemeId.value = props.selectedTheme ? Number(props.selectedTheme) : null;
    internalFontFamily.value = props.tenantSetting?.font_family || 'Plus Jakarta Sans';
    internalLayoutStructure.value = props.tenantSetting?.layout_structure || 'default';
    internalFaviconUrl.value = props.faviconPreviewUrl || '';
    internalLogoUrl.value = props.logoPreviewUrl || '';
    internalLogoSize.value = props.tenantSetting?.logo_size || 'medium';
    internalHomeBannerUrl.value = props.homeBannerPreviewUrl || '';
    internalHomeBannerPattern.value = props.tenantSetting?.home_banner_pattern || 'auto';

    if (
      props.tenantSetting?.header_config &&
      typeof props.tenantSetting.header_config === 'object'
    ) {
      internalHeaderConfig.value = {
        ...internalHeaderConfig.value,
        ...props.tenantSetting.header_config,
      };
    }
    if (
      props.tenantSetting?.footer_config &&
      typeof props.tenantSetting.footer_config === 'object'
    ) {
      internalFooterConfig.value = {
        ...internalFooterConfig.value,
        ...props.tenantSetting.footer_config,
      };
    }
    if (
      props.tenantSetting?.registration_form_config &&
      typeof props.tenantSetting.registration_form_config === 'object'
    ) {
      internalRegistrationConfig.value = {
        ...internalRegistrationConfig.value,
        ...props.tenantSetting.registration_form_config,
      };
    }
    if (
      props.tenantSetting?.theme_page_mappings &&
      typeof props.tenantSetting.theme_page_mappings === 'object'
    ) {
      internalPageMappings.value = {
        ...internalPageMappings.value,
        ...props.tenantSetting.theme_page_mappings,
      };
    }

    props.components.forEach((c) => {
      internalSelectedComponents.value[c.id] = null;

      const saved =
        props.componentSettings && !Array.isArray(props.componentSettings)
          ? props.componentSettings[c.id]
          : null;
      const defaults = getDefaultSettings(c.slug);

      internalComponentSettings.value[c.id] = {
        ...defaults,
        ...(saved && typeof saved === 'object' ? saved : {}),
      };
    });

    const headerComp = props.components.find((c) => c.slug === 'header');
    if (headerComp && internalComponentSettings.value[headerComp.id]) {
      const initialSticky =
        props.tenantSetting?.header_config?.sticky_header !== false &&
        internalComponentSettings.value[headerComp.id].sticky_header !== false;
      internalHeaderConfig.value.sticky_header = initialSticky;
      internalComponentSettings.value[headerComp.id].sticky_header = initialSticky;
    }

    if (props.selectedComponents && !Array.isArray(props.selectedComponents)) {
      for (const [componentId, themeId] of Object.entries(props.selectedComponents)) {
        internalSelectedComponents.value[componentId] = themeId !== null ? Number(themeId) : null;
      }
    }

    takeSnapshot();
    if (props.previewTokenUrl) {
      refreshLivePreview();
    }
  });

  onBeforeUnmount(() => {
    window.removeEventListener('message', handleIframeMessage);
    clearTimeout(previewTimer);
  });

  const headerComponentObj = computed(() => props.components.find((c) => c.slug === 'header'));
  watch(
    () => internalHeaderConfig.value.sticky_header,
    (val) => {
      const comp = headerComponentObj.value;
      if (
        comp &&
        internalComponentSettings.value[comp.id] &&
        internalComponentSettings.value[comp.id].sticky_header !== Boolean(val)
      ) {
        internalComponentSettings.value[comp.id].sticky_header = Boolean(val);
      }
    },
  );
  watch(
    () => {
      const comp = headerComponentObj.value;
      return comp ? internalComponentSettings.value[comp.id]?.sticky_header : undefined;
    },
    (val) => {
      if (typeof val === 'boolean' && internalHeaderConfig.value.sticky_header !== val) {
        internalHeaderConfig.value.sticky_header = val;
      }
    },
  );

  const { isPending: isUploadingFavicon, mutate: uploadFavicon } = useMutation({
    mutationFn: async (file) => {
      const formData = new FormData();
      formData.append('favicon', file);
      const response = await api.post(props.faviconUploadUrl, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      return response.data;
    },
    onSuccess: (data) => {
      if (data?.favicon_url) {
        internalFaviconUrl.value = data.favicon_url;
      }
      faviconNotice.value = data?.message || 'Favicon updated successfully.';
    },
    onError: (err) => {
      faviconNotice.value = err?.response?.data?.message || 'Failed to upload favicon.';
    },
  });

  const { isPending: isDeletingFavicon, mutate: deleteFavicon } = useMutation({
    mutationFn: async () => {
      const response = await api.delete(props.faviconDeleteUrl);
      return response.data;
    },
    onSuccess: (data) => {
      internalFaviconUrl.value = '';
      faviconNotice.value = data?.message || 'Favicon removed.';
    },
    onError: (err) => {
      faviconNotice.value = err?.response?.data?.message || 'Failed to remove favicon.';
    },
  });

  const onFaviconSelected = (event) => {
    const file = event.target?.files?.[0];
    if (file && props.faviconUploadUrl) {
      uploadFavicon(file);
    }
    if (event?.target) event.target.value = '';
  };

  const { isPending: isUploadingLogo, mutate: uploadLogo } = useMutation({
    mutationFn: async (file) => {
      const formData = new FormData();
      formData.append('logo', file);
      const response = await api.post(props.logoUploadUrl, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      return response.data;
    },
    onSuccess: (data) => {
      if (data?.logo_url) {
        internalLogoUrl.value = data.logo_url;
      }
      faviconNotice.value = data?.message || 'Company logo updated successfully.';
    },
    onError: (err) => {
      faviconNotice.value = err?.response?.data?.message || 'Failed to upload company logo.';
    },
  });

  const { isPending: isDeletingLogo, mutate: deleteLogo } = useMutation({
    mutationFn: async () => {
      const response = await api.delete(props.logoDeleteUrl);
      return response.data;
    },
    onSuccess: (data) => {
      internalLogoUrl.value = '';
      faviconNotice.value = data?.message || 'Company logo removed.';
    },
    onError: (err) => {
      faviconNotice.value = err?.response?.data?.message || 'Failed to remove company logo.';
    },
  });

  const onLogoSelected = (event) => {
    const file = event.target?.files?.[0];
    if (file && props.logoUploadUrl) {
      uploadLogo(file);
    }
    if (event?.target) event.target.value = '';
  };

  const { isPending: isUploadingBanner, mutate: uploadBanner } = useMutation({
    mutationFn: async (file) => {
      const formData = new FormData();
      formData.append('banner', file);
      const response = await api.post(props.homeBannerUploadUrl, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      return response.data;
    },
    onSuccess: (data) => {
      if (data?.home_banner_url) {
        internalHomeBannerUrl.value = data.home_banner_url;
      }
      faviconNotice.value = data?.message || 'Home banner image updated successfully.';
    },
    onError: (err) => {
      faviconNotice.value = err?.response?.data?.message || 'Failed to upload home banner.';
    },
  });

  const { isPending: isDeletingBanner, mutate: deleteHomeBanner } = useMutation({
    mutationFn: async () => {
      const response = await api.delete(props.homeBannerDeleteUrl);
      return response.data;
    },
    onSuccess: (data) => {
      internalHomeBannerUrl.value = '';
      faviconNotice.value = data?.message || 'Home banner image removed — using color pattern.';
    },
    onError: (err) => {
      faviconNotice.value = err?.response?.data?.message || 'Failed to remove home banner.';
    },
  });

  const onBannerSelected = (event) => {
    const file = event.target?.files?.[0];
    if (file && props.homeBannerUploadUrl) {
      uploadBanner(file);
    }
    if (event?.target) event.target.value = '';
  };

  const getSavedSectionImage = (componentId) => {
    if (!lastSavedSnapshot.value) return '';
    try {
      const snap = JSON.parse(lastSavedSnapshot.value);
      return snap?.componentSettings?.[componentId]?.section_image || '';
    } catch {
      return '';
    }
  };

  const uploadingSectionImageId = ref(null);

  const onSectionImageSelected = async (componentId, event) => {
    const file = event?.target?.files?.[0];
    if (event?.target) event.target.value = '';
    if (!file || !props.sectionImageUploadUrl || !props.canEdit) return;
    if (!internalComponentSettings.value[componentId]) return;

    uploadingSectionImageId.value = componentId;
    try {
      const formData = new FormData();
      formData.append('image', file);
      formData.append('component_id', String(componentId));
      const existingPath = internalComponentSettings.value[componentId].section_image || '';
      if (existingPath && existingPath !== getSavedSectionImage(componentId)) {
        formData.append('old_path', existingPath);
      }
      const response = await api.post(props.sectionImageUploadUrl, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      if (response?.data?.section_image_url) {
        internalComponentSettings.value[componentId].section_image =
          response.data.section_image_url;
        faviconNotice.value = response.data.message || 'Section image updated cleanly.';
      }
    } catch (err) {
      faviconNotice.value = err?.response?.data?.message || 'Failed to upload section image.';
    } finally {
      uploadingSectionImageId.value = null;
    }
  };

  const clearSectionImage = async (componentId) => {
    if (!props.canEdit || !internalComponentSettings.value[componentId]) return;
    const current = internalComponentSettings.value[componentId].section_image || '';
    const savedImage = getSavedSectionImage(componentId);
    internalComponentSettings.value[componentId].section_image = '';
    if (current && current !== savedImage && props.sectionImageDeleteUrl) {
      try {
        await api.delete(props.sectionImageDeleteUrl, {
          data: { path: current },
        });
      } catch {
        // Non-blocking cleanup failure; local draft is already cleared
      }
    }
  };

  const { isPending, isError, isSuccess, error, mutate, reset } = useMutation({
    mutationFn: async (payload) => {
      const response = await api.put(props.submitUrl, payload);
      return response.data;
    },
    onSuccess: () => {
      takeSnapshot();
      if (scrollOnSave) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
      setTimeout(() => {
        reset();
      }, 5000);
    },
    onError: () => {
      if (scrollOnSave) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    },
  });

  const dismissAlerts = () => {
    reset();
  };

  const savePreferences = () => {
    if (!props.canEdit) return;
    mutate(buildDraftRequestPayload());
  };

  return {
    internalSelectedComponents,
    internalComponentSettings,
    internalPrimaryColor,
    internalSecondaryColor,
    internalSelectedThemeId,
    internalFontFamily,
    internalLayoutStructure,
    internalFaviconUrl,
    internalLogoUrl,
    internalLogoSize,
    internalHomeBannerUrl,
    internalHomeBannerPattern,
    faviconNotice,
    internalHeaderConfig,
    internalFooterConfig,
    internalRegistrationConfig,
    internalPageMappings,
    previewViewport,
    previewRoute,
    previewIframeSrc,
    previewIframeRef,
    previewError,
    previewFrameWidthClass,
    activeBaseThemeName,
    activePatternLabel,
    activeColorFields,
    getThemeById,
    getColorPickerValue,
    patternStyleFor,
    showApplyDefaultsModal,
    showRevertModal,
    hasUnsavedChanges,
    openApplyDefaultsModal,
    openRevertModal,
    confirmApplyDefaults,
    confirmRevert,
    resetComponentDefaults,
    applyToAll,
    pushPreviewDraft,
    navigatePreviewRoute,
    focusComponentInPreview,
    refreshLivePreview,
    isGeneratingPreview,
    isUploadingFavicon,
    isDeletingFavicon,
    onFaviconSelected,
    deleteFavicon,
    isUploadingLogo,
    isDeletingLogo,
    onLogoSelected,
    deleteLogo,
    isUploadingBanner,
    isDeletingBanner,
    onBannerSelected,
    deleteHomeBanner,
    uploadingSectionImageId,
    onSectionImageSelected,
    clearSectionImage,
    isPending,
    isError,
    isSuccess,
    error,
    dismissAlerts,
    savePreferences,
  };
}
