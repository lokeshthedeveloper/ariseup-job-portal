export type SectionWidthPreset =
  | ''
  | 'inherit'
  | 'full'
  | 'fluid'
  | 'wide'
  | 'boxed'
  | 'standard'
  | 'contained'
  | 'narrow'
  | 'compact';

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
  link_color?: string;
  border_color?: string;
  font_family?: string;
  heading_font_size?: string;
  heading_weight?: string;
  body_font_size?: string;
  border_width?: string;
  border_style?: string;
  border_radius?: string;
  card_layout?: '' | 'framed' | 'wide-card' | 'split-card' | 'open';
  card_width?: '' | 'full' | 'wide' | 'medium' | 'compact';
  card_padding?: '' | 'compact' | 'standard' | 'spacious';
  card_shadow?: '' | 'none' | 'sm' | 'md' | 'lg' | 'xl';
  card_bg_color?: string;
  card_border_color?: string;
  card_border_width?: string;
  card_border_style?: string;
  card_border_radius?: string;
  section_image?: string;
  section_image_size?: 'sm' | 'md' | 'lg' | 'full' | 'cover' | 'contain' | 'backdrop' | '';
  section_image_fit?: 'cover' | 'contain' | '';
  logo_alignment?: 'left' | 'center';
  header_height?: 'compact' | 'standard' | 'tall';
  nav_position?: 'left' | 'center' | 'right';
  button_style?: 'solid' | 'outline' | 'pill' | 'sharp';
  sticky_header?: boolean;
  border_shadow?: 'none' | 'border' | 'shadow';
  column_layout?: '2_col' | '3_col' | '4_col';
  show_footer_logo?: boolean;
  show_social_links?: boolean;
  orientation?: 'horizontal' | 'vertical';
  active_link_style?: 'underline' | 'pill' | 'bar';
  hover_style?: 'color' | 'bg' | 'lift';
  font_size?: 'sm' | 'md' | 'lg';
  item_spacing?: 'tight' | 'normal' | 'relaxed';
  mobile_menu_style?: 'drawer' | 'dropdown' | 'fullscreen';
  text_alignment?: '' | 'left' | 'center';
  content_width?: SectionWidthPreset;
  media_position?: 'left' | 'right' | 'background' | 'none';
  section_height?: 'compact' | 'standard' | 'tall';
  search_position?: 'bottom' | 'top' | 'inline' | 'right';
  input_style?: 'rounded' | 'square' | 'pill';
  search_layout?:
    'row' | 'stacked' | 'filter_matrix' | 'tabbed_explorer' | 'split_assistant' | 'compact_strip';
  form_layout?: 'split' | 'centered' | 'wide';
  card_style?: 'elevated' | 'bordered' | 'flat' | 'glass';
  sidebar_position?: 'left' | 'right' | 'top';
  stats_layout?: 'grid_4' | 'grid_2' | 'compact_strip';
  nav_style?: 'pills' | 'tabs' | 'list';
  columns?: string | number;
  icon_layout?: 'top' | 'left' | 'numbered';
  layout_mode?: 'grid' | 'list' | 'compact' | 'featured_slider';
  author_layout?: 'bottom' | 'top_badge' | 'side';
  alignment?: 'left' | 'center' | 'split';
  spacing?: 'compact' | 'standard' | 'spacious';
  filter_position?: 'top' | 'left';
  show_badges?: boolean;
  show_industry_pills?: boolean;
  position?: 'left' | 'right';
  sidebar_width?: 'compact' | 'standard' | 'wide';
  show_role_links?: boolean;
  collapsible?: boolean;
  logo_size?: 'small' | 'medium' | 'large';
  banner_pattern?: string;
  show_categories_grid?: boolean;
  show_trust_strip?: boolean;
  show_trending_tags?: boolean;
  show_secondary_cta?: boolean;
  jobs_limit?: number;
  companies_limit?: number;
  enable_slider?: boolean;
  [key: string]: any;
}

export interface ThemeComponent {
  id?: number;
  slug: string;
  name?: string;
  theme_id?: number | null;
  theme_slug?: string | null;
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
    logo_size?: 'small' | 'medium' | 'large';
    home_banner_image?: string | null;
    home_banner_pattern?: string | null;
    font_family?: string;
    layout_structure?: string;
    default_locale?: string;
    supported_locales?: string[];
    header_config?: Record<string, any> | null;
    footer_config?: Record<string, any> | null;
    registration_form_config?: Record<string, any> | null;
    theme_page_mappings?: Record<string, string> | null;
    seo_defaults?: Record<string, any> | null;
    nav_pages?: Array<{
      title: string;
      slug: string;
      show_in_header?: boolean;
      show_in_footer?: boolean;
    }>;
  };
  enabled_features?: string[];
  auth_settings?: {
    enable_google_login: boolean;
    enable_linkedin_login: boolean;
    enable_email_password_login: boolean;
    global_google_enabled: boolean;
    global_linkedin_enabled: boolean;
    global_email_password_enabled: boolean;
    discovery_globally_enabled: boolean;
    company_discovery_enabled: boolean;
    allow_candidate_sharing_options?: boolean;
  };
  theme: {
    id: number;
    name: string;
    slug: string;
  };
  components: Record<string, ThemeComponent>;
  is_preview?: boolean;
  cached_at: string;
}

export interface ThemeConfigResponse {
  success: boolean;
  message: string;
  data: ThemeConfig | null;
}
