export interface PortalValuePillar {
  index: string;
  title: string;
  description: string;
}

export interface PortalTestimonialItem {
  initials: string;
  name: string;
  role: string;
  quote: string;
}

export const usePortalHighlights = () => {
  const pillars: PortalValuePillar[] = [
    {
      index: '01',
      title: 'Direct Hiring Channels',
      description:
        'Connect directly with verified employers publishing active openings without middlemen or stale reposts.',
    },
    {
      index: '02',
      title: 'Single-Profile Applications',
      description:
        'Apply cleanly with your saved candidate profile, structured resume builder, and screening answers.',
    },
    {
      index: '03',
      title: 'Transparent Stage Tracking',
      description:
        'Follow every interview invite, stage update, and hiring decision straight from your workspace.',
    },
    {
      index: '04',
      title: 'Verified Organizations',
      description:
        'Every company profile on the portal is reviewed to protect candidate privacy and application quality.',
    },
  ];

  const testimonials: PortalTestimonialItem[] = [
    {
      initials: 'JS',
      name: 'Priya Sharma',
      role: 'Senior Frontend Engineer',
      quote:
        'Applying took minutes using my saved resume profile, and I could track each interview round in real time.',
    },
    {
      initials: 'MD',
      name: 'Marcus Davis',
      role: 'Talent Acquisition Lead',
      quote:
        'Reviewing applicants and scheduling structured interviews inside one workspace cut our hiring cycle in half.',
    },
    {
      initials: 'AL',
      name: 'Ananya Verma',
      role: 'Operations Manager',
      quote:
        'Clean role filters and verified company listings made finding the right hybrid leadership opening effortless.',
    },
  ];

  return {
    pillars,
    testimonials,
  };
};
