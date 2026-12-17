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
  'show_header_card',
  'show_sidebar',
  'show_stats',
  'show_trend_chart',
  'show_work_mode_chart',
  'show_pipeline_funnel',
  'show_interviews',
  'show_applications',
  'show_recommended_jobs',
  'show_identity_card',
  'show_toolkit_card',
  'show_recent_jobs',
  'show_pulse',
  'show_team',
  'show_shortcuts',
  'font_family',
  'heading_font_size',
  'heading_weight',
  'body_font_size',
  'border_width',
  'border_style',
  'border_color',
  'border_radius',
  'section_image',
  'section_image_size',
  'section_image_fit',
  'card_layout',
  'card_width',
  'card_padding',
  'card_shadow',
  'card_bg_color',
  'card_border_color',
  'card_border_width',
  'card_border_style',
  'card_border_radius',
];

export const SECTION_FONT_FAMILY_OPTIONS = [
  { value: '', label: 'Inherit Portal Font' },
  { value: 'Plus Jakarta Sans', label: 'Plus Jakarta Sans' },
  { value: 'Inter', label: 'Inter' },
  { value: 'Poppins', label: 'Poppins' },
  { value: 'Roboto', label: 'Roboto' },
  { value: 'DM Sans', label: 'DM Sans' },
  { value: 'Outfit', label: 'Outfit' },
  { value: 'Merriweather', label: 'Merriweather (Serif)' },
  { value: 'Playfair Display', label: 'Playfair Display (Serif)' },
  { value: 'Lora', label: 'Lora (Serif)' },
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
    desc: 'Uses the selected theme signature backdrop',
  },
  {
    value: 'mesh-glow',
    label: 'Aurora Mesh Glow',
    desc: 'Soft glowing brand ambient poles',
  },
  {
    value: 'silk-sweep',
    label: 'Right-Wing Wave Curve',
    desc: 'Clean left canvas with glossy right vertical wave',
  },
  {
    value: 'layered-ocean',
    label: 'Ocean Swell Horizon',
    desc: 'Four cascading sea-crest wave layers',
  },
  {
    value: 'dual-crest',
    label: 'Opposing Corner Capes',
    desc: 'Diagonal top-left & bottom-right wave corners',
  },
  {
    value: 'auroral-ribbons',
    label: 'Crossing Diagonal Ribbons',
    desc: 'Intersecting transparent ribbons across the frame',
  },
  {
    value: 'duotone-rings',
    label: 'Concentric Sonar Rings',
    desc: 'Deep contrast backdrop with orbital halo rings',
  },
  {
    value: 'solid-minimal',
    label: 'Clean Soft Wash',
    desc: 'Minimalist pastel wash with zero distracting shapes',
  },
  {
    value: 'pearl-crest',
    label: 'Side Arch Curtain',
    desc: 'Left vertical sweeping arch leaving right clean',
  },
  {
    value: 'floating-bubbles',
    label: 'Auto-Floating Bubbles',
    desc: 'Luminous bubbles rising continuously across hero',
    badge: 'Auto Motion',
  },
  {
    value: 'hover-spotlight',
    label: 'Mouse Hover Spotlight',
    desc: 'Interactive aurora halo follows your cursor live',
    badge: 'Mouse Hover',
  },
  {
    value: 'parallax-waves',
    label: 'Hover Parallax Waves',
    desc: 'Multi-depth waves shift smoothly with pointer move',
    badge: 'Mouse Hover',
  },
  {
    value: 'orbital-bokeh',
    label: 'Orbiting Bokeh Spheres',
    desc: 'Soft glowing spheres drifting in smooth loops',
    badge: 'Auto Motion',
  },
  {
    value: 'prism-beams',
    label: 'Diagonal Prism Beams',
    desc: 'Criss-crossing translucent crystalline light rays',
  },
  {
    value: 'nordic-chevrons',
    label: 'Stepped Mosaic Bands',
    desc: 'Terraced angular geometric ribbons in brand tones',
  },
  {
    value: 'fluid-blobs',
    label: 'Liquid Hills & Bubbles',
    desc: 'Slim rolling curves paired with rising bubbles',
    badge: 'Auto Motion',
  },
  {
    value: 'spiral-vortex',
    label: 'Spiral Swirl Waves',
    desc: 'Delicate concentric spiral curves with soft spin glow',
    badge: 'Auto Motion',
  },
  {
    value: 'thin-flow',
    label: 'Whisper Thin Flow',
    desc: 'Ultra-thin layered silk flow lines weaving cleanly',
  },
  {
    value: 'spider-web',
    label: 'Spider Geometric Web',
    desc: 'Fine radial polygon threads illuminating on hover',
    badge: 'Mouse Hover',
  },
  {
    value: 'leaf-waves',
    label: 'Organic Leaf Veins',
    desc: 'Botanical curved leaf ribbons with delicate vein strokes',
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
    has_cards: true,
    has_showcase_card: true,
    has_section_image: true,
    section_image_label: 'Hero Banner Image Override',
    section_image_hint:
      'Optional section-specific hero background photo (overrides global home banner).',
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
    has_cards: true,
    has_showcase_card: true,
    has_section_image: true,
    section_image_label: 'Hero Banner Image Override',
    section_image_hint:
      'Optional section-specific hero background photo (overrides global home banner).',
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
    has_cards: true,
    has_section_image: true,
    section_image_label: 'Section Backdrop Image',
    section_image_hint: 'Optional subtle backdrop image behind the categories section.',
    heading_label: 'Categories Heading Text',
    subheading_label: 'Categories Subtitle',
  },
  'why-choose-us': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    has_cards: true,
    heading_label: 'Section Heading Text',
    subheading_label: 'Section Description Text',
  },
  testimonial: {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    has_cards: true,
    heading_label: 'Testimonials Heading Text',
    subheading_label: 'Testimonials Subheading Text',
  },
  'ready-to-get-started': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_secondary_button: true,
    has_cards: true,
    has_showcase_card: true,
    has_section_image: true,
    section_image_label: 'CTA Visual / Backdrop Image',
    section_image_hint: 'Optional image displayed beside the CTA block or as a subtle backdrop.',
    heading_label: 'Callout Title',
    subheading_label: 'Callout Description',
    button_label: 'Primary CTA Button Text',
    secondary_button_label: 'Secondary CTA Button Text',
  },
  'featured-companies': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    has_cards: true,
    heading_label: 'Section Title',
    subheading_label: 'Section Subtitle',
  },
  'employee-login': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_cards: true,
    has_showcase_card: true,
    has_section_image: true,
    section_image_label: 'Auth Workspace Showcase Image',
    section_image_hint: 'Displayed in the side info panel when two-column layout is enabled.',
    heading_label: 'Candidate Login Heading',
    subheading_label: 'Candidate Login Subtitle',
    button_label: 'Sign In Button Text',
  },
  'employee-registration': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_cards: true,
    has_showcase_card: true,
    has_section_image: true,
    section_image_label: 'Auth Workspace Showcase Image',
    section_image_hint: 'Displayed in the side info panel when two-column layout is enabled.',
    heading_label: 'Candidate Registration Heading',
    subheading_label: 'Candidate Registration Subtitle',
    button_label: 'Create Account Button Text',
  },
  'employee-dashboard': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    has_cards: true,
    heading_label: 'Dashboard Header Title',
    subheading_label: 'Dashboard Header Subtitle',
  },
  'jobs-listing': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_cards: true,
    heading_label: 'Jobs Directory Heading',
    subheading_label: 'Jobs Directory Subtitle',
    button_label: 'Search Submit Text',
  },
  'job-details': {
    has_heading: false,
    has_subheading: false,
    has_button: true,
    has_cards: true,
    has_showcase_card: true,
    button_label: 'Apply Action Button Text',
  },
  'company-listings': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    has_cards: true,
    heading_label: 'Company Directory Heading',
    subheading_label: 'Company Directory Subtitle',
  },
  'candidate-profile': {
    has_heading: false,
    has_subheading: false,
    has_button: true,
    has_cards: true,
    button_label: 'Resume Download Button',
  },
  'employer-login': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_cards: true,
    has_showcase_card: true,
    has_section_image: true,
    section_image_label: 'Employer Portal Showcase Image',
    section_image_hint: 'Displayed in the side portal info panel when split layout is active.',
    heading_label: 'Employer Login Heading',
    subheading_label: 'Employer Login Subtitle',
    button_label: 'Employer Sign In Button',
  },
  'employer-registration': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_cards: true,
    has_showcase_card: true,
    has_section_image: true,
    section_image_label: 'Employer Onboarding Image',
    section_image_hint: 'Displayed in the side portal info panel when split layout is active.',
    heading_label: 'Employer Registration Heading',
    subheading_label: 'Employer Registration Subtitle',
    button_label: 'Employer Register Button',
  },
  'employer-dashboard': {
    has_heading: true,
    has_subheading: false,
    has_button: false,
    has_cards: true,
    heading_label: 'Employer Workspace Label',
  },
  'pricing-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_cards: true,
    heading_label: 'Pricing Page Heading',
    subheading_label: 'Pricing Page Subtitle',
    button_label: 'Plan Select Button Text',
  },
  'blog-section': {
    has_heading: true,
    has_subheading: true,
    has_button: false,
    has_cards: true,
    heading_label: 'Blog Index Heading',
    subheading_label: 'Blog Index Subtitle',
  },
  'about-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_cards: true,
    has_showcase_card: true,
    has_section_image: true,
    section_image_label: 'About Feature Image Override',
    section_image_hint: 'Optional photo shown in the About page visual column.',
    heading_label: 'About Page Heading',
    subheading_label: 'About Page Subtitle',
    button_label: 'About Primary CTA',
  },
  'contact-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_cards: true,
    has_showcase_card: true,
    heading_label: 'Contact Page Heading',
    subheading_label: 'Contact Page Subtitle',
    button_label: 'Submit Form Button Text',
  },
  'resume-services-section': {
    has_heading: true,
    has_subheading: true,
    has_button: true,
    has_cards: true,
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
  label: 'Card Surface Variant',
  type: 'select',
  group: 'card',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'elevated', label: 'Elevated Shadow' },
    { value: 'bordered', label: 'Crisp Bordered' },
    { value: 'flat', label: 'Flat Subtle' },
    { value: 'glass', label: 'Translucent Glass' },
  ],
};

const CTRL_CARD_LAYOUT = {
  key: 'card_layout',
  label: 'Card Layout Mode',
  type: 'select',
  group: 'card',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'framed', label: 'Centered Floating Card' },
    { value: 'wide-card', label: 'Full-Span Card' },
    { value: 'split-card', label: 'Split Two-Column Card' },
    { value: 'open', label: 'Open Canvas (No Card)' },
  ],
};

const CTRL_CARD_WIDTH = {
  key: 'card_width',
  label: 'Card Width Constraint',
  type: 'select',
  group: 'card',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'full', label: 'Full Container (100%)' },
    { value: 'wide', label: 'Wide Card (1152px)' },
    { value: 'medium', label: 'Focused Center (896px)' },
    { value: 'compact', label: 'Compact Center (672px)' },
  ],
};

const CTRL_CARD_PADDING = {
  key: 'card_padding',
  label: 'Card Inner Padding',
  type: 'select',
  group: 'card',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'compact', label: 'Compact' },
    { value: 'standard', label: 'Standard' },
    { value: 'spacious', label: 'Spacious' },
  ],
};

const CTRL_CARD_SHADOW = {
  key: 'card_shadow',
  label: 'Card Elevation Shadow',
  type: 'select',
  group: 'card',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'none', label: 'None (Flat)' },
    { value: 'sm', label: 'Subtle (SM)' },
    { value: 'md', label: 'Balanced (MD)' },
    { value: 'lg', label: 'Elevated (LG)' },
    { value: 'xl', label: 'Deep Floating (XL)' },
  ],
};

const CTRL_CARD_BORDER_WIDTH = {
  key: 'card_border_width',
  label: 'Card Border Width',
  type: 'select',
  group: 'card',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: '0px', label: 'None (0px)' },
    { value: '1px', label: 'Thin (1px)' },
    { value: '2px', label: 'Medium (2px)' },
    { value: '4px', label: 'Thick (4px)' },
  ],
};

const CTRL_CARD_BORDER_STYLE = {
  key: 'card_border_style',
  label: 'Card Border Style',
  type: 'select',
  group: 'card',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'solid', label: 'Solid Line' },
    { value: 'dashed', label: 'Dashed' },
    { value: 'dotted', label: 'Dotted' },
    { value: 'double', label: 'Double Line' },
  ],
};

const CTRL_CARD_BORDER_RADIUS = {
  key: 'card_border_radius',
  label: 'Card Corner Radius',
  type: 'select',
  group: 'card',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: '0px', label: 'Sharp (0px)' },
    { value: '12px', label: 'Medium (12px)' },
    { value: '20px', label: 'Rounded (20px)' },
    { value: '32px', label: 'Soft XL (32px)' },
    { value: '44px', label: 'Pill Card (44px)' },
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
  group: 'media',
  default: 'auto',
  options: HOME_BANNER_PATTERNS.map((p) => ({ value: p.value, label: p.label })),
};

const CTRL_FONT_FAMILY = {
  key: 'font_family',
  label: 'Section Font Family',
  type: 'select',
  group: 'typography',
  default: '',
  options: SECTION_FONT_FAMILY_OPTIONS,
};

const CTRL_HEADING_FONT_SIZE = {
  key: 'heading_font_size',
  label: 'Heading Font Size',
  type: 'select',
  group: 'typography',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: '18px', label: 'XS (18px)' },
    { value: '22px', label: 'SM (22px)' },
    { value: '26px', label: 'MD (26px)' },
    { value: '30px', label: 'LG (30px)' },
    { value: '36px', label: 'XL (36px)' },
    { value: '44px', label: '2XL (44px)' },
    { value: '52px', label: 'Display (52px)' },
    { value: '64px', label: 'Hero (64px)' },
  ],
};

const CTRL_HEADING_WEIGHT = {
  key: 'heading_weight',
  label: 'Heading Weight',
  type: 'select',
  group: 'typography',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: '500', label: 'Medium (500)' },
    { value: '600', label: 'Semibold (600)' },
    { value: '700', label: 'Bold (700)' },
    { value: '800', label: 'Extra Bold (800)' },
    { value: '900', label: 'Black (900)' },
  ],
};

const CTRL_BODY_FONT_SIZE = {
  key: 'body_font_size',
  label: 'Body / Subtitle Font Size',
  type: 'select',
  group: 'typography',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: '12px', label: 'XS (12px)' },
    { value: '13px', label: 'SM (13px)' },
    { value: '14px', label: 'Standard (14px)' },
    { value: '16px', label: 'Base (16px)' },
    { value: '18px', label: 'Large (18px)' },
    { value: '20px', label: 'Lead (20px)' },
  ],
};

const CTRL_BORDER_WIDTH = {
  key: 'border_width',
  label: 'Border Width',
  type: 'select',
  group: 'border',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: '0px', label: 'None (0px)' },
    { value: '1px', label: 'Thin (1px)' },
    { value: '2px', label: 'Medium (2px)' },
    { value: '4px', label: 'Thick (4px)' },
    { value: '6px', label: 'Heavy (6px)' },
  ],
};

const CTRL_BORDER_STYLE = {
  key: 'border_style',
  label: 'Border Style',
  type: 'select',
  group: 'border',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: 'solid', label: 'Solid Line' },
    { value: 'dashed', label: 'Dashed' },
    { value: 'dotted', label: 'Dotted' },
    { value: 'double', label: 'Double Line' },
  ],
};

const CTRL_BORDER_RADIUS = {
  key: 'border_radius',
  label: 'Corner Radius',
  type: 'select',
  group: 'border',
  default: '',
  options: [
    { value: '', label: 'Theme Default' },
    { value: '0px', label: 'Sharp (0px)' },
    { value: '8px', label: 'Subtle (8px)' },
    { value: '16px', label: 'Rounded (16px)' },
    { value: '24px', label: 'Soft (24px)' },
    { value: '32px', label: 'Pill / Deep (32px)' },
  ],
};

const CTRL_BANNER_IMAGE_SIZE = {
  key: 'section_image_size',
  label: 'Image Fit Mode',
  type: 'select',
  group: 'media',
  default: '',
  options: [
    { value: '', label: 'Auto Cover' },
    { value: 'cover', label: 'Cover Fill' },
    { value: 'contain', label: 'Fit Inside (Contain)' },
  ],
};

const CTRL_MEDIA_IMAGE_SIZE = {
  key: 'section_image_size',
  label: 'Image Display Size',
  type: 'select',
  group: 'media',
  default: '',
  options: [
    { value: '', label: 'Auto' },
    { value: 'sm', label: 'Small (160px)' },
    { value: 'md', label: 'Medium (240px)' },
    { value: 'lg', label: 'Large (340px)' },
    { value: 'full', label: 'Full Frame' },
  ],
};

const CTRL_CTA_IMAGE_SIZE = {
  key: 'section_image_size',
  label: 'Image Size & Placement',
  type: 'select',
  group: 'media',
  default: '',
  options: [
    { value: '', label: 'Side Visual (Medium)' },
    { value: 'sm', label: 'Side Visual (Small)' },
    { value: 'lg', label: 'Side Visual (Large)' },
    { value: 'backdrop', label: 'Full Section Backdrop' },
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
    CTRL_SPACING,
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
    CTRL_SPACING,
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
    CTRL_SPACING,
    {
      key: 'show_header_card',
      label: 'Workspace Header Banner',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_sidebar',
      label: 'Navigation Sidebar / Menu',
      type: 'visibility_toggle',
      default: 'auto',
    },
    { key: 'show_stats', label: 'KPI Summary Cards', type: 'visibility_toggle', default: 'auto' },
    {
      key: 'show_trend_chart',
      label: '7-Day Activity Trend Graph',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_work_mode_chart',
      label: 'Work Mode Demand Chart',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_pipeline_funnel',
      label: 'Application Stage Funnel',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_interviews',
      label: 'Upcoming Interviews Schedule',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_applications',
      label: 'My Applications & Offers List',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_recommended_jobs',
      label: 'Recommended Jobs List',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_identity_card',
      label: 'Account Details Card',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_toolkit_card',
      label: 'Career Toolkit Spotlight Card',
      type: 'visibility_toggle',
      default: 'auto',
    },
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
    CTRL_SPACING,
    {
      key: 'show_header_card',
      label: 'Workspace Header Banner',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_sidebar',
      label: 'Navigation Sidebar / Menu',
      type: 'visibility_toggle',
      default: 'auto',
    },
    { key: 'show_stats', label: 'KPI Summary Cards', type: 'visibility_toggle', default: 'auto' },
    {
      key: 'show_recent_jobs',
      label: 'Recent Job Postings Table',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_trend_chart',
      label: '7-Day Velocity Trend Chart',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_work_mode_chart',
      label: 'Work Mode Share Chart',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_pipeline_funnel',
      label: 'ATS Pipeline Stage Funnel',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_interviews',
      label: 'Upcoming Interviews Schedule',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_pulse',
      label: 'Hiring Workspace Pulse Card',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_team',
      label: 'Recruiter Team & Credits Card',
      type: 'visibility_toggle',
      default: 'auto',
    },
    {
      key: 'show_shortcuts',
      label: 'Recruitment Shortcuts Card',
      type: 'visibility_toggle',
      default: 'auto',
    },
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
  const base = componentStructuralControls[slug] || [
    CTRL_CONTENT_WIDTH,
    CTRL_TEXT_ALIGNMENT,
    CTRL_CARD_STYLE,
    CTRL_SPACING,
  ];
  const schema = getComponentSchema(slug);
  const resolved = [...base];
  const existingKeys = new Set(resolved.map((c) => c.key));

  const appendIfMissing = (ctrl) => {
    if (!existingKeys.has(ctrl.key)) {
      resolved.push(ctrl);
      existingKeys.add(ctrl.key);
    }
  };

  if (schema.has_section_image) {
    if (slug === 'hero-section' || slug === 'hero' || slug === 'banner-with-search-job-form') {
      appendIfMissing(CTRL_BANNER_IMAGE_SIZE);
    } else if (slug === 'ready-to-get-started') {
      appendIfMissing(CTRL_CTA_IMAGE_SIZE);
    } else {
      appendIfMissing(CTRL_MEDIA_IMAGE_SIZE);
    }
  }

  appendIfMissing(CTRL_FONT_FAMILY);
  if (schema.has_heading || slug === 'candidate-profile' || slug === 'job-details') {
    appendIfMissing(CTRL_HEADING_FONT_SIZE);
    appendIfMissing(CTRL_HEADING_WEIGHT);
  }
  if (slug !== 'navigation') {
    appendIfMissing(CTRL_BODY_FONT_SIZE);
  }

  appendIfMissing(CTRL_BORDER_WIDTH);
  appendIfMissing(CTRL_BORDER_STYLE);
  appendIfMissing(CTRL_BORDER_RADIUS);

  if (schema.has_cards) {
    if (schema.has_showcase_card) {
      appendIfMissing(CTRL_CARD_LAYOUT);
      appendIfMissing(CTRL_CARD_WIDTH);
    }
    appendIfMissing(CTRL_CARD_STYLE);
    appendIfMissing(CTRL_CARD_PADDING);
    appendIfMissing(CTRL_CARD_SHADOW);
    appendIfMissing(CTRL_CARD_BORDER_WIDTH);
    appendIfMissing(CTRL_CARD_BORDER_STYLE);
    appendIfMissing(CTRL_CARD_BORDER_RADIUS);
  }

  return resolved;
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
    border_color: '',
    font_family: '',
    heading_font_size: '',
    heading_weight: '',
    body_font_size: '',
    border_width: '',
    border_style: '',
    border_radius: '',
    card_layout: '',
    card_width: '',
    card_padding: '',
    card_shadow: '',
    card_bg_color: '',
    card_border_color: '',
    card_border_width: '',
    card_border_style: '',
    card_border_radius: '',
    section_image: '',
    section_image_size: '',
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
  { label: 'Privacy Policy (/privacy-policy)', path: '/privacy-policy' },
  { label: 'Candidate Login (/employee/login)', path: '/employee/login' },
  { label: 'Candidate Register (/employee/register)', path: '/employee/register' },
  { label: 'Employer Login (/employer/login)', path: '/employer/login' },
  { label: 'Employer Register (/employer/register)', path: '/employer/register' },
];

export const GLOBAL_CHROME_SLUGS = ['header', 'navigation', 'sidebar', 'footer'];

export const pageBuilderRoutes = [
  {
    path: '/',
    label: 'Home Landing',
    group: 'Public Website',
    description: 'Hero, search categories, open roles, featured employers & testimonials.',
    componentSlugs: [
      'hero-section',
      'hero',
      'slider',
      'banner-with-search-job-form',
      'jobs-listing',
      'why-choose-us',
      'featured-companies',
      'testimonial',
      'ready-to-get-started',
    ],
    mappingKeys: ['job_list'],
  },
  {
    path: '/jobs',
    label: 'Jobs Directory',
    group: 'Public Website',
    description: 'Filterable job board directory, search bar & job showcase cards.',
    componentSlugs: ['jobs-listing', 'job-details'],
    mappingKeys: ['job_list', 'job_details'],
  },
  {
    path: '/companies',
    label: 'Hiring Companies',
    group: 'Public Website',
    description: 'Public employer directory & featured companies showcase.',
    componentSlugs: ['company-listings', 'featured-companies'],
    mappingKeys: [],
  },
  {
    path: '/pricing',
    label: 'Pricing Plans',
    group: 'Public Website',
    description: 'Employer, candidate & referral subscription packages showcase.',
    componentSlugs: ['pricing-section'],
    mappingKeys: ['pricing_list'],
  },
  {
    path: '/blog',
    label: 'Career Blog',
    group: 'Public Website',
    description: 'Published articles listing & career insights layout.',
    componentSlugs: ['blog-section'],
    mappingKeys: ['blog_list', 'blog_details'],
  },
  {
    path: '/resume-services',
    label: 'Resume Services',
    group: 'Public Website',
    description: 'Resume writing service catalog & package cards.',
    componentSlugs: ['resume-services-section'],
    mappingKeys: ['resume_writing_service'],
  },
  {
    path: '/about',
    label: 'About Us',
    group: 'Public Website',
    description: 'Company overview, mission split section & platform story.',
    componentSlugs: ['about-section'],
    mappingKeys: ['pages_details'],
  },
  {
    path: '/contact',
    label: 'Contact Page',
    group: 'Public Website',
    description: 'Contact inquiry form layout & support information panel.',
    componentSlugs: ['contact-section'],
    mappingKeys: [],
  },
  {
    path: '/privacy-policy',
    label: 'Privacy Policy',
    group: 'Public Website',
    description: 'Tenant candidate privacy & consent policy overview.',
    componentSlugs: ['header', 'footer'],
    mappingKeys: [],
  },
  {
    path: '/employee/login',
    label: 'Candidate Login',
    group: 'Auth Portals',
    description: 'Candidate sign-in card, OTP flow & social auth buttons.',
    componentSlugs: ['employee-login'],
    mappingKeys: [],
  },
  {
    path: '/employee/register',
    label: 'Candidate Register',
    group: 'Auth Portals',
    description: 'Candidate onboarding signup fields, resume dropzone & privacy.',
    componentSlugs: ['employee-registration'],
    hasRegistrationConfig: true,
    mappingKeys: [],
  },
  {
    path: '/employer/login',
    label: 'Employer Login',
    group: 'Auth Portals',
    description: 'Recruiter & hiring team login portal layout.',
    componentSlugs: ['employer-login'],
    mappingKeys: [],
  },
  {
    path: '/employer/register',
    label: 'Employer Register',
    group: 'Auth Portals',
    description: 'Employer portal registration card & form controls.',
    componentSlugs: ['employer-registration'],
    mappingKeys: [],
  },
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

const buildSvgWaveUrl = (svg) => `url("data:image/svg+xml;utf8,${encodeURIComponent(svg)}")`;

export function getPatternPreviewStyle(
  patternKey,
  primaryColor = '#2563eb',
  secondaryColor = '#4f46e5',
) {
  const p = primaryColor || '#2563eb';
  const s = secondaryColor || '#4f46e5';

  switch (patternKey) {
    case 'silk-sweep':
    case 'geometric-grid':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M230 0 C252 38 220 70 165 96 L192 96 C246 70 274 38 254 0 Z" fill="${p}" opacity="0.22"/><path d="M256 0 C276 38 248 70 202 96 L224 96 C268 70 294 38 274 0 Z" fill="${s}" opacity="0.58"/><path d="M278 0 C296 38 274 70 238 96" fill="none" stroke="${p}" stroke-width="1.4" opacity="0.85"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'layered-ocean':
    case 'diagonal-stripes':
      return {
        backgroundColor: '#eff6ff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 58 C60 44 114 70 176 56 C236 42 282 64 320 52 L320 96 L0 96 Z" fill="${p}" opacity="0.16"/><path d="M0 70 C65 82 122 56 188 68 C246 80 286 58 320 66 L320 96 L0 96 Z" fill="${s}" opacity="0.34"/><path d="M0 82 C72 68 134 90 202 78 C256 68 292 84 320 76 L320 96 L0 96 Z" fill="${p}" opacity="0.65"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'dual-crest':
    case 'dot-matrix':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 0 L150 0 C104 20 54 14 0 28 Z" fill="${p}" opacity="0.72"/><path d="M0 0 L108 0 C72 14 38 10 0 18 Z" fill="${s}" opacity="0.55"/><path d="M168 96 L320 96 L320 66 C268 82 218 78 168 96 Z" fill="${s}" opacity="0.72"/><path d="M214 96 L320 96 L320 78 C280 86 246 88 214 96 Z" fill="${p}" opacity="0.82"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'auroral-ribbons':
    case 'tidal-lines':
    case 'topographic-waves':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 82 C100 32 215 72 320 18 L320 28 C215 82 100 42 0 92 Z" fill="${p}" opacity="0.55"/><path d="M0 24 C108 68 212 28 320 78 L320 86 C212 36 108 76 0 32 Z" fill="${s}" opacity="0.45"/><path d="M0 58 C110 38 210 66 320 44" fill="none" stroke="${p}" stroke-width="1.2" opacity="0.6"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'pearl-crest':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 0 L84 0 C60 32 60 64 84 96 L0 96 Z" fill="${p}" opacity="0.78"/><path d="M0 0 L56 0 C38 32 38 64 56 96 L0 96 Z" fill="${s}" opacity="0.72"/><path d="M98 0 C74 32 74 64 98 96" fill="none" stroke="${p}" stroke-width="1.2" opacity="0.4"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'floating-bubbles':
      return {
        backgroundImage: `linear-gradient(135deg, ${p} 0%, ${s} 100%)`,
      };
    case 'fluid-blobs':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M0 70 C54 46 108 82 166 56 C220 32 270 68 320 48 L320 96 L0 96 Z" fill="${p}" opacity="0.6"/><path d="M0 82 C70 60 142 90 218 70 C266 58 294 74 320 66 L320 96 L0 96 Z" fill="${s}" opacity="0.72"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'spiral-vortex':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><g fill="none" transform="translate(220 48)"><path d="M0 0 C8 -8 18 0 14 12 C9 25 -12 24 -22 10 C-34 -8 -18 -34 6 -34 C34 -34 48 -4 38 24 C26 52 -16 56 -44 36 C-72 15 -68 -36 -30 -54" stroke="${p}" stroke-width="1.4" opacity="0.78"/><path d="M-4 2 C2 -4 10 2 6 9 C2 16 -8 15 -14 5 C-22 -8 -8 -24 8 -22 C24 -20 34 2 24 18" stroke="${s}" stroke-width="1.2" opacity="0.65"/></g></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'thin-flow':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><g fill="none"><path d="M0 68 C78 44 152 84 236 52 C272 38 298 44 320 34" stroke="${p}" stroke-width="1.4" opacity="0.82"/><path d="M0 75 C82 54 156 88 240 58 C275 46 300 50 320 42" stroke="${s}" stroke-width="1.2" opacity="0.65"/><path d="M0 82 C88 62 162 92 244 65 C278 54 302 58 320 50" stroke="${p}" stroke-width="0.9" opacity="0.45"/><path d="M0 89 C95 72 170 96 250 72 C282 62 304 66 320 59" stroke="${s}" stroke-width="0.8" opacity="0.3"/></g></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'spider-web':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><g stroke="${p}" fill="none" stroke-width="0.85" opacity="0.48"><line x1="242" y1="42" x2="110" y2="0"/><line x1="242" y1="42" x2="180" y2="0"/><line x1="242" y1="42" x2="260" y2="0"/><line x1="242" y1="42" x2="320" y2="12"/><line x1="242" y1="42" x2="320" y2="68"/><line x1="242" y1="42" x2="275" y2="96"/><line x1="242" y1="42" x2="175" y2="96"/><line x1="242" y1="42" x2="95" y2="82"/><polygon points="220,26 248,22 268,36 264,56 236,64 214,50" stroke="${s}" opacity="0.65"/><polygon points="194,10 256,4 294,28 286,70 230,84 182,58" opacity="0.45"/></g><circle cx="242" cy="42" r="2.2" fill="${p}" opacity="0.85"/><circle cx="220" cy="26" r="1.6" fill="${s}" opacity="0.75"/><circle cx="268" cy="36" r="1.6" fill="${s}" opacity="0.75"/><circle cx="214" cy="50" r="1.6" fill="${p}" opacity="0.75"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'leaf-waves':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><path d="M18 96 C26 54 68 24 128 22 C108 58 68 82 18 96 Z" fill="${p}" opacity="0.24"/><path d="M18 96 C54 68 86 44 128 22" fill="none" stroke="${p}" stroke-width="1" opacity="0.6"/><path d="M225 96 C236 50 274 22 316 14 C306 54 274 82 225 96 Z" fill="${s}" opacity="0.34"/><path d="M225 96 C258 68 286 42 316 14" fill="none" stroke="${s}" stroke-width="1.1" opacity="0.65"/><path d="M254 96 C266 70 292 52 320 44 C312 72 288 88 254 96 Z" fill="${p}" opacity="0.52"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'hover-spotlight':
      return {
        backgroundColor: '#0f172a',
        backgroundImage: `radial-gradient(circle at 30% 45%, ${p}cc 0%, ${s}44 45%, transparent 72%)`,
      };
    case 'parallax-waves':
    case 'prisma-fold':
      return {
        backgroundColor: '#f1f5f9',
        backgroundImage: `linear-gradient(125deg, ${p}25 0%, #ffffff 55%, ${s}25 100%)`,
      };
    case 'orbital-bokeh':
      return {
        backgroundColor: '#0b1120',
        backgroundImage: `radial-gradient(circle at 75% 35%, ${s}44 0%, transparent 55%)`,
      };
    case 'prism-beams':
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><polygon points="0,96 72,0 104,0 32,96" fill="${p}" opacity="0.24"/><polygon points="108,96 184,0 220,0 144,96" fill="${s}" opacity="0.38"/><polygon points="218,96 292,0 320,0 264,96" fill="${p}" opacity="0.58"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'nordic-chevrons':
      return {
        backgroundColor: '#ffffff',
        backgroundImage: buildSvgWaveUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 96" preserveAspectRatio="none"><polygon points="0,72 80,44 160,72 240,44 320,72 320,82 240,54 160,82 80,54 0,82" fill="${p}" opacity="0.45"/><polygon points="0,84 80,58 160,84 240,58 320,84 320,96 0,96" fill="${s}" opacity="0.65"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'duotone-rings':
      return {
        backgroundColor: '#0f172a',
        backgroundImage: `radial-gradient(circle at 20% 50%, ${p}55 0%, transparent 55%), radial-gradient(circle at 80% 30%, ${s}55 0%, transparent 50%), repeating-radial-gradient(circle at 75% 50%, transparent 0, transparent 9px, ${s}33 10px, transparent 11px)`,
      };
    case 'solid-minimal':
      return {
        backgroundImage: `linear-gradient(135deg, ${p}22 0%, #ffffff 55%, ${s}22 100%)`,
      };
    case 'mesh-glow':
    case 'auto':
    default:
      return {
        backgroundColor: '#f8fafc',
        backgroundImage: `radial-gradient(circle at 18% 22%, ${p}50 0%, transparent 50%), radial-gradient(circle at 82% 78%, ${s}50 0%, transparent 52%), linear-gradient(135deg, ${p}12 0%, ${s}18 100%)`,
      };
  }
}
