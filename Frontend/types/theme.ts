export interface ComponentSettings {
  heading_text?: string;
  subheading_text?: string;
  button_text?: string;
  secondary_button_text?: string;
  search_placeholder?: string;
  location_placeholder?: string;
  copyright_text?: string;
  is_visible?: boolean;
  bg_color?: string;
  text_color?: string;
  heading_color?: string;
  subheading_color?: string;
  button_bg_color?: string;
  button_text_color?: string;
  [key: string]: any;
}

export interface ThemeComponent {
  slug: string;
  component_path: string;
  settings?: ComponentSettings | null;
}

export interface ThemeConfig {
  company: {
    id: number;
    name: string;
    logo: string | null;
    logo_url?: string | null;
    company_email?: string | null;
    website: string | null;
    subdomain: string | null;
    primary_color: string;
    secondary_color: string;
    portal_mode?: string;
    identity_mode?: string;
    allow_multiple_profiles_per_contact?: boolean;
    require_candidate_approval?: boolean;
    social_media_links?: Record<string, string | null> | null;
  };
  tenant_settings?: {
    favicon_path?: string | null;
    font_family?: string;
    layout_structure?: string;
    default_locale?: string;
    supported_locales?: string[];
    header_config?: Record<string, any> | null;
    footer_config?: Record<string, any> | null;
    registration_form_config?: Record<string, any> | null;
    theme_page_mappings?: Record<string, string> | null;
    nav_pages?: Array<{
      title: string;
      slug: string;
      show_in_header?: boolean;
      show_in_footer?: boolean;
    }>;
  };
  enabled_features?: string[];
  theme: {
    id: number;
    name: string;
    slug: string;
  };
  components: Record<string, ThemeComponent>;
  cached_at: string;
}

export interface ThemeConfigResponse {
  success: boolean;
  message: string;
  data: ThemeConfig | null;
}
