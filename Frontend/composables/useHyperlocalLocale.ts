import { computed } from 'vue';

export type HyperlocalLang = 'en' | 'hi';

const DICTIONARY: Record<HyperlocalLang, Record<string, string>> = {
  en: {
    hubTitle: 'Find Job — Home & Local Services',
    hubSubtitle: 'Verified technicians, domestic helpers, and instant local work near you.',
    findHelpersBtn: 'Find Helpers & Local Jobs',
    reelsBtn: 'Work Reels',
    seekerDashBtn: 'Helper / Seeker Console',
    providerDashBtn: 'Hire / Provider Console',
    categoriesHeading: 'Home & Local Service Categories',
    availableNow: 'Available Right Now',
    allCategories: 'All Categories',
    useGps: 'Use My GPS Location',
    radiusLabel: 'Search Radius (km)',
    searchBtn: 'Search Nearby',
    requestConnect: 'Request to Connect',
    requestContact: 'Request to Contact (Private / Off-Hours)',
    requestPending: 'Request Pending Approval',
    contactLocked: 'Contact masked until accepted',
    openLocalJobs: 'Local Walk-In & Daily Tasks',
    pickJob: 'Pick / Accept Task',
    reelsHeading: 'Helper Work Reels',
    likeReel: 'Like',
    postReel: 'Publish Work Reel',
    seekerTitle: 'Service Helper Profile & Live Tasks',
    providerTitle: 'Service Provider / Household Hiring Console',
    corporateNoticeTitle: 'Hyperlocal Home Services Mode Is Inactive',
    corporateNoticeBody:
      'This portal runs in Corporate ERP (English-only) mode. Browse open corporate positions instead.',
  },
  hi: {
    hubTitle: 'काम खोजें — घरेलू और स्थानीय सेवाएं',
    hubSubtitle: 'अपने आस-पास सत्यापित कारीगर, घरेलू सहायक और तुरंत स्थानीय काम पाएं।',
    findHelpersBtn: 'सहायक और स्थानीय काम खोजें',
    reelsBtn: 'वर्क रील्स देखें',
    seekerDashBtn: 'हेल्पर / कामगार डैशबोर्ड',
    providerDashBtn: 'ग्राहक / नियोक्ता डैशबोर्ड',
    categoriesHeading: 'घरेलू और स्थानीय सेवा श्रेणियां',
    availableNow: 'अभी तुरंत उपलब्ध',
    allCategories: 'सभी श्रेणियां',
    useGps: 'मेरी GPS लोकेशन उपयोग करें',
    radiusLabel: 'खोज दायरा (किमी)',
    searchBtn: 'आस-पास खोजें',
    requestConnect: 'जुड़ने का अनुरोध भेजें',
    requestContact: 'संपर्क अनुमति मांगें (प्राइवेट / समय के बाद)',
    requestPending: 'अनुरोध स्वीकृति की प्रतीक्षा में',
    contactLocked: 'स्वीकृति तक नंबर सुरक्षित है',
    openLocalJobs: 'स्थानीय दैनिक व वॉक-इन काम',
    pickJob: 'काम स्वीकार करें',
    reelsHeading: 'कामगार वर्क रील्स',
    likeReel: 'पसंद करें',
    postReel: 'नई रील पोस्ट करें',
    seekerTitle: 'सहायक प्रोफ़ाइल और लाइव कार्य',
    providerTitle: 'सेवा प्रदाता / ग्राहक डैशबोर्ड',
    corporateNoticeTitle: 'हाइपरलोकल होम सर्विसेज मोड सक्रिय नहीं है',
    corporateNoticeBody: 'यह पोर्टल कॉर्पोरेट भर्ती मोड में चल रहा है। कृपया कॉर्पोरेट नौकरियां देखें।',
  },
};

export const useHyperlocalLocale = () => {
  const { company } = useThemeConfig();
  const locale = useState<HyperlocalLang>('hyperlocal_locale', () => 'en');

  const isHyperlocalEnabled = computed(() => {
    const mode = company.value?.portal_mode || 'corporate_erp';
    return mode === 'hyperlocal_services' || mode === 'hybrid';
  });

  const toggleLocale = () => {
    locale.value = locale.value === 'en' ? 'hi' : 'en';
  };

  const t = (key: string): string => {
    return DICTIONARY[locale.value]?.[key] || DICTIONARY.en[key] || key;
  };

  return {
    locale,
    isHyperlocalEnabled,
    toggleLocale,
    t,
  };
};
