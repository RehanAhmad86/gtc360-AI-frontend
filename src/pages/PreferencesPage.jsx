import React, { useState } from 'react';
import { useNavigate, useLocation } from 'react-router-dom';
import {
  Check, Plus, Sliders, Building, MapPin, Tag, Search,
  Shield, RotateCcw, AlertCircle, ArrowRight, ArrowLeft, X,
  Sparkles, CheckCircle2, Bell, Mail, Briefcase
} from 'lucide-react';
import { userAPI, notificationsAPI } from '../services/api';

export const CATEGORIES_LOOKUP = [
  { id: 'agriculture-farming', name: 'Agriculture & Farming' },
  { id: 'performing-arts-culture', name: 'Performing Arts & Culture' },
  { id: 'small-business', name: 'Small Business' },
  { id: 'community-services-economic-development-municipal', name: 'Community Services & Municipal' },
  { id: 'consumer-protection', name: 'Consumer Protection' },
  { id: 'disaster-relief-ems-homeland-security', name: 'Disaster Relief & EMS' },
  { id: 'education-services', name: 'Education Services' },
  { id: 'employment-labor-and-training', name: 'Employment & Training' },
  { id: 'energy', name: 'Energy' },
  { id: 'environment', name: 'Environment' },
  { id: 'food-and-nutrition', name: 'Food and Nutrition' },
  { id: 'health', name: 'Health' },
  { id: 'housing', name: 'Housing' },
  { id: 'humanities', name: 'Humanities' },
  { id: 'income-security-and-social-services', name: 'Income Security & Social Services' },
  { id: 'information-and-statistics', name: 'Information and Statistics' },
  { id: 'infrastructure-investment-and-jobs-act', name: 'Infrastructure - IIJA' },
  { id: 'law-justice-and-legal-services', name: 'Law, Justice & Legal Services' },
  { id: 'natural-resources', name: 'Natural Resources' },
  { id: 'opportunity-zone-benefits', name: 'Opportunity Zone Benefits' },
  { id: 'regional-development', name: 'Regional Development' },
  { id: 'science-and-technology', name: 'Science and Technology' },
  { id: 'transportation', name: 'Transportation' },
];

// Exact 24 industry categories stored on MongoDB `rfps.industryCategory`
export const RFP_INDUSTRIES_LOOKUP = [
  { id: 'information-technology', name: 'Information Technology & Software' },
  { id: 'cybersecurity-and-security', name: 'Cybersecurity & Security' },
  { id: 'construction-and-infrastructure', name: 'Construction & Infrastructure' },
  { id: 'architecture-and-engineering', name: 'Architecture & Engineering' },
  { id: 'water-wastewater-and-utilities', name: 'Water/Wastewater & Utilities' },
  { id: 'electrical-plumbing-and-hvac', name: 'Electrical/Plumbing & HVAC' },
  { id: 'transportation-and-fleet', name: 'Transportation & Fleet' },
  { id: 'healthcare-and-medical', name: 'Healthcare & Medical' },
  { id: 'environmental-and-waste', name: 'Environmental & Waste' },
  { id: 'energy-and-solar', name: 'Energy & Solar' },
  { id: 'janitorial-and-facilities', name: 'Janitorial & Facilities' },
  { id: 'marketing-branding-and-communications', name: 'Marketing & Communications' },
  { id: 'auditing-finance-and-accounting', name: 'Auditing/Finance & Accounting' },
  { id: 'legal-and-compliance', name: 'Legal & Compliance' },
  { id: 'staffing-hr-and-recruiting', name: 'Staffing/HR & Recruiting' },
  { id: 'education-and-training', name: 'Education & Training' },
  { id: 'consulting-and-management', name: 'Management & Strategy Consulting' },
  { id: 'social-and-human-services', name: 'Social & Human Services' },
  { id: 'translation-and-interpretation', name: 'Translation & Interpretation' },
  { id: 'printing-mail-and-office-supplies', name: 'Printing/Mail & Office Supplies' },
  { id: 'food-and-catering', name: 'Food & Catering' },
  { id: 'public-safety-and-emergency', name: 'Public Safety & Emergency' },
  { id: 'parks-recreation-and-tourism', name: 'Parks/Recreation & Tourism' },
  { id: 'equipment-and-industrial-supplies', name: 'Equipment & Industrial Supplies' },
];

export const AGENCIES_LOOKUP = [
  { id: 'ca-state', code: 'CA-STATE', name: 'State Departments & Programs', jurisdiction: 'State' },
  { id: 'denali', code: 'DENALI', name: 'Denali Commission', jurisdiction: 'Federal' },
  { id: 'usda', code: 'USDA', name: 'Department of Agriculture - USDA', jurisdiction: 'Federal' },
  { id: 'doc', code: 'DOC', name: 'Department of Commerce - DOC / NOAA / NIST / EDA', jurisdiction: 'Federal' },
  { id: 'dod', code: 'DOD', name: 'Department of Defense - DOD / Army / Navy / Air Force / DARPA', jurisdiction: 'Federal' },
  { id: 'ed', code: 'ED', name: 'Department of Education - ED', jurisdiction: 'Federal' },
  { id: 'doe', code: 'DOE', name: 'Department of Energy - DOE', jurisdiction: 'Federal' },
  { id: 'hhs', code: 'HHS', name: 'Department of Health and Human Services - HHS / NIH / CDC / FDA', jurisdiction: 'Federal' },
  { id: 'dhs', code: 'DHS', name: 'Department of Homeland Security - DHS / FEMA', jurisdiction: 'Federal' },
  { id: 'hud', code: 'HUD', name: 'Department of Housing and Urban Development - HUD', jurisdiction: 'Federal' },
  { id: 'doj', code: 'DOJ', name: 'Department of Justice - DOJ / BJA / OJP', jurisdiction: 'Federal' },
  { id: 'dol', code: 'DOL', name: 'Department of Labor - DOL / ETA / OSHA', jurisdiction: 'Federal' },
  { id: 'state', code: 'DOS', name: 'Department of State - DOS', jurisdiction: 'Federal' },
  { id: 'doi', code: 'DOI', name: 'Department of the Interior - DOI / USGS / Fish & Wildlife', jurisdiction: 'Federal' },
  { id: 'treasury', code: 'TREAS', name: 'Department of the Treasury - TREAS / IRS', jurisdiction: 'Federal' },
  { id: 'dot', code: 'DOT', name: 'Department of Transportation - DOT / FAA / FHWA / FTA', jurisdiction: 'Federal' },
  { id: 'va', code: 'VA', name: 'Department of Veterans Affairs - VA', jurisdiction: 'Federal' },
  { id: 'epa', code: 'EPA', name: 'Environmental Protection Agency - EPA', jurisdiction: 'Federal' },
  { id: 'imls', code: 'IMLS', name: 'Institute of Museum and Library Services - IMLS', jurisdiction: 'Federal' },
  { id: 'nasa', code: 'NASA', name: 'National Aeronautics and Space Administration - NASA', jurisdiction: 'Federal' },
  { id: 'neh', code: 'NEH', name: 'National Endowment for the Humanities - NEH', jurisdiction: 'Federal' },
  { id: 'nsf', code: 'NSF', name: 'U.S. National Science Foundation - NSF', jurisdiction: 'Federal' },
];

// Exact `agencyType` values stored on MongoDB `rfps`
export const RFP_AGENCY_TYPES = [
  { id: 'Federal', name: 'Federal Agencies', desc: 'Federal contracts & SAM.gov solicitations' },
  { id: 'State & Local', name: 'State & Local Governments', desc: 'State departments, cities, counties & municipal agencies' },
  { id: 'Higher Education', name: 'Higher Education', desc: 'Public universities, community colleges & state systems' },
  { id: 'K-12 School', name: 'K-12 School Districts', desc: 'School boards & independent educational districts' },
];

// Exact state codes & names stored on MongoDB `rfps`
export const US_STATES_LOOKUP = [
  { code: 'AL', name: 'Alabama' }, { code: 'AK', name: 'Alaska' }, { code: 'AZ', name: 'Arizona' },
  { code: 'AR', name: 'Arkansas' }, { code: 'CA', name: 'California' }, { code: 'CO', name: 'Colorado' },
  { code: 'CT', name: 'Connecticut' }, { code: 'DE', name: 'Delaware' }, { code: 'DC', name: 'District of Columbia' },
  { code: 'FL', name: 'Florida' }, { code: 'GA', name: 'Georgia' }, { code: 'HI', name: 'Hawaii' },
  { code: 'ID', name: 'Idaho' }, { code: 'IL', name: 'Illinois' }, { code: 'IN', name: 'Indiana' },
  { code: 'IA', name: 'Iowa' }, { code: 'KS', name: 'Kansas' }, { code: 'KY', name: 'Kentucky' },
  { code: 'LA', name: 'Louisiana' }, { code: 'ME', name: 'Maine' }, { code: 'MD', name: 'Maryland' },
  { code: 'MA', name: 'Massachusetts' }, { code: 'MI', name: 'Michigan' }, { code: 'MN', name: 'Minnesota' },
  { code: 'MS', name: 'Mississippi' }, { code: 'MO', name: 'Missouri' }, { code: 'MT', name: 'Montana' },
  { code: 'NE', name: 'Nebraska' }, { code: 'NV', name: 'Nevada' }, { code: 'NH', name: 'New Hampshire' },
  { code: 'NJ', name: 'New Jersey' }, { code: 'NM', name: 'New Mexico' }, { code: 'NY', name: 'New York' },
  { code: 'NC', name: 'North Carolina' }, { code: 'ND', name: 'North Dakota' }, { code: 'OH', name: 'Ohio' },
  { code: 'OK', name: 'Oklahoma' }, { code: 'OR', name: 'Oregon' }, { code: 'PA', name: 'Pennsylvania' },
  { code: 'PR', name: 'Puerto Rico' }, { code: 'RI', name: 'Rhode Island' }, { code: 'SC', name: 'South Carolina' },
  { code: 'SD', name: 'South Dakota' }, { code: 'TN', name: 'Tennessee' }, { code: 'TX', name: 'Texas' },
  { code: 'UT', name: 'Utah' }, { code: 'VT', name: 'Vermont' }, { code: 'VA', name: 'Virginia' },
  { code: 'WA', name: 'Washington' }, { code: 'WV', name: 'West Virginia' }, { code: 'WI', name: 'Wisconsin' },
  { code: 'WY', name: 'Wyoming' },
];

const ORG_TYPES = [
  { id: 'higher_ed', name: 'Higher Education Institution', desc: 'Accredited university, college, or academic research facility' },
  { id: 'nonprofit', name: '501(c)(3) Non-Profit Organization', desc: 'Public charities, foundations, and community non-profits' },
  { id: 'small_business', name: 'Small Business / Commercial Enterprise', desc: 'For-profit entities, SBIR/STTR eligible businesses' },
  { id: 'municipality', name: 'Municipal / Local / State Government', desc: 'Cities, counties, state agencies, and special districts' },
  { id: 'tribal', name: 'Native American Tribal Government', desc: 'Federally and state recognized tribal nations and entities' },
  { id: 'healthcare', name: 'Public Health / Healthcare Hospital System', desc: 'Clinical systems, public healthcare facilities, and networks' },
];

const POPULAR_KEYWORDS = [
  'Artificial Intelligence', 'Clean Energy', 'STEM Education',
  'Rural Health', 'Biomedical Research', 'Cybersecurity',
  'Public Safety', 'Climate Resilience', 'Workforce Training',
  'Water Infrastructure', 'Cloud Migration', 'Broadband Access'
];

export default function PreferencesPage({ user, onPreferencesSaved }) {
  const navigate = useNavigate();
  const location = useLocation();
  const fromSignup = location.state?.fromSignup === true;

  const getInitialPreferences = () => {
    if (user?.preferences) return user.preferences;
    try {
      const savedGuest = localStorage.getItem('gtc360_guest_preferences');
      if (savedGuest) return JSON.parse(savedGuest);
    } catch {}
    return null;
  };

  const currentPreferences = getInitialPreferences();

  const [activeTab, setActiveTab] = useState('categories');
  const [opportunityTypes, setOpportunityTypes] = useState(
    Array.isArray(currentPreferences?.opportunityTypes) && currentPreferences.opportunityTypes.length > 0
      ? currentPreferences.opportunityTypes
      : ['grants', 'rfps']
  );
  const [selectedCategories, setSelectedCategories] = useState(currentPreferences?.targetCategories || []);
  const [selectedRfpIndustries, setSelectedRfpIndustries] = useState(currentPreferences?.targetRfpIndustries || []);
  const [selectedAgencies, setSelectedAgencies] = useState(currentPreferences?.targetAgencies || []);
  const [selectedRfpAgencyTypes, setSelectedRfpAgencyTypes] = useState(currentPreferences?.targetRfpAgencyTypes || []);
  const [selectedStates, setSelectedStates] = useState(currentPreferences?.targetStates || []);
  const [selectedOrgType, setSelectedOrgType] = useState(
    currentPreferences?.organizationType || user?.organizationType || ''
  );
  const [customKeyword, setCustomKeyword] = useState(currentPreferences?.customKeywords || '');
  const [filterQuery, setFilterQuery] = useState('');
  const [agencyJurisdiction, setAgencyJurisdiction] = useState('all');
  const [emailNotificationsEnabled, setEmailNotificationsEnabled] = useState(
    currentPreferences?.emailNotificationsEnabled !== undefined
      ? currentPreferences.emailNotificationsEnabled
      : true
  );
  const [loading, setLoading] = useState(false);
  const [saveSuccess, setSaveSuccess] = useState(false);
  const [testAlertLoading, setTestAlertLoading] = useState(false);
  const [testAlertFeedback, setTestAlertFeedback] = useState(null);

  const grantsEnabled = opportunityTypes.includes('grants');
  const rfpsEnabled = opportunityTypes.includes('rfps');

  const toggleOpportunityType = (type) => {
    if (opportunityTypes.includes(type)) {
      if (opportunityTypes.length === 1) return; // Always keep at least one active
      setOpportunityTypes(opportunityTypes.filter((t) => t !== type));
    } else {
      setOpportunityTypes([...opportunityTypes, type]);
    }
  };

  // Grant categories helpers
  const isCategorySelected = (cat) =>
    selectedCategories.includes(cat.name) || selectedCategories.includes(cat.id);

  const toggleCategory = (cat) => {
    if (isCategorySelected(cat)) {
      setSelectedCategories(selectedCategories.filter((c) => c !== cat.name && c !== cat.id));
    } else {
      setSelectedCategories([...selectedCategories, cat.name]);
    }
  };

  // RFP industries helpers
  const isRfpIndustrySelected = (ind) => selectedRfpIndustries.includes(ind.name);

  const toggleRfpIndustry = (ind) => {
    if (isRfpIndustrySelected(ind)) {
      setSelectedRfpIndustries(selectedRfpIndustries.filter((i) => i !== ind.name));
    } else {
      setSelectedRfpIndustries([...selectedRfpIndustries, ind.name]);
    }
  };

  // Grant agencies helpers
  const isAgencySelected = (ag) =>
    selectedAgencies.includes(ag.name) || selectedAgencies.includes(ag.id) || selectedAgencies.includes(ag.code);

  const toggleAgency = (ag) => {
    if (isAgencySelected(ag)) {
      setSelectedAgencies(selectedAgencies.filter((a) => a !== ag.name && a !== ag.id && a !== ag.code));
    } else {
      setSelectedAgencies([...selectedAgencies, ag.name]);
    }
  };

  // RFP agency types helpers
  const toggleRfpAgencyType = (typeId) => {
    if (selectedRfpAgencyTypes.includes(typeId)) {
      setSelectedRfpAgencyTypes(selectedRfpAgencyTypes.filter((t) => t !== typeId));
    } else {
      setSelectedRfpAgencyTypes([...selectedRfpAgencyTypes, typeId]);
    }
  };

  // States helpers
  const toggleState = (code) => {
    if (selectedStates.includes(code)) {
      setSelectedStates(selectedStates.filter((s) => s !== code));
    } else {
      setSelectedStates([...selectedStates, code]);
    }
  };

  // Keyword helper
  const toggleKeywordPill = (kw) => {
    const existing = customKeyword
      .split(',')
      .map((k) => k.trim())
      .filter(Boolean);

    if (existing.includes(kw)) {
      setCustomKeyword(existing.filter((k) => k !== kw).join(', '));
    } else {
      setCustomKeyword([...existing, kw].join(', '));
    }
  };

  const buildPreferencesPayload = () => ({
    opportunityTypes,
    targetCategories: selectedCategories,
    targetRfpIndustries: selectedRfpIndustries,
    targetAgencies: selectedAgencies,
    targetRfpAgencyTypes: selectedRfpAgencyTypes,
    targetStates: selectedStates,
    organizationType: selectedOrgType,
    customKeywords: customKeyword.trim(),
    emailNotificationsEnabled,
  });

  const handleReset = () => {
    if (window.confirm('Reset all criteria to defaults?')) {
      setOpportunityTypes(['grants', 'rfps']);
      setSelectedCategories([]);
      setSelectedRfpIndustries([]);
      setSelectedAgencies([]);
      setSelectedRfpAgencyTypes([]);
      setSelectedStates([]);
      setSelectedOrgType('');
      setCustomKeyword('');
      setFilterQuery('');
      setEmailNotificationsEnabled(true);
      setTestAlertFeedback(null);
    }
  };

  const handleSave = async () => {
    setLoading(true);
    try {
      const prefs = buildPreferencesPayload();
      let updatedUser = null;
      if (user) {
        updatedUser = await userAPI.updatePreferences(prefs);
      }
      try {
        localStorage.setItem('gtc360_guest_preferences', JSON.stringify(prefs));
      } catch {}

      if (onPreferencesSaved) {
        onPreferencesSaved(prefs, updatedUser);
      }

      setSaveSuccess(true);
      setTimeout(() => {
        navigate('/', { replace: true });
      }, 500);
    } catch (err) {
      console.error('Failed to save preferences:', err);
      if (err?.response?.status === 401) {
        try {
          localStorage.setItem('gtc360_guest_preferences', JSON.stringify(buildPreferencesPayload()));
        } catch {}
        alert('Your session has expired. Please log in again to save your preferences.');
        navigate('/login', { state: { from: '/preferences' } });
        return;
      }
      alert(err?.response?.data?.detail || 'Failed to save preferences. Please try again.');
    } finally {
      setLoading(false);
    }
  };

  const handleSendTestAlert = async () => {
    if (!user) return;
    setTestAlertLoading(true);
    setTestAlertFeedback(null);
    try {
      const prefs = buildPreferencesPayload();
      const updatedUser = await userAPI.updatePreferences(prefs);
      if (onPreferencesSaved) {
        onPreferencesSaved(prefs, updatedUser);
      }
      const res = await notificationsAPI.sendTestAlert();
      if (res?.status === 'sent' && res?.delivery?.success) {
        setTestAlertFeedback({
          ok: true,
          text: `Test email sent to ${res.recipient} (${res.grants_count || 0} grants, ${res.rfps_count || 0} RFPs).`,
        });
      } else {
        setTestAlertFeedback({
          ok: false,
          text: res?.delivery?.message || res?.message || 'Test alert could not be delivered.',
        });
      }
    } catch (err) {
      setTestAlertFeedback({
        ok: false,
        text: err.response?.data?.detail || 'Failed to send test alert.',
      });
    } finally {
      setTestAlertLoading(false);
    }
  };

  // Filtered queries
  const filteredCategories = CATEGORIES_LOOKUP.filter((c) =>
    c.name.toLowerCase().includes(filterQuery.toLowerCase())
  );

  const filteredRfpIndustries = RFP_INDUSTRIES_LOOKUP.filter((ind) =>
    ind.name.toLowerCase().includes(filterQuery.toLowerCase())
  );

  const filteredAgencies = AGENCIES_LOOKUP.filter((a) => {
    const matchesSearch =
      a.name.toLowerCase().includes(filterQuery.toLowerCase()) ||
      a.code.toLowerCase().includes(filterQuery.toLowerCase());
    if (agencyJurisdiction === 'Federal') return matchesSearch && a.jurisdiction === 'Federal';
    if (agencyJurisdiction === 'State') return matchesSearch && a.jurisdiction === 'State';
    return matchesSearch;
  });

  const filteredStates = US_STATES_LOOKUP.filter(
    (s) =>
      s.name.toLowerCase().includes(filterQuery.toLowerCase()) ||
      s.code.toLowerCase().includes(filterQuery.toLowerCase())
  );

  const handleSelectAllCategories = () => {
    const names = filteredCategories.map((c) => c.name);
    setSelectedCategories(Array.from(new Set([...selectedCategories, ...names])));
  };

  const handleSelectAllRfpIndustries = () => {
    const names = filteredRfpIndustries.map((i) => i.name);
    setSelectedRfpIndustries(Array.from(new Set([...selectedRfpIndustries, ...names])));
  };

  const handleSelectAllAgencies = () => {
    const names = filteredAgencies.map((a) => a.name);
    setSelectedAgencies(Array.from(new Set([...selectedAgencies, ...names])));
  };

  const handleSelectAllStates = () => {
    const codes = filteredStates.map((s) => s.code);
    setSelectedStates(Array.from(new Set([...selectedStates, ...codes])));
  };

  const totalTopicsCount = selectedCategories.length + selectedRfpIndustries.length;
  const totalFundersStatesCount = selectedAgencies.length + selectedRfpAgencyTypes.length + selectedStates.length;
  const totalSelected = totalTopicsCount + totalFundersStatesCount;
  const selectedOrgObj = ORG_TYPES.find((o) => o.id === selectedOrgType);

  const scopeLabel =
    grantsEnabled && rfpsEnabled
      ? 'Grants & RFPs'
      : grantsEnabled
        ? 'Grants Only'
        : 'RFPs & Bids Only';

  const navTabs = [
    {
      key: 'categories',
      label: 'Areas of Interest',
      sub: 'Grant topics & RFP industries',
      icon: Tag,
      count: totalTopicsCount,
    },
    {
      key: 'agencies',
      label: 'Funders & States',
      sub: 'Agencies, levels & jurisdictions',
      icon: Building,
      count: totalFundersStatesCount,
    },
    {
      key: 'keywords',
      label: 'Org Type & Keywords',
      sub: 'Entity structure & focus terms',
      icon: Sliders,
      count: (selectedOrgType ? 1 : 0) + (customKeyword.trim() ? 1 : 0),
    },
    {
      key: 'notifications',
      label: 'Email Notifications',
      sub: 'Automated Grant & RFP alerts',
      icon: Bell,
      count: emailNotificationsEnabled ? 1 : 0,
    },
  ];

  return (
    <main className="pref-page-wrapper">
      <div className="container">
        {/* Top Breadcrumb & Status Bar */}
        <div className="pref-top-bar">
          <button
            type="button"
            onClick={() => navigate('/')}
            className="pref-back-btn"
          >
            <ArrowLeft size={15} />
            <span>Back to Dashboard</span>
          </button>

          <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
            <div className="pref-status-pill">
              <div className="pref-status-dot" />
              <span>Funding Profile Active</span>
            </div>
            {fromSignup && (
              <div className="pref-status-pill" style={{ background: '#FEF3C7', color: '#92400E', borderColor: '#FDE68A' }}>
                <Shield size={13} />
                <span>Onboarding Profile Setup</span>
              </div>
            )}
          </div>
        </div>

        {/* Executive Hero Banner */}
        <section className="pref-hero-banner">
          <div className="pref-hero-header">
            <div>
              <div className="pref-hero-eyebrow">
                <Sparkles size={13} />
                <span>Funding Intelligence · GrantSignal 360°</span>
              </div>
              <h1 className="pref-hero-title">
                Build Your Funding &amp; RFP Profile
              </h1>
              <p className="pref-hero-desc">
                Select the grant topics, RFP industries, agencies, and states relevant to your organization. Matching opportunities power your dashboard and email alerts.
              </p>
            </div>

            <div className="pref-hero-actions">
              <button
                type="button"
                onClick={handleReset}
                className="pref-btn-secondary"
                title="Reset all criteria to defaults"
              >
                <RotateCcw size={14} />
                <span>Reset All</span>
              </button>
              <button
                type="button"
                onClick={handleSave}
                disabled={loading}
                className="pref-btn-primary"
              >
                {saveSuccess ? (
                  <>
                    <CheckCircle2 size={16} />
                    <span>Saved!</span>
                  </>
                ) : loading ? (
                  <span>Saving Preferences...</span>
                ) : (
                  <>
                    <span>Save &amp; Find Matches</span>
                    <ArrowRight size={15} />
                  </>
                )}
              </button>
            </div>
          </div>

          {/* Real-Time Metrics Strip */}
          <div className="pref-metrics-strip">
            <div className="pref-metric-card">
              <div className="pref-metric-icon-box">
                <Briefcase size={18} />
              </div>
              <div>
                <div className="pref-metric-label">Opportunity Scope</div>
                <div className="pref-metric-value">{scopeLabel}</div>
              </div>
            </div>

            <div className="pref-metric-card">
              <div className="pref-metric-icon-box">
                <Tag size={18} />
              </div>
              <div>
                <div className="pref-metric-label">Topics &amp; Industries</div>
                <div className="pref-metric-value">
                  {totalTopicsCount > 0 ? `${totalTopicsCount} Selected` : 'All Topics'}
                </div>
              </div>
            </div>

            <div className="pref-metric-card">
              <div className="pref-metric-icon-box">
                <MapPin size={18} />
              </div>
              <div>
                <div className="pref-metric-label">Funders &amp; States</div>
                <div className="pref-metric-value">
                  {totalFundersStatesCount > 0 ? `${totalFundersStatesCount} Selected` : 'All Jurisdictions'}
                </div>
              </div>
            </div>

            <div className="pref-metric-card">
              <div className="pref-metric-icon-box">
                <Shield size={18} />
              </div>
              <div>
                <div className="pref-metric-label">Organization Profile</div>
                <div className="pref-metric-value">
                  {selectedOrgObj ? selectedOrgObj.name.split('(')[0].trim() : 'Not Specified'}
                </div>
              </div>
            </div>

            <div
              className="pref-metric-card"
              role="button"
              tabIndex={0}
              onClick={() => setActiveTab('notifications')}
              onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') setActiveTab('notifications'); }}
              style={{ cursor: 'pointer' }}
              title="Click to configure email alerts & notification preferences"
            >
              <div className="pref-metric-icon-box" style={{ background: emailNotificationsEnabled ? 'rgba(16,185,129,0.1)' : 'rgba(148,163,184,0.15)', color: emailNotificationsEnabled ? '#059669' : '#64748B' }}>
                <Bell size={18} />
              </div>
              <div>
                <div className="pref-metric-label">Email Alerts</div>
                <div className="pref-metric-value" style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                  <span
                    style={{
                      display: 'inline-block',
                      width: '7px',
                      height: '7px',
                      borderRadius: '50%',
                      background: emailNotificationsEnabled ? '#10B981' : '#94A3B8',
                    }}
                  />
                  {emailNotificationsEnabled ? 'Alerts Active' : 'Alerts Paused'}
                </div>
              </div>
            </div>
          </div>
        </section>

        {/* Two-Column Workspace Layout */}
        <div className="pref-workspace">
          {/* Left Column: Sidebar Navigation */}
          <aside className="pref-sidebar">
            <div className="pref-nav-card">
              <div className="pref-nav-card-header">
                Funding Profile Sections
              </div>
              <nav className="pref-nav-list">
                {navTabs.map((tab) => {
                  const Icon = tab.icon;
                  const isActive = activeTab === tab.key;
                  return (
                    <button
                      key={tab.key}
                      type="button"
                      onClick={() => {
                        setActiveTab(tab.key);
                        setFilterQuery('');
                      }}
                      className={`pref-nav-button ${isActive ? 'active' : ''}`}
                    >
                      <div className="pref-nav-btn-left">
                        <div className="pref-nav-btn-icon">
                          <Icon size={16} />
                        </div>
                        <div>
                          <div className="pref-nav-btn-title">{tab.label}</div>
                          <div className="pref-nav-btn-sub">{tab.sub}</div>
                        </div>
                      </div>
                      {tab.count > 0 && (
                        <span className="pref-nav-badge">{tab.count}</span>
                      )}
                    </button>
                  );
                })}
              </nav>
            </div>

            {/* Sidebar Real-Time Criteria Overview Widget */}
            <div className="pref-summary-widget">
              <div className="pref-summary-header">
                <Sliders size={15} style={{ color: 'var(--brass)' }} />
                <span>Active Profile Summary</span>
              </div>
              <div className="pref-summary-row">
                <span className="pref-summary-label">Opportunity Types:</span>
                <span className="pref-summary-val">{scopeLabel}</span>
              </div>
              <div className="pref-summary-row">
                <span className="pref-summary-label">Grant Categories:</span>
                <span className="pref-summary-val">{selectedCategories.length}</span>
              </div>
              <div className="pref-summary-row">
                <span className="pref-summary-label">RFP Industries:</span>
                <span className="pref-summary-val">{selectedRfpIndustries.length}</span>
              </div>
              <div className="pref-summary-row">
                <span className="pref-summary-label">Grant Funders:</span>
                <span className="pref-summary-val">{selectedAgencies.length}</span>
              </div>
              <div className="pref-summary-row">
                <span className="pref-summary-label">RFP Agency Levels:</span>
                <span className="pref-summary-val">{selectedRfpAgencyTypes.length}</span>
              </div>
              <div className="pref-summary-row">
                <span className="pref-summary-label">Target States:</span>
                <span className="pref-summary-val">{selectedStates.length || 'All'}</span>
              </div>
              <div className="pref-summary-row">
                <span className="pref-summary-label">Keywords:</span>
                <span className="pref-summary-val">
                  {customKeyword.trim() ? `${customKeyword.split(',').filter(Boolean).length} tags` : 'None'}
                </span>
              </div>

              <div style={{ marginTop: '16px', paddingTop: '12px', borderTop: '1px solid var(--line)' }}>
                <button
                  type="button"
                  onClick={handleSave}
                  disabled={loading}
                  style={{
                    width: '100%',
                    background: 'var(--navy)',
                    color: '#FFFFFF',
                    border: 'none',
                    borderRadius: '7px',
                    padding: '9px 12px',
                    fontSize: '12.5px',
                    fontWeight: '600',
                    cursor: 'pointer',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    gap: '6px',
                  }}
                >
                  <Check size={14} />
                  <span>{loading ? 'Saving...' : 'Save & Find Matches'}</span>
                </button>
              </div>
            </div>
          </aside>

          {/* Right Column: Main Content Canvas */}
          <div className="pref-canvas">
            {!user && (
              <div className="pref-guest-banner">
                <div style={{ display: 'flex', alignItems: 'center', gap: '10px', color: '#B45309', fontSize: '13px' }}>
                  <AlertCircle size={18} style={{ flexShrink: 0 }} />
                  <div>
                    <strong>Guest Session:</strong> Selections made here apply to your current session. Sign in to save your profile and enable email alerts.
                  </div>
                </div>
                <button
                  type="button"
                  onClick={() => navigate('/login')}
                  className="pref-guest-btn"
                >
                  Sign In to Save
                </button>
              </div>
            )}

            {/* TAB 1: Areas of Interest (Opportunity Scope + Grant Categories + RFP Industries) */}
            {activeTab === 'categories' && (
              <section className="pref-section-card animate-fade">
                <div className="pref-card-header">
                  <div>
                    <h2 className="pref-card-title">Opportunity Scope &amp; Areas of Interest</h2>
                    <p className="pref-card-desc">
                      Choose whether you want to receive Grants, RFPs &amp; Government Bids, or both, then pick the matching topics and industries.
                    </p>
                  </div>
                  <div style={{ fontSize: '12.5px', color: 'var(--brass-text)', fontWeight: '700' }}>
                    {totalTopicsCount} Selected
                  </div>
                </div>

                {/* Opportunity Types Selector */}
                <div style={{ marginBottom: '24px', paddingBottom: '20px', borderBottom: '1px solid var(--line)' }}>
                  <label className="pref-award-col-label" style={{ display: 'block', marginBottom: '10px' }}>
                    Opportunities Included in Matches &amp; Email Alerts
                  </label>
                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '12px' }}>
                    <div
                      role="button"
                      tabIndex={0}
                      onClick={() => toggleOpportunityType('grants')}
                      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') toggleOpportunityType('grants'); }}
                      className={`pref-item-card ${grantsEnabled ? 'selected' : ''}`}
                    >
                      <div>
                        <div className="pref-item-name">Federal &amp; State Grants</div>
                        <div style={{ fontSize: '11.5px', color: 'var(--muted)' }}>Grants.gov &amp; California Grants Portal</div>
                      </div>
                      <div className="pref-item-check">
                        {grantsEnabled ? <Check size={13} strokeWidth={2.5} /> : <Plus size={13} />}
                      </div>
                    </div>

                    <div
                      role="button"
                      tabIndex={0}
                      onClick={() => toggleOpportunityType('rfps')}
                      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') toggleOpportunityType('rfps'); }}
                      className={`pref-item-card ${rfpsEnabled ? 'selected' : ''}`}
                    >
                      <div>
                        <div className="pref-item-name">Government RFPs &amp; Bids</div>
                        <div style={{ fontSize: '11.5px', color: 'var(--muted)' }}>State, local, education &amp; federal RFPs</div>
                      </div>
                      <div className="pref-item-check">
                        {rfpsEnabled ? <Check size={13} strokeWidth={2.5} /> : <Plus size={13} />}
                      </div>
                    </div>
                  </div>
                </div>

                {/* Toolbar */}
                <div className="pref-toolbar">
                  <div className="pref-search-box">
                    <Search size={15} className="search-icon" />
                    <input
                      type="text"
                      placeholder="Filter grant topics and RFP industries..."
                      value={filterQuery}
                      onChange={(e) => setFilterQuery(e.target.value)}
                    />
                    {filterQuery && (
                      <button
                        type="button"
                        onClick={() => setFilterQuery('')}
                        className="clear-btn"
                      >
                        <X size={13} />
                      </button>
                    )}
                  </div>
                </div>

                {/* Grant Focus Areas */}
                {grantsEnabled && (
                  <div style={{ marginBottom: rfpsEnabled ? '28px' : 0 }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', flexWrap: 'wrap', gap: '8px' }}>
                      <label className="pref-award-col-label" style={{ margin: 0 }}>
                        Grant Focus Areas ({selectedCategories.length} of {CATEGORIES_LOOKUP.length})
                      </label>
                      <div className="pref-bulk-actions">
                        <button type="button" onClick={handleSelectAllCategories} className="pref-text-btn">
                          Select All Filtered
                        </button>
                        <span style={{ color: 'var(--line)' }}>|</span>
                        <button type="button" onClick={() => setSelectedCategories([])} className="pref-text-btn">
                          Clear
                        </button>
                      </div>
                    </div>
                    <div className="pref-cards-grid">
                      {filteredCategories.map((cat) => {
                        const isSelected = isCategorySelected(cat);
                        return (
                          <div
                            key={cat.id}
                            role="button"
                            tabIndex={0}
                            onClick={() => toggleCategory(cat)}
                            onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') toggleCategory(cat); }}
                            className={`pref-item-card ${isSelected ? 'selected' : ''}`}
                          >
                            <span className="pref-item-name">{cat.name}</span>
                            <div className="pref-item-check">
                              {isSelected ? <Check size={13} strokeWidth={2.5} /> : <Plus size={13} />}
                            </div>
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}

                {/* RFP Industry Categories */}
                {rfpsEnabled && (
                  <div style={{ paddingTop: grantsEnabled ? '22px' : 0, borderTop: grantsEnabled ? '1px solid var(--line)' : 'none' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', flexWrap: 'wrap', gap: '8px' }}>
                      <label className="pref-award-col-label" style={{ margin: 0 }}>
                        RFP &amp; Bid Industries ({selectedRfpIndustries.length} of {RFP_INDUSTRIES_LOOKUP.length})
                      </label>
                      <div className="pref-bulk-actions">
                        <button type="button" onClick={handleSelectAllRfpIndustries} className="pref-text-btn">
                          Select All Filtered
                        </button>
                        <span style={{ color: 'var(--line)' }}>|</span>
                        <button type="button" onClick={() => setSelectedRfpIndustries([])} className="pref-text-btn">
                          Clear
                        </button>
                      </div>
                    </div>
                    <div className="pref-cards-grid">
                      {filteredRfpIndustries.map((ind) => {
                        const isSelected = isRfpIndustrySelected(ind);
                        return (
                          <div
                            key={ind.id}
                            role="button"
                            tabIndex={0}
                            onClick={() => toggleRfpIndustry(ind)}
                            onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') toggleRfpIndustry(ind); }}
                            className={`pref-item-card ${isSelected ? 'selected' : ''}`}
                          >
                            <span className="pref-item-name">{ind.name}</span>
                            <div className="pref-item-check">
                              {isSelected ? <Check size={13} strokeWidth={2.5} /> : <Plus size={13} />}
                            </div>
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}
              </section>
            )}

            {/* TAB 2: Funders & States */}
            {activeTab === 'agencies' && (
              <section className="pref-section-card animate-fade">
                <div className="pref-card-header">
                  <div>
                    <h2 className="pref-card-title">Preferred Funders, Agency Levels &amp; States</h2>
                    <p className="pref-card-desc">
                      Filter opportunities by federal grant agencies, RFP buyer levels, and target states. Leave empty to match across all jurisdictions.
                    </p>
                  </div>
                  <div style={{ fontSize: '12.5px', color: 'var(--brass-text)', fontWeight: '700' }}>
                    {totalFundersStatesCount} Selected
                  </div>
                </div>

                {/* Search bar */}
                <div className="pref-toolbar">
                  <div className="pref-search-box">
                    <Search size={15} className="search-icon" />
                    <input
                      type="text"
                      placeholder="Filter agencies or states (e.g. USDA, NSF, Texas, CA)..."
                      value={filterQuery}
                      onChange={(e) => setFilterQuery(e.target.value)}
                    />
                    {filterQuery && (
                      <button type="button" onClick={() => setFilterQuery('')} className="clear-btn">
                        <X size={13} />
                      </button>
                    )}
                  </div>
                </div>

                {/* RFP Agency Levels */}
                {rfpsEnabled && (
                  <div style={{ marginBottom: '26px' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '10px' }}>
                      <label className="pref-award-col-label" style={{ margin: 0 }}>
                        RFP Agency Levels ({selectedRfpAgencyTypes.length} of {RFP_AGENCY_TYPES.length})
                      </label>
                      {selectedRfpAgencyTypes.length > 0 && (
                        <button type="button" onClick={() => setSelectedRfpAgencyTypes([])} className="pref-text-btn">
                          Clear
                        </button>
                      )}
                    </div>
                    <div className="pref-org-cards-grid">
                      {RFP_AGENCY_TYPES.map((lvl) => {
                        const isSelected = selectedRfpAgencyTypes.includes(lvl.id);
                        return (
                          <div
                            key={lvl.id}
                            role="button"
                            tabIndex={0}
                            onClick={() => toggleRfpAgencyType(lvl.id)}
                            onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') toggleRfpAgencyType(lvl.id); }}
                            className={`pref-org-card ${isSelected ? 'selected' : ''}`}
                          >
                            <div>
                              <div style={{ fontSize: '13.5px', fontWeight: '600', color: 'var(--navy)', marginBottom: '2px' }}>
                                {lvl.name}
                              </div>
                              <div style={{ fontSize: '11.5px', color: 'var(--muted)' }}>
                                {lvl.desc}
                              </div>
                            </div>
                            <div className="pref-item-check">
                              {isSelected ? <Check size={13} strokeWidth={2.5} /> : <Plus size={13} />}
                            </div>
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}

                {/* Target States (for RFPs & California state grants) */}
                <div style={{ marginBottom: grantsEnabled ? '28px' : 0, paddingTop: rfpsEnabled ? '20px' : 0, borderTop: rfpsEnabled ? '1px solid var(--line)' : 'none' }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', flexWrap: 'wrap', gap: '8px' }}>
                    <label className="pref-award-col-label" style={{ margin: 0 }}>
                      Target States &amp; Locations ({selectedStates.length > 0 ? `${selectedStates.length} selected` : 'All States'})
                    </label>
                    <div className="pref-bulk-actions">
                      <button type="button" onClick={handleSelectAllStates} className="pref-text-btn">
                        Select All Filtered
                      </button>
                      <span style={{ color: 'var(--line)' }}>|</span>
                      <button type="button" onClick={() => setSelectedStates([])} className="pref-text-btn">
                        Clear (All States)
                      </button>
                    </div>
                  </div>
                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(175px, 1fr))', gap: '8px' }}>
                    {filteredStates.map((st) => {
                      const isSelected = selectedStates.includes(st.code);
                      return (
                        <div
                          key={st.code}
                          role="button"
                          tabIndex={0}
                          onClick={() => toggleState(st.code)}
                          onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') toggleState(st.code); }}
                          className={`pref-item-card ${isSelected ? 'selected' : ''}`}
                          style={{ padding: '10px 12px' }}
                        >
                          <span className="pref-item-name" style={{ fontSize: '12.5px' }}>
                            {st.name} <span style={{ color: 'var(--muted)', fontWeight: 500 }}>({st.code})</span>
                          </span>
                          <div className="pref-item-check" style={{ width: '19px', height: '19px' }}>
                            {isSelected ? <Check size={11} strokeWidth={2.5} /> : <Plus size={11} />}
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>

                {/* Preferred Grant Agencies */}
                {grantsEnabled && (
                  <div style={{ paddingTop: '22px', borderTop: '1px solid var(--line)' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', flexWrap: 'wrap', gap: '10px' }}>
                      <label className="pref-award-col-label" style={{ margin: 0 }}>
                        Preferred Grant Funders ({selectedAgencies.length} of {AGENCIES_LOOKUP.length})
                      </label>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '12px', flexWrap: 'wrap' }}>
                        <div className="pref-filter-pills">
                          <button
                            type="button"
                            onClick={() => setAgencyJurisdiction('all')}
                            className={`pref-filter-pill ${agencyJurisdiction === 'all' ? 'active' : ''}`}
                          >
                            All ({AGENCIES_LOOKUP.length})
                          </button>
                          <button
                            type="button"
                            onClick={() => setAgencyJurisdiction('Federal')}
                            className={`pref-filter-pill ${agencyJurisdiction === 'Federal' ? 'active' : ''}`}
                          >
                            Federal (21)
                          </button>
                          <button
                            type="button"
                            onClick={() => setAgencyJurisdiction('State')}
                            className={`pref-filter-pill ${agencyJurisdiction === 'State' ? 'active' : ''}`}
                          >
                            State (1)
                          </button>
                        </div>
                        <div className="pref-bulk-actions">
                          <button type="button" onClick={handleSelectAllAgencies} className="pref-text-btn">
                            Select All Filtered
                          </button>
                          <span style={{ color: 'var(--line)' }}>|</span>
                          <button type="button" onClick={() => setSelectedAgencies([])} className="pref-text-btn">
                            Clear
                          </button>
                        </div>
                      </div>
                    </div>

                    <div className="pref-agency-grid">
                      {filteredAgencies.map((ag) => {
                        const isSelected = isAgencySelected(ag);
                        return (
                          <div
                            key={ag.id}
                            role="button"
                            tabIndex={0}
                            onClick={() => toggleAgency(ag)}
                            onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') toggleAgency(ag); }}
                            className={`pref-agency-card ${isSelected ? 'selected' : ''}`}
                          >
                            <div className="pref-agency-info">
                              <div className="pref-agency-meta">
                                <span className="pref-agency-code-badge">{ag.code}</span>
                                <span className="pref-agency-jurisdiction">{ag.jurisdiction} Jurisdiction</span>
                              </div>
                              <div className="pref-agency-name">{ag.name}</div>
                            </div>
                            <div className="pref-item-check">
                              {isSelected ? <Check size={13} strokeWidth={2.5} /> : <Plus size={13} />}
                            </div>
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}
              </section>
            )}

            {/* TAB 3: Organization Type & Custom Keywords */}
            {activeTab === 'keywords' && (
              <section className="pref-section-card animate-fade">
                <div className="pref-card-header">
                  <div>
                    <h2 className="pref-card-title">Organization Type &amp; Keywords</h2>
                    <p className="pref-card-desc">
                      Specify your organization type and target terms so semantic matching prioritizes relevant Grants and RFPs.
                    </p>
                  </div>
                </div>

                {/* Organization Type Section */}
                <div style={{ marginBottom: '28px', paddingBottom: '24px', borderBottom: '1px solid var(--line)' }}>
                  <label className="pref-award-col-label" style={{ display: 'block', marginBottom: '10px' }}>
                    Organization Entity Type
                  </label>
                  <div className="pref-org-cards-grid">
                    {ORG_TYPES.map((org) => {
                      const isSelected = selectedOrgType === org.id;
                      return (
                        <div
                          key={org.id}
                          role="button"
                          tabIndex={0}
                          onClick={() => setSelectedOrgType(isSelected ? '' : org.id)}
                          onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') setSelectedOrgType(isSelected ? '' : org.id); }}
                          className={`pref-org-card ${isSelected ? 'selected' : ''}`}
                        >
                          <div>
                            <div style={{ fontSize: '13.5px', fontWeight: '600', color: 'var(--navy)', marginBottom: '2px' }}>
                              {org.name}
                            </div>
                            <div style={{ fontSize: '11.5px', color: 'var(--muted)' }}>
                              {org.desc}
                            </div>
                          </div>
                          <div className="pref-item-check">
                            {isSelected && <Check size={13} strokeWidth={2.5} />}
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </div>

                <div style={{ marginBottom: '24px' }}>
                  <label className="pref-award-col-label" style={{ display: 'block', marginBottom: '8px' }}>
                    Custom Keywords &amp; Focus Terms
                  </label>
                  <input
                    type="text"
                    placeholder="e.g., workforce development, cybersecurity, cloud migration, water infrastructure"
                    value={customKeyword}
                    onChange={(e) => setCustomKeyword(e.target.value)}
                    className="pref-keywords-input"
                  />
                  <div style={{ fontSize: '12px', color: 'var(--muted)' }}>
                    Separate multiple keywords with commas. Applied to both Grant and RFP matching.
                  </div>
                </div>

                <div>
                  <label className="pref-award-col-label" style={{ display: 'block', marginBottom: '8px' }}>
                    Suggested Priority Topics
                  </label>
                  <div className="pref-keywords-pills">
                    {POPULAR_KEYWORDS.map((kw) => {
                      const isActive = customKeyword
                        .split(',')
                        .map((k) => k.trim())
                        .includes(kw);
                      return (
                        <button
                          key={kw}
                          type="button"
                          onClick={() => toggleKeywordPill(kw)}
                          className={`pref-kw-pill ${isActive ? 'active' : ''}`}
                        >
                          {isActive ? <Check size={12} /> : <Plus size={12} />}
                          <span>{kw}</span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              </section>
            )}

            {/* TAB 4: Email Notifications */}
            {activeTab === 'notifications' && (
              <section className="pref-section-card animate-fade">
                <div className="pref-card-header">
                  <div>
                    <h2 className="pref-card-title">Email Notifications</h2>
                    <p className="pref-card-desc">
                      Receive automated email alerts when new Grants and/or RFPs match your saved funding profile.
                    </p>
                  </div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <span
                      style={{
                        fontSize: '12px',
                        fontWeight: '700',
                        padding: '4px 10px',
                        borderRadius: '100px',
                        background: emailNotificationsEnabled ? 'rgba(16, 185, 129, 0.12)' : 'rgba(148, 163, 184, 0.15)',
                        color: emailNotificationsEnabled ? '#059669' : '#64748B',
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: '6px',
                      }}
                    >
                      <span
                        style={{
                          width: '7px',
                          height: '7px',
                          borderRadius: '50%',
                          background: emailNotificationsEnabled ? '#10B981' : '#94A3B8',
                        }}
                      />
                      {emailNotificationsEnabled ? 'Alerts Active' : 'Alerts Paused'}
                    </span>
                  </div>
                </div>

                {/* Master Notification Toggle Card */}
                <div
                  style={{
                    background: '#FFFFFF',
                    border: '1px solid var(--line)',
                    borderRadius: '10px',
                    padding: '24px',
                    marginBottom: '24px',
                    boxShadow: '0 1px 3px rgba(0,0,0,0.04)',
                  }}
                >
                  <div
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'space-between',
                      gap: '20px',
                      flexWrap: 'wrap',
                    }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', gap: '16px', maxWidth: '580px' }}>
                      <div
                        style={{
                          width: '46px',
                          height: '46px',
                          borderRadius: '10px',
                          background: emailNotificationsEnabled ? 'var(--navy)' : 'var(--mist)',
                          color: emailNotificationsEnabled ? 'var(--brass-light)' : 'var(--muted)',
                          display: 'grid',
                          placeItems: 'center',
                          flexShrink: 0,
                          transition: 'all 0.2s ease',
                        }}
                      >
                        <Bell size={22} />
                      </div>
                      <div>
                        <h3 style={{ fontSize: '15.5px', fontWeight: '700', color: 'var(--navy)', margin: '0 0 4px 0' }}>
                          Grant &amp; RFP Opportunity Email Alerts
                        </h3>
                        <p style={{ fontSize: '13px', color: 'var(--muted)', margin: 0, lineHeight: '1.45' }}>
                          Automatically send email notifications to <strong>{user?.email || 'your registered email'}</strong> when new opportunities match your saved preferences.
                        </p>
                      </div>
                    </div>

                    <button
                      type="button"
                      role="switch"
                      aria-checked={emailNotificationsEnabled}
                      onClick={() => setEmailNotificationsEnabled(!emailNotificationsEnabled)}
                      style={{
                        position: 'relative',
                        width: '56px',
                        height: '30px',
                        borderRadius: '30px',
                        background: emailNotificationsEnabled ? 'var(--brass)' : '#CBD5E1',
                        border: 'none',
                        cursor: 'pointer',
                        padding: 0,
                        transition: 'background-color 0.2s ease',
                        flexShrink: 0,
                        outline: 'none',
                      }}
                    >
                      <span
                        style={{
                          display: 'block',
                          width: '24px',
                          height: '24px',
                          borderRadius: '50%',
                          backgroundColor: '#FFFFFF',
                          transform: emailNotificationsEnabled ? 'translateX(28px)' : 'translateX(4px)',
                          transition: 'transform 0.2s ease',
                          boxShadow: '0 2px 4px rgba(0,0,0,0.2)',
                        }}
                      />
                    </button>
                  </div>
                </div>

                {/* Option Selector Cards */}
                <div style={{ marginBottom: '24px' }}>
                  <label className="pref-award-col-label" style={{ display: 'block', marginBottom: '10px' }}>
                    Notification Preference
                  </label>
                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))', gap: '14px' }}>
                    <div
                      role="button"
                      tabIndex={0}
                      onClick={() => setEmailNotificationsEnabled(true)}
                      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') setEmailNotificationsEnabled(true); }}
                      style={{
                        background: '#FFFFFF',
                        border: emailNotificationsEnabled ? '2px solid var(--navy)' : '1px solid var(--line)',
                        borderRadius: '10px',
                        padding: '18px 20px',
                        cursor: 'pointer',
                        display: 'flex',
                        alignItems: 'flex-start',
                        gap: '14px',
                        transition: 'all 0.15s ease',
                        boxShadow: emailNotificationsEnabled ? '0 4px 12px rgba(20,45,76,0.06)' : 'none',
                      }}
                    >
                      <div
                        style={{
                          width: '20px',
                          height: '20px',
                          borderRadius: '50%',
                          border: emailNotificationsEnabled ? '6px solid var(--navy)' : '2px solid var(--line)',
                          marginTop: '2px',
                          flexShrink: 0,
                        }}
                      />
                      <div>
                        <div style={{ fontSize: '14px', fontWeight: '700', color: 'var(--navy)', marginBottom: '4px' }}>
                          Receive Email Alerts (Recommended)
                        </div>
                        <div style={{ fontSize: '12.5px', color: 'var(--muted)', lineHeight: '1.45' }}>
                          Stay updated on matching Grants and RFPs aligned with your selected categories, industries, funders, and states.
                        </div>
                      </div>
                    </div>

                    <div
                      role="button"
                      tabIndex={0}
                      onClick={() => setEmailNotificationsEnabled(false)}
                      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') setEmailNotificationsEnabled(false); }}
                      style={{
                        background: '#FFFFFF',
                        border: !emailNotificationsEnabled ? '2px solid var(--navy)' : '1px solid var(--line)',
                        borderRadius: '10px',
                        padding: '18px 20px',
                        cursor: 'pointer',
                        display: 'flex',
                        alignItems: 'flex-start',
                        gap: '14px',
                        transition: 'all 0.15s ease',
                        boxShadow: !emailNotificationsEnabled ? '0 4px 12px rgba(20,45,76,0.06)' : 'none',
                      }}
                    >
                      <div
                        style={{
                          width: '20px',
                          height: '20px',
                          borderRadius: '50%',
                          border: !emailNotificationsEnabled ? '6px solid var(--navy)' : '2px solid var(--line)',
                          marginTop: '2px',
                          flexShrink: 0,
                        }}
                      />
                      <div>
                        <div style={{ fontSize: '14px', fontWeight: '700', color: 'var(--navy)', marginBottom: '4px' }}>
                          Do Not Send Email Alerts
                        </div>
                        <div style={{ fontSize: '12.5px', color: 'var(--muted)', lineHeight: '1.45' }}>
                          Pause automated notifications. Matching opportunities will continue to appear in your dashboard search results.
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Profile Alignment Details & Test Alert */}
                <div
                  style={{
                    background: 'var(--mist)',
                    border: '1px solid var(--line)',
                    borderRadius: '10px',
                    padding: '20px',
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '12px', flexWrap: 'wrap', marginBottom: '12px' }}>
                    <div style={{ fontSize: '13px', fontWeight: '700', color: 'var(--navy)' }}>
                      How Notifications Match Your Organization
                    </div>
                    {user && (
                      <button
                        type="button"
                        onClick={handleSendTestAlert}
                        disabled={testAlertLoading}
                        className="pref-btn-secondary"
                        style={{ padding: '7px 14px', fontSize: '12.5px' }}
                      >
                        <Mail size={14} />
                        <span>{testAlertLoading ? 'Sending Test Alert...' : 'Send Test Email Alert'}</span>
                      </button>
                    )}
                  </div>

                  {testAlertFeedback && (
                    <div
                      style={{
                        marginBottom: '12px',
                        padding: '10px 14px',
                        borderRadius: '8px',
                        fontSize: '12.5px',
                        background: testAlertFeedback.ok ? '#ECFDF5' : '#FEF2F2',
                        color: testAlertFeedback.ok ? '#065F46' : '#991B1B',
                        border: `1px solid ${testAlertFeedback.ok ? '#A7F3D0' : '#FECACA'}`,
                      }}
                    >
                      {testAlertFeedback.text}
                    </div>
                  )}

                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '12px', fontSize: '12.5px', color: 'var(--muted)' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                      <CheckCircle2 size={15} style={{ color: 'var(--brass)', flexShrink: 0 }} />
                      <span>Scope: <strong>{scopeLabel}</strong></span>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                      <CheckCircle2 size={15} style={{ color: 'var(--brass)', flexShrink: 0 }} />
                      <span><strong>{selectedCategories.length}</strong> Grant topics &amp; <strong>{selectedRfpIndustries.length}</strong> RFP industries</span>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                      <CheckCircle2 size={15} style={{ color: 'var(--brass)', flexShrink: 0 }} />
                      <span><strong>{selectedStates.length || 'All'}</strong> Target states · <strong>{selectedAgencies.length + selectedRfpAgencyTypes.length}</strong> Funder filters</span>
                    </div>
                  </div>
                </div>
              </section>
            )}
          </div>
        </div>
      </div>

      {/* Persistent Floating Bottom Action Bar */}
      <footer className="pref-sticky-footer-bar">
        <div className="pref-footer-inner">
          <div className="pref-footer-status">
            <div className="pref-footer-tag">
              <CheckCircle2 size={15} style={{ color: 'var(--brass)', flexShrink: 0 }} />
              <span>
                {totalSelected > 0
                  ? `${totalSelected} Profile Criteria Configured (${scopeLabel})`
                  : `Default Profile (${scopeLabel})`}
              </span>
            </div>
          </div>

          <div className="pref-footer-actions">
            <button
              type="button"
              onClick={handleReset}
              className="pref-btn-secondary"
            >
              <RotateCcw size={12} style={{ flexShrink: 0 }} />
              <span>Reset Defaults</span>
            </button>
            <button
              type="button"
              onClick={() => navigate('/')}
              className="pref-btn-secondary"
            >
              Cancel
            </button>
            <button
              type="button"
              onClick={handleSave}
              disabled={loading}
              className="pref-btn-primary"
            >
              {saveSuccess ? (
                <>
                  <CheckCircle2 size={14} style={{ flexShrink: 0 }} />
                  <span>Saved!</span>
                </>
              ) : loading ? (
                <span>Saving...</span>
              ) : (
                <>
                  <span>Save &amp; Find Matches</span>
                  <ArrowRight size={13} style={{ flexShrink: 0 }} />
                </>
              )}
            </button>
          </div>
        </div>
      </footer>
    </main>
  );
}
