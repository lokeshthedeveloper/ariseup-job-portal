export interface ThemeComponent {
  slug: string;
  component_path: string;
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
