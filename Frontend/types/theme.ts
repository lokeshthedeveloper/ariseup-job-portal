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
    website: string | null;
    subdomain: string | null;
    primary_color: string;
    secondary_color: string;
  };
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
