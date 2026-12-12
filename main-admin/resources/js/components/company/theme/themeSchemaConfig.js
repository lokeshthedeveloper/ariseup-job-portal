export const STRUCTURAL_FIELD_KEYS = [
  'logo_alignment',
  'header_height',
  'nav_position',
  'button_style',
  'sticky_header',
  'border_shadow',
  'column_layout',
  'show_footer_logo',
  'show_social_links',
  'orientation',
  'active_link_style',
  'hover_style',
  'font_size',
  'item_spacing',
  'mobile_menu_style',
  'text_alignment',
  'content_width',
  'media_position',
  'section_height',
  'search_position',
  'input_style',
  'search_layout',
  'form_layout',
  'card_style',
  'sidebar_position',
  'stats_layout',
  'nav_style',
  'columns',
  'icon_layout',
  'layout_mode',
  'author_layout',
  'alignment',
  'spacing',
  'filter_position',
  'show_badges',
  'show_industry_pills',
  'position',
  'sidebar_width',
  'show_role_links',
  'collapsible',
  'logo_size',
  'banner_pattern',
  'show_categories_grid',
  'show_trust_strip',
  'show_trending_tags',
  'show_secondary_cta',
  'jobs_limit',
  'companies_limit',
  'enable_slider',
];

export const LOGO_SIZE_OPTIONS = [
  { value: 'small', label: 'Small', hint: 'Compact header & badges' },
  { value: 'medium', label: 'Medium', hint: 'Standard balanced scale' },
  { value: 'large', label: 'Large', hint: 'Prominent brand mark' },
];

export const HOME_BANNER_PATTERNS = [
  {
    value: 'auto',
    label: 'Theme Auto Pattern',
    desc: 'Uses the selected theme signature pattern',
  },
  {
    value: 'mesh-glow',
    label: 'Aurora Mesh Glow',
    desc: 'Layered primary & secondary radial gradients',
  },
  {
    value: 'geometric-grid',
    label: 'Blueprint Grid',
    desc: 'Precision architectural lines in brand tones',
  },
  {
    value: 'diagonal-stripes',
    label: 'Diagonal Accent',
    desc: 'Crisp angled energy bars & gradient sheen',
  },
  {
    value: 'dot-matrix',
    label: 'Micro Dot Matrix',
    desc: 'Clean modern SaaS dotted backdrop',
  },
  {
    value: 'topographic-waves',
    label: 'Topographic Waves',
    desc: 'Organic curved waves tinted with brand hues',
  },
  {
    value: 'duotone-rings',
    label: 'Concentric Rings',
    desc: 'Executive halo arcs blending primary & secondary',
  },
  {
    value: 'solid-minimal',
    label: 'Clean Soft Wash',
    desc: 'Restrained linear wash with minimal texture',
  },
];

export const componentFeatureSchemas = {
  header: {
    has_heading: true,
    has_subheading: false,
    has_button: true,
    has_secondary_button: true,
    has_link_color: true,
    heading_label: 'Portal Logo / Brand Title',
    button_label: 'Primary Sign Up Button Text',
    secondary_button_label: 'Login Link Text',
  },
  footer: {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    has_copyright: true,
    has_link_color: true,
    heading_label: 'Footer Brand Title',
    subheading_label: 'Footer About / Description',
  },
  sidebar: {
    has_heading: true,
    has_subheading: false,
    has_button: false,
    has_link_color: true,
    heading_label: 'Sidebar Title',
  },
  navigation: {
    has_heading: true,
    has_subheading: false,
    has_button: false,
    has_link_color: true,
    heading_label: 'Navigation Title',
  },
  'hero-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_secondary_button: true,
    heading_label: 'Hero Headline',
    subheading_label: 'Hero Subtitle',
    button_label: 'Primary CTA Text',
    secondary_button_label: 'Secondary CTA Text',
  },
  hero: {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_secondary_button: true,
    heading_label: 'Hero Headline',
    subheading_label: 'Hero Subtitle',
    button_label: 'Primary CTA Text',
    secondary_button_label: 'Secondary CTA Text',
  },
  'banner-with-search-job-form': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    has_search_inputs: false,
    heading_label: 'Categories Heading Text',
    subheading_label: 'Categories Subtitle',
  },
  'why-choose-us': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    heading_label: 'Section Heading Text',
    subheading_label: 'Section Description Text',
  },
  testimonial: {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    heading_label: 'Testimonials Heading Text',
    subheading_label: 'Testimonials Subheading Text',
  },
  'ready-to-get-started': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_secondary_button: true,
    heading_label: 'Callout Title',
    subheading_label: 'Callout Description',
    button_label: 'Primary CTA Button Text',
    secondary_button_label: 'Secondary CTA Button Text',
  },
  'featured-companies': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    heading_label: 'Section Title',
    subheading_label: 'Section Subtitle',
  },
  'employee-login': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Candidate Login Heading',
    subheading_label: 'Candidate Login Subtitle',
    button_label: 'Sign In Button Text',
  },
  'employee-registration': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Candidate Registration Heading',
    subheading_label: 'Candidate Registration Subtitle',
    button_label: 'Create Account Button Text',
  },
  'employee-dashboard': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    heading_label: 'Dashboard Header Title',
    subheading_label: 'Dashboard Header Subtitle',
  },
  'jobs-listing': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Jobs Directory Heading',
    subheading_label: 'Jobs Directory Subtitle',
    button_label: 'Search Submit Text',
  },
  'job-details': {
    has_heading: false,
    has_subheading: false,
    has_button: true,
    button_label: 'Apply Action Button Text',
  },
  'company-listings': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    heading_label: 'Company Directory Heading',
    subheading_label: 'Company Directory Subtitle',
  },
  'candidate-profile': {
    has_heading: false,
    has_subheading: false,
    has_button: true,
    button_label: 'Resume Download Button',
  },
  'employer-login': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Employer Login Heading',
    subheading_label: 'Employer Login Subtitle',
    button_label: 'Employer Sign In Button',
  },
  'employer-registration': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Employer Registration Heading',
    subheading_label: 'Employer Registration Subtitle',
    button_label: 'Employer Register Button',
  },
  'employer-dashboard': {
    has_heading: true,
    has_subheading: false,
    has_button: false,
    heading_label: 'Employer Workspace Label',
  },
  'pricing-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Pricing Page Heading',
    subheading_label: 'Pricing Page Subtitle',
    button_label: 'Plan Select Button Text',
  },
  'blog-section': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    heading_label: 'Blog Index Heading',
    subheading_label: 'Blog Index Subtitle',
  },
  'about-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'About Page Heading',
    subheading_label: 'About Page Subtitle',
    button_label: 'About Primary CTA',
  },
  'contact-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Contact Page Heading',
    subheading_label: 'Contact Page Subtitle',
    button_label: 'Submit Form Button Text',
  },
  'resume-services-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    heading_label: 'Resume Services Heading',
    subheading_label: 'Resume Services Subtitle',
    button_label: 'Order Package Button Text',
  },
};

const CTRL_BUTTON_STYLE = {
  key: 'button_style',
  label: 'Button Shape',
  type: 'select',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'solid', label: 'Solid Rounded' },
    { value: 'pill', label: 'Full Pill' },
    { value: 'outline', label: 'Outlined' },
    { value: 'sharp', label: 'Sharp Square' },
  ],
};

const CTRL_INPUT_STYLE = {
  key: 'input_style',
  label: 'Input Field Style',
  type: 'select',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'rounded', label: 'Soft Rounded' },
    { value: 'pill', label: 'Pill Rounded' },
    { value: 'square', label: 'Sharp Square' },
  ],
};

const CTRL_CARD_STYLE = {
  key: 'card_style',
  label: 'Card Appearance',
  type: 'select',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'elevated', label: 'Elevated Shadow' },
    { value: 'bordered', label: 'Crisp Bordered' },
    { value: 'flat', label: 'Flat Subtle' },
    { value: 'glass', label: 'Translucent Glass' },
  ],
};

const CTRL_SPACING = {
  key: 'spacing',
  label: 'Section Vertical Spacing',
  type: 'select',
  default: 'standard',
  options: [
    { value: 'compact', label: 'Compact' },
    { value: 'standard', label: 'Standard' },
    { value: 'spacious', label: 'Spacious' },
  ],
};

const CTRL_TEXT_ALIGNMENT = {
  key: 'text_alignment',
  label: 'Heading & Subheading Alignment',
  type: 'select',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'left', label: 'Left Aligned' },
    { value: 'center', label: 'Centered' },
  ],
};

const CTRL_CONTENT_WIDTH = {
  key: 'content_width',
  label: 'Section Width Class',
  type: 'select',
  default: '',
  options: [
    { value: '', label: 'Inherit Portal Layout' },
    { value: 'full', label: 'Full Width (100%)' },
    { value: 'fluid', label: 'Fluid Width (1600px)' },
    { value: 'wide', label: 'Wide Width (1440px)' },
    { value: 'boxed', label: 'Boxed Framed (1280px)' },
    { value: 'standard', label: 'Standard Container (1280px)' },
    { value: 'contained', label: 'Contained Width (1152px)' },
    { value: 'narrow', label: 'Narrow Width (896px)' },
    { value: 'compact', label: 'Compact Width (768px)' },
  ],
};

const CTRL_COLUMNS = {
  key: 'columns',
  label: 'Grid Columns',
  type: 'select',
  default: '3',
  options: [
    { value: '2', label: '2 Columns' },
    { value: '3', label: '3 Columns' },
    { value: '4', label: '4 Columns' },
  ],
};

const CTRL_LOGO_SIZE = {
  key: 'logo_size',
  label: 'Logo Display Size',
  type: 'select',
  default: 'medium',
  options: [
    { value: 'small', label: 'Small' },
    { value: 'medium', label: 'Medium' },
    { value: 'large', label: 'Large' },
  ],
};

const CTRL_BANNER_PATTERN = {
  key: 'banner_pattern',
  label: 'Fallback Color Pattern',
  type: 'select',
  default: 'auto',
  options: [
    { value: 'auto', label: 'Theme Signature Auto' },
    { value: 'mesh-glow', label: 'Aurora Mesh Glow' },
    { value: 'geometric-grid', label: 'Blueprint Grid' },
    { value: 'diagonal-stripes', label: 'Diagonal Accent' },
    { value: 'dot-matrix', label: 'Micro Dot Matrix' },
    { value: 'topographic-waves', label: 'Topographic Waves' },
    { value: 'duotone-rings', label: 'Concentric Rings' },
    { value: 'solid-minimal', label: 'Clean Soft Wash' },
  ],
};

export const componentStructuralControls = {
  header: [
    CTRL_CONTENT_WIDTH,
    CTRL_LOGO_SIZE,
    {
      key: 'logo_alignment',
      label: 'Logo Position',
      type: 'select',
      default: 'left',
      options: [
        { value: 'left', label: 'Left Aligned' },
        { value: 'center', label: 'Centered Logo' },
      ],
    },
    {
      key: 'header_height',
      label: 'Header Height',
      type: 'select',
      default: 'standard',
      options: [
        { value: 'compact', label: 'Compact' },
        { value: 'standard', label: 'Standard' },
        { value: 'tall', label: 'Spacious Tall' },
      ],
    },
    {
      key: 'nav_position',
      label: 'Links Alignment',
      type: 'select',
      default: 'center',
      options: [
        { value: 'left', label: 'Left' },
        { value: 'center', label: 'Center' },
        { value: 'right', label: 'Right' },
      ],
    },
    CTRL_BUTTON_STYLE,
    {
      key: 'border_shadow',
      label: 'Border & Shadow',
      type: 'select',
      default: 'border',
      options: [
        { value: 'border', label: 'Subtle Border' },
        { value: 'shadow', label: 'Elevated Shadow' },
        { value: 'none', label: 'Flat Seamless' },
      ],
    },
    {
      key: 'mobile_menu_style',
      label: 'Mobile Menu Style',
      type: 'select',
      default: 'dropdown',
      options: [
        { value: 'dropdown', label: 'Inline Dropdown' },
        { value: 'drawer', label: 'Side Slide Drawer' },
        { value: 'fullscreen', label: 'Fullscreen Overlay' },
      ],
    },
    { key: 'sticky_header', label: 'Sticky Top Header', type: 'checkbox', default: true },
  ],
  footer: [
    CTRL_CONTENT_WIDTH,
    {
      key: 'column_layout',
      label: 'Footer Columns',
      type: 'select',
      default: '3_col',
      options: [
        { value: '2_col', label: '2 Columns' },
        { value: '3_col', label: '3 Columns (Brand + Links)' },
        { value: '4_col', label: '4 Columns (Full Matrix)' },
      ],
    },
    { key: 'show_footer_logo', label: 'Show Footer Logo', type: 'checkbox', default: true },
    CTRL_LOGO_SIZE,
    { key: 'show_social_links', label: 'Show Social Icons', type: 'checkbox', default: true },
  ],
  sidebar: [
    {
      key: 'position',
      label: 'Sidebar Position',
      type: 'select',
      default: 'left',
      options: [
        { value: 'left', label: 'Left Edge' },
        { value: 'right', label: 'Right Edge' },
      ],
    },
    {
      key: 'sidebar_width',
      label: 'Sidebar Width',
      type: 'select',
      default: 'standard',
      options: [
        { value: 'compact', label: 'Compact (14rem)' },
        { value: 'standard', label: 'Standard (16rem)' },
        { value: 'wide', label: 'Wide (18rem)' },
      ],
    },
    { key: 'collapsible', label: 'Start Collapsed to Rail', type: 'checkbox', default: true },
    { key: 'show_role_links', label: 'Show Portal Switch Links', type: 'checkbox', default: true },
  ],
  navigation: [
    CTRL_CONTENT_WIDTH,
    {
      key: 'orientation',
      label: 'Orientation',
      type: 'select',
      default: 'horizontal',
      options: [
        { value: 'horizontal', label: 'Horizontal Strip' },
        { value: 'vertical', label: 'Vertical Stack' },
      ],
    },
    {
      key: 'active_link_style',
      label: 'Link Highlight Style',
      type: 'select',
      default: 'underline',
      options: [
        { value: 'underline', label: 'Bottom Underline' },
        { value: 'pill', label: 'Pill Chip' },
        { value: 'bar', label: 'Side Accent Bar' },
      ],
    },
    {
      key: 'hover_style',
      label: 'Hover Effect',
      type: 'select',
      default: 'color',
      options: [
        { value: 'color', label: 'Accent Color' },
        { value: 'bg', label: 'Surface Pill' },
        { value: 'lift', label: 'Subtle Lift' },
      ],
    },
    {
      key: 'font_size',
      label: 'Label Size',
      type: 'select',
      default: 'md',
      options: [
        { value: 'sm', label: 'Small' },
        { value: 'md', label: 'Medium' },
        { value: 'lg', label: 'Large' },
      ],
    },
    {
      key: 'item_spacing',
      label: 'Link Spacing',
      type: 'select',
      default: 'normal',
      options: [
        { value: 'tight', label: 'Tight' },
        { value: 'normal', label: 'Balanced' },
        { value: 'relaxed', label: 'Relaxed' },
      ],
    },
  ],
  'hero-section': [
    CTRL_TEXT_ALIGNMENT,
    {
      key: 'content_width',
      label: 'Section Width Class',
      type: 'select',
      default: '',
      options: CTRL_CONTENT_WIDTH.options,
    },
    {
      key: 'section_height',
      label: 'Hero Height',
      type: 'select',
      default: 'standard',
      options: [
        { value: 'compact', label: 'Compact' },
        { value: 'standard', label: 'Standard' },
        { value: 'tall', label: 'Tall Spotlight' },
      ],
    },
    CTRL_BANNER_PATTERN,
    CTRL_BUTTON_STYLE,
    {
      key: 'show_trending_tags',
      label: 'Show Trending Search Tags',
      type: 'checkbox',
      default: true,
    },
    {
      key: 'show_secondary_cta',
      label: 'Show Browse Companies CTA',
      type: 'checkbox',
      default: true,
    },
  ],
  'banner-with-search-job-form': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    {
      key: 'show_categories_grid',
      label: 'Show Browse by Category Grid',
      type: 'checkbox',
      default: true,
    },
    {
      key: 'show_trust_strip',
      label: 'Show Partner Logo Trust Strip',
      type: 'checkbox',
      default: true,
    },
    CTRL_CARD_STYLE,
    {
      key: 'section_height',
      label: 'Section Padding Height',
      type: 'select',
      default: 'standard',
      options: [
        { value: 'compact', label: 'Compact' },
        { value: 'standard', label: 'Standard' },
        { value: 'tall', label: 'Tall' },
      ],
    },
  ],
  'why-choose-us': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    CTRL_COLUMNS,
    {
      key: 'icon_layout',
      label: 'Icon & Badge Position',
      type: 'select',
      default: 'top',
      options: [
        { value: 'top', label: 'Top Badge' },
        { value: 'left', label: 'Left Side' },
        { value: 'numbered', label: 'Numbered Index' },
      ],
    },
    CTRL_CARD_STYLE,
    CTRL_SPACING,
  ],
  testimonial: [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    {
      key: 'layout_mode',
      label: 'Display Mode',
      type: 'select',
      default: 'grid',
      options: [
        { value: 'grid', label: 'Multi-Column Grid' },
        { value: 'featured_slider', label: 'Horizontal Carousel Strip' },
        { value: 'compact', label: 'Stacked List' },
      ],
    },
    {
      key: 'author_layout',
      label: 'Author Info Layout',
      type: 'select',
      default: 'bottom',
      options: [
        { value: 'bottom', label: 'Footer Strip' },
        { value: 'top_badge', label: 'Top Header Badge' },
        { value: 'side', label: 'Compact Inline' },
      ],
    },
    CTRL_CARD_STYLE,
    CTRL_SPACING,
  ],
  'featured-companies': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    CTRL_COLUMNS,
    CTRL_LOGO_SIZE,
    {
      key: 'companies_limit',
      label: 'Number of Companies to Show',
      type: 'number',
      min: 1,
      max: 24,
      default: 8,
    },
    {
      key: 'enable_slider',
      label: 'Show Companies as Slider Carousel',
      type: 'checkbox',
      default: false,
    },
    {
      key: 'show_industry_pills',
      label: 'Show Industry Filter Pills',
      type: 'checkbox',
      default: true,
    },
    { key: 'show_badges', label: 'Show Verified Badges', type: 'checkbox', default: true },
    CTRL_CARD_STYLE,
    CTRL_SPACING,
  ],
  'ready-to-get-started': [
    CTRL_CONTENT_WIDTH,
    {
      key: 'alignment',
      label: 'CTA Content Alignment',
      type: 'select',
      default: 'center',
      options: [
        { value: 'center', label: 'Centered Stack' },
        { value: 'split', label: 'Split Left Text / Right CTA' },
        { value: 'left', label: 'Left Aligned' },
      ],
    },
    CTRL_BUTTON_STYLE,
    CTRL_SPACING,
  ],
  'employee-login': [
    CTRL_CONTENT_WIDTH,
    {
      key: 'form_layout',
      label: 'Auth Layout Mode',
      type: 'select',
      default: 'split',
      options: [
        { value: 'split', label: 'Two-Column Split' },
        { value: 'centered', label: 'Centered Card Only' },
        { value: 'wide', label: 'Wide Split View' },
      ],
    },
    {
      key: 'media_position',
      label: 'Brand Info Position',
      type: 'select',
      default: 'right',
      options: [
        { value: 'right', label: 'Left Info / Right Form' },
        { value: 'left', label: 'Left Form / Right Info' },
        { value: 'none', label: 'Hide Side Info' },
      ],
    },
    CTRL_CARD_STYLE,
    CTRL_INPUT_STYLE,
    CTRL_BUTTON_STYLE,
  ],
  'employee-dashboard': [
    CTRL_CONTENT_WIDTH,
    {
      key: 'sidebar_position',
      label: 'Workspace Menu Position',
      type: 'select',
      default: 'left',
      options: [
        { value: 'left', label: 'Left Sidebar' },
        { value: 'right', label: 'Right Sidebar' },
        { value: 'top', label: 'Top Bar' },
      ],
    },
    {
      key: 'stats_layout',
      label: 'Metrics Grid',
      type: 'select',
      default: 'grid_4',
      options: [
        { value: 'grid_4', label: '4 Columns Desktop' },
        { value: 'grid_2', label: '2 Columns Balanced' },
        { value: 'compact_strip', label: 'Compact Strip' },
      ],
    },
    {
      key: 'nav_style',
      label: 'Sidebar Link Style',
      type: 'select',
      default: 'pills',
      options: [
        { value: 'pills', label: 'Rounded Pills' },
        { value: 'tabs', label: 'Bottom Tabs' },
        { value: 'list', label: 'Minimal List' },
      ],
    },
    CTRL_CARD_STYLE,
  ],
  'jobs-listing': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    {
      key: 'layout_mode',
      label: 'Card View Style',
      type: 'select',
      default: 'grid',
      options: [
        { value: 'grid', label: 'Multi-Column Cards' },
        { value: 'list', label: 'Full-Width List Rows' },
        { value: 'compact', label: 'Compact Cards' },
      ],
    },
    CTRL_COLUMNS,
    {
      key: 'filter_position',
      label: 'Additional Filter Bar',
      type: 'select',
      default: 'top',
      options: [
        { value: 'top', label: 'Top Toolbar' },
        { value: 'left', label: 'Left Sidebar Panel (Directory)' },
      ],
    },
    {
      key: 'jobs_limit',
      label: 'Number of Jobs to Show (Home)',
      type: 'number',
      min: 1,
      max: 24,
      default: 6,
    },
    {
      key: 'enable_slider',
      label: 'Show Jobs as Slider Carousel',
      type: 'checkbox',
      default: false,
    },
    {
      key: 'show_industry_pills',
      label: 'Show Category Filter Pills (Home)',
      type: 'checkbox',
      default: true,
    },
    { key: 'show_badges', label: 'Show Urgent / Featured Badges', type: 'checkbox', default: true },
    CTRL_CARD_STYLE,
    CTRL_INPUT_STYLE,
    CTRL_SPACING,
  ],
  'job-details': [
    CTRL_CONTENT_WIDTH,
    CTRL_CARD_STYLE,
    CTRL_INPUT_STYLE,
    CTRL_BUTTON_STYLE,
    CTRL_SPACING,
  ],
  'company-listings': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    {
      key: 'layout_mode',
      label: 'View Mode',
      type: 'select',
      default: 'grid',
      options: [
        { value: 'grid', label: 'Grid Cards' },
        { value: 'list', label: 'List View' },
      ],
    },
    CTRL_COLUMNS,
    CTRL_LOGO_SIZE,
    {
      key: 'show_industry_pills',
      label: 'Show Industry Filter Pills',
      type: 'checkbox',
      default: true,
    },
    { key: 'show_badges', label: 'Show Verified Badges', type: 'checkbox', default: true },
    CTRL_CARD_STYLE,
    CTRL_SPACING,
  ],
  'candidate-profile': [CTRL_CONTENT_WIDTH, CTRL_CARD_STYLE, CTRL_BUTTON_STYLE, CTRL_SPACING],
  'employer-dashboard': [
    CTRL_CONTENT_WIDTH,
    {
      key: 'sidebar_position',
      label: 'Recruiter Nav Placement',
      type: 'select',
      default: 'left',
      options: [
        { value: 'left', label: 'Left Sidebar' },
        { value: 'right', label: 'Right Sidebar' },
        { value: 'top', label: 'Top Header Links' },
      ],
    },
    CTRL_CARD_STYLE,
  ],
  'pricing-section': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    CTRL_COLUMNS,
    CTRL_CARD_STYLE,
    CTRL_BUTTON_STYLE,
    CTRL_SPACING,
  ],
  'blog-section': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    {
      key: 'layout_mode',
      label: 'Articles Layout',
      type: 'select',
      default: 'grid',
      options: [
        { value: 'grid', label: 'Grid Cards' },
        { value: 'list', label: 'Editorial List' },
      ],
    },
    CTRL_COLUMNS,
    CTRL_CARD_STYLE,
    CTRL_SPACING,
  ],
  'about-section': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    {
      key: 'media_position',
      label: 'Image Alignment',
      type: 'select',
      default: 'left',
      options: [
        { value: 'left', label: 'Image Left' },
        { value: 'right', label: 'Image Right' },
        { value: 'none', label: 'Hide Image' },
      ],
    },
    CTRL_CARD_STYLE,
    CTRL_BUTTON_STYLE,
    CTRL_SPACING,
  ],
  'contact-section': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    {
      key: 'form_layout',
      label: 'Contact Page Layout',
      type: 'select',
      default: 'split',
      options: [
        { value: 'split', label: 'Info Sidebar + Form' },
        { value: 'centered', label: 'Centered Single Card' },
      ],
    },
    CTRL_CARD_STYLE,
    CTRL_INPUT_STYLE,
    CTRL_BUTTON_STYLE,
    CTRL_SPACING,
  ],
  'resume-services-section': [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    CTRL_COLUMNS,
    CTRL_CARD_STYLE,
    CTRL_INPUT_STYLE,
    CTRL_BUTTON_STYLE,
    CTRL_SPACING,
  ],
};

componentStructuralControls.hero = componentStructuralControls['hero-section'];
componentStructuralControls['employee-registration'] =
  componentStructuralControls['employee-login'];
componentStructuralControls['employer-login'] = componentStructuralControls['employee-login'];
componentStructuralControls['employer-registration'] =
  componentStructuralControls['employee-login'];

export const getComponentSchema = (slug) => {
  return (
    componentFeatureSchemas[slug] || {
      has_heading: true,
      has_subheading: true,
      has_button: true,
      heading_label: 'Heading Text',
      subheading_label: 'Subheading Text',
      button_label: 'Button Text',
    }
  );
};

export const getStructuralControls = (slug) => {
  return (
    componentStructuralControls[slug] || [
      CTRL_CONTENT_WIDTH,
      CTRL_TEXT_ALIGNMENT,
      CTRL_CARD_STYLE,
      CTRL_SPACING,
    ]
  );
};

export const defaultComponentSettings = {
  header: {
    heading_text: 'Company Portal',
    button_text: 'Sign Up',
    secondary_button_text: 'Login',
    is_visible: true,
  },
  footer: {
    heading_text: 'Company Portal',
    subheading_text: 'Connecting talent with verified employers across industries.',
    copyright_text: 'All rights reserved.',
    is_visible: true,
  },
  sidebar: { heading_text: 'Quick Rail', is_visible: true },
  navigation: { heading_text: 'Navigation', is_visible: true },
  'hero-section': {
    heading_text: 'Advance Your Career With Confidence',
    subheading_text:
      'Discover verified openings directly published by employers on our hiring portal.',
    button_text: 'Explore Jobs',
    secondary_button_text: 'Browse Companies',
    is_visible: true,
  },
  hero: {
    heading_text: 'Advance Your Career With Confidence',
    subheading_text:
      'Discover verified openings directly published by employers on our hiring portal.',
    button_text: 'Explore Jobs',
    secondary_button_text: 'Browse Companies',
    is_visible: true,
  },
  'banner-with-search-job-form': {
    heading_text: 'Browse by category',
    subheading_text: 'Explore verified hiring departments and open specialties.',
    is_visible: true,
  },
  'why-choose-us': {
    heading_text: 'Why Choose Us?',
    subheading_text: 'Simplified, transparent hiring built for real careers.',
    is_visible: true,
  },
  testimonial: {
    heading_text: 'What Our Users Say',
    subheading_text: 'Stories from professionals and hiring teams across the portal.',
    is_visible: true,
  },
  'ready-to-get-started': {
    heading_text: 'Ready to Get Started?',
    subheading_text: 'Create your account or publish an opening today.',
    button_text: 'Create Free Account',
    secondary_button_text: 'Browse Jobs',
    is_visible: true,
  },
  'featured-companies': {
    heading_text: 'Featured Companies',
    subheading_text: 'Verified employers actively hiring on our portal.',
    companies_limit: 8,
    enable_slider: false,
    show_industry_pills: true,
    is_visible: true,
  },
  'employee-login': {
    heading_text: 'Candidate Sign In',
    subheading_text: 'Sign in with your portal credentials to access saved jobs and applications.',
    button_text: 'Sign In',
    is_visible: true,
  },
  'employee-registration': {
    heading_text: 'Candidate Registration',
    subheading_text: 'Create your account once and manage applications seamlessly.',
    button_text: 'Create employee account',
    is_visible: true,
  },
  'employee-dashboard': {
    heading_text: 'Candidate Workspace',
    subheading_text: 'Manage your applications, saved jobs, interviews, and resume profile.',
    is_visible: true,
  },
  'jobs-listing': {
    heading_text: 'Open Job Opportunities',
    subheading_text: 'Explore curated positions published by verified employers.',
    button_text: 'Find Jobs',
    jobs_limit: 6,
    enable_slider: false,
    show_industry_pills: true,
    is_visible: true,
  },
  'job-details': { button_text: 'Apply with Your Profile', is_visible: true },
  'company-listings': {
    heading_text: 'Hiring Companies',
    subheading_text: 'Verified employers and client partners hiring across roles.',
    is_visible: true,
  },
  'candidate-profile': { button_text: 'Download Resume', is_visible: true },
  'employer-login': {
    heading_text: 'Employer Sign In',
    subheading_text: 'Access your hiring dashboard, job postings, and recruiter team.',
    button_text: 'Sign In as Employer',
    is_visible: true,
  },
  'employer-registration': {
    heading_text: 'Employer Registration',
    subheading_text: 'Create your hiring account to post jobs and screen candidates.',
    button_text: 'Create Employer Account',
    is_visible: true,
  },
  'employer-dashboard': { heading_text: 'Employer Workspace', is_visible: true },
  'pricing-section': {
    heading_text: 'Transparent Pricing Plans',
    subheading_text: 'Flexible packages for employers, candidates, and referral partners.',
    button_text: 'Get Started',
    is_visible: true,
  },
  'blog-section': {
    heading_text: 'Career Insights & Blog',
    subheading_text: 'Hiring guides, resume strategies, and career updates.',
    is_visible: true,
  },
  'about-section': {
    heading_text: 'About Our Portal',
    subheading_text: 'Connecting ambitious candidates with trusted employers and hiring teams.',
    button_text: 'Browse Open Jobs',
    is_visible: true,
  },
  'contact-section': {
    heading_text: 'Contact Support',
    subheading_text: 'Have questions about open roles or account access? Reach out below.',
    button_text: 'Send Message',
    is_visible: true,
  },
  'resume-services-section': {
    heading_text: 'Resume Writing Services',
    subheading_text: 'Professional ATS-ready resume crafting and narrative reviews.',
    button_text: 'Order Package',
    is_visible: true,
  },
};

export function getDefaultSettings(slug) {
  const base = {
    heading_text: '',
    subheading_text: '',
    button_text: '',
    secondary_button_text: '',
    search_placeholder: '',
    location_placeholder: '',
    copyright_text: '',
    is_visible: true,
    bg_color: '',
    text_color: '',
    heading_color: '',
    subheading_color: '',
    button_bg_color: '',
    button_text_color: '',
    link_color: '',
  };

  for (const ctrl of getStructuralControls(slug)) {
    base[ctrl.key] = ctrl.default;
  }

  const copy = defaultComponentSettings[slug] || {};
  return { ...base, ...copy };
}

export const previewRouteOptions = [
  { label: 'Home Landing (/)', path: '/' },
  { label: 'Jobs Directory (/jobs)', path: '/jobs' },
  { label: 'Hiring Companies (/companies)', path: '/companies' },
  { label: 'Pricing Plans (/pricing)', path: '/pricing' },
  { label: 'Career Blog (/blog)', path: '/blog' },
  { label: 'Resume Services (/resume-services)', path: '/resume-services' },
  { label: 'About Us (/about)', path: '/about' },
  { label: 'Contact Page (/contact)', path: '/contact' },
  { label: 'Candidate Login (/employee/login)', path: '/employee/login' },
  { label: 'Candidate Register (/employee/register)', path: '/employee/register' },
  { label: 'Employer Login (/employer/login)', path: '/employer/login' },
  { label: 'Employer Register (/employer/register)', path: '/employer/register' },
];

export const pageMappingKeys = [
  { key: 'job_list', label: 'Jobs Directory' },
  { key: 'job_details', label: 'Job Detail Page' },
  { key: 'blog_list', label: 'Blog Index' },
  { key: 'blog_details', label: 'Blog Article' },
  { key: 'pages_details', label: 'CMS Custom Page' },
  { key: 'pricing_list', label: 'Pricing Showcase' },
  { key: 'resume_writing_service', label: 'Resume Services' },
];
