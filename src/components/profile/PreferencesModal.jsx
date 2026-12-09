import React, { useState, useEffect } from 'react';
import {
  X,
  Check,
  Plus,
  Building,
  Tag,
  Search,
  RotateCcw,
  AlertCircle,
  Bell,
  Sliders,
} from 'lucide-react';
import { userAPI, authAPI } from '../../services/api';
import {
  CATEGORIES_LOOKUP,
  RFP_INDUSTRIES_LOOKUP,
  AGENCIES_LOOKUP,
  RFP_AGENCY_TYPES,
  US_STATES_LOOKUP,
} from '../../pages/PreferencesPage';

export { CATEGORIES_LOOKUP, AGENCIES_LOOKUP };

const ORG_TYPES = [
  { id: 'higher_ed', name: 'Higher Education Institution (University / College)' },
  { id: 'nonprofit', name: '501(c)(3) Non-Profit Organization' },
  { id: 'small_business', name: 'Small Business / Commercial Enterprise' },
  { id: 'municipality', name: 'Municipal / Local / State Government Agency' },
  { id: 'tribal', name: 'Native American Tribal Government / Organization' },
  { id: 'healthcare', name: 'Public Health / Healthcare Hospital System' },
];

export default function PreferencesModal({ isOpen, onClose, currentPreferences, user, onOpenAuth, onSave }) {
  const [activeTab, setActiveTab] = useState('categories'); // 'categories' | 'agencies' | 'org' | 'notifications'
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
  const [selectedOrgType, setSelectedOrgType] = useState(currentPreferences?.organizationType || '');
  const [customKeyword, setCustomKeyword] = useState(currentPreferences?.customKeywords || '');
  const [filterQuery, setFilterQuery] = useState('');
  const [emailNotificationsEnabled, setEmailNotificationsEnabled] = useState(
    currentPreferences?.emailNotificationsEnabled !== undefined
      ? currentPreferences.emailNotificationsEnabled
      : true
  );
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    if (isOpen) {
      setOpportunityTypes(
        Array.isArray(currentPreferences?.opportunityTypes) && currentPreferences.opportunityTypes.length > 0
          ? currentPreferences.opportunityTypes
          : ['grants', 'rfps']
      );
      setSelectedCategories(currentPreferences?.targetCategories || []);
      setSelectedRfpIndustries(currentPreferences?.targetRfpIndustries || []);
      setSelectedAgencies(currentPreferences?.targetAgencies || []);
      setSelectedRfpAgencyTypes(currentPreferences?.targetRfpAgencyTypes || []);
      setSelectedStates(currentPreferences?.targetStates || []);
      setSelectedOrgType(currentPreferences?.organizationType || user?.organizationType || '');
      setCustomKeyword(currentPreferences?.customKeywords || '');
      setEmailNotificationsEnabled(
        currentPreferences?.emailNotificationsEnabled !== undefined
          ? currentPreferences.emailNotificationsEnabled
          : true
      );
      setFilterQuery('');
    }
  }, [isOpen, currentPreferences, user]);

  if (!isOpen) return null;

  const grantsEnabled = opportunityTypes.includes('grants');
  const rfpsEnabled = opportunityTypes.includes('rfps');

  const toggleOpportunityType = (type) => {
    if (opportunityTypes.includes(type)) {
      if (opportunityTypes.length === 1) return;
      setOpportunityTypes(opportunityTypes.filter((t) => t !== type));
    } else {
      setOpportunityTypes([...opportunityTypes, type]);
    }
  };

  const isCategorySelected = (cat) =>
    selectedCategories.includes(cat.name) || selectedCategories.includes(cat.id);

  const toggleCategory = (cat) => {
    if (isCategorySelected(cat)) {
      setSelectedCategories(selectedCategories.filter((c) => c !== cat.name && c !== cat.id));
    } else {
      setSelectedCategories([...selectedCategories, cat.name]);
    }
  };

  const toggleRfpIndustry = (ind) => {
    if (selectedRfpIndustries.includes(ind.name)) {
      setSelectedRfpIndustries(selectedRfpIndustries.filter((i) => i !== ind.name));
    } else {
      setSelectedRfpIndustries([...selectedRfpIndustries, ind.name]);
    }
  };

  const isAgencySelected = (agency) =>
    selectedAgencies.includes(agency.id) ||
    selectedAgencies.includes(agency.code) ||
    selectedAgencies.includes(agency.name);

  const toggleAgency = (agency) => {
    if (isAgencySelected(agency)) {
      setSelectedAgencies(
        selectedAgencies.filter((a) => a !== agency.id && a !== agency.code && a !== agency.name)
      );
    } else {
      setSelectedAgencies([...selectedAgencies, agency.id]);
    }
  };

  const toggleRfpAgencyType = (typeId) => {
    if (selectedRfpAgencyTypes.includes(typeId)) {
      setSelectedRfpAgencyTypes(selectedRfpAgencyTypes.filter((t) => t !== typeId));
    } else {
      setSelectedRfpAgencyTypes([...selectedRfpAgencyTypes, typeId]);
    }
  };

  const toggleState = (code) => {
    if (selectedStates.includes(code)) {
      setSelectedStates(selectedStates.filter((s) => s !== code));
    } else {
      setSelectedStates([...selectedStates, code]);
    }
  };

  const handleReset = () => {
    setOpportunityTypes(['grants', 'rfps']);
    setSelectedCategories([]);
    setSelectedRfpIndustries([]);
    setSelectedAgencies([]);
    setSelectedRfpAgencyTypes([]);
    setSelectedStates([]);
    setSelectedOrgType('');
    setCustomKeyword('');
    setEmailNotificationsEnabled(true);
  };

  const handleSave = async () => {
    setLoading(true);
    const updated = {
      opportunityTypes,
      targetCategories: selectedCategories,
      targetRfpIndustries: selectedRfpIndustries,
      targetAgencies: selectedAgencies,
      targetRfpAgencyTypes: selectedRfpAgencyTypes,
      targetStates: selectedStates,
      organizationType: selectedOrgType,
      customKeywords: customKeyword.trim(),
      emailNotificationsEnabled,
      userId: user?._id || user?.id || null,
    };

    const token = authAPI.getToken();
    if (user || token) {
      try {
        await userAPI.updatePreferences(updated);
      } catch (err) {
        console.error('Failed to save preferences to MongoDB:', err);
      }
    }

    try {
      localStorage.setItem('gtc360_guest_preferences', JSON.stringify(updated));
    } catch {}

    if (onSave) onSave(updated);
    setLoading(false);
    onClose();
  };

  const filteredCategories = CATEGORIES_LOOKUP.filter((c) =>
    c.name.toLowerCase().includes(filterQuery.toLowerCase()) ||
    c.id.toLowerCase().includes(filterQuery.toLowerCase())
  );

  const filteredRfpIndustries = RFP_INDUSTRIES_LOOKUP.filter((ind) =>
    ind.name.toLowerCase().includes(filterQuery.toLowerCase())
  );

  const filteredAgencies = AGENCIES_LOOKUP.filter(
    (a) =>
      a.name.toLowerCase().includes(filterQuery.toLowerCase()) ||
      a.id.toLowerCase().includes(filterQuery.toLowerCase()) ||
      a.code.toLowerCase().includes(filterQuery.toLowerCase())
  );

  const filteredStates = US_STATES_LOOKUP.filter(
    (s) =>
      s.name.toLowerCase().includes(filterQuery.toLowerCase()) ||
      s.code.toLowerCase().includes(filterQuery.toLowerCase())
  );

  const totalSelectedCount =
    selectedCategories.length +
    selectedRfpIndustries.length +
    selectedAgencies.length +
    selectedRfpAgencyTypes.length +
    selectedStates.length;

  return (
    <div
      style={{
        position: 'fixed',
        inset: 0,
        background: 'rgba(12, 29, 51, 0.65)',
        backdropFilter: 'blur(5px)',
        display: 'grid',
        placeItems: 'center',
        zIndex: 200,
        padding: '20px',
      }}
    >
      <div
        className="animate-slide-up"
        style={{
          background: '#FFFFFF',
          width: '100%',
          maxWidth: '820px',
          maxHeight: '90vh',
          borderRadius: '14px',
          border: '1px solid var(--line)',
          boxShadow: '0 24px 48px rgba(20,45,76,0.2)',
          display: 'flex',
          flexDirection: 'column',
          overflow: 'hidden',
        }}
      >
        {/* Modal Header */}
        <div
          style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            padding: '20px 24px',
            borderBottom: '1px solid var(--line)',
            background: 'var(--mist)',
          }}
        >
          <div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '4px' }}>
              <h3
                style={{
                  fontFamily: 'var(--display)',
                  fontSize: '19px',
                  fontWeight: '700',
                  color: 'var(--navy)',
                  margin: 0,
                }}
              >
                Build Your Funding &amp; RFP Profile
              </h3>
              {totalSelectedCount > 0 && (
                <span
                  style={{
                    fontSize: '11px',
                    fontWeight: '700',
                    background: 'var(--brass)',
                    color: '#FFFFFF',
                    padding: '2px 8px',
                    borderRadius: '100px',
                  }}
                >
                  {totalSelectedCount} active
                </span>
              )}
            </div>
            <p style={{ fontSize: '13px', color: 'var(--muted)', margin: 0 }}>
              Choose matching Grants, RFP industries, funders, and states for your dashboard and email alerts.
            </p>
          </div>

          <button
            onClick={onClose}
            style={{
              background: 'transparent',
              border: 'none',
              cursor: 'pointer',
              color: 'var(--muted)',
              padding: '6px',
              borderRadius: '6px',
            }}
          >
            <X size={20} />
          </button>
        </div>

        {/* Guest Mode Notification */}
        {!user && (
          <div
            style={{
              padding: '9px 24px',
              background: '#FFFBEB',
              borderBottom: '1px solid #FEF3C7',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              fontSize: '12px',
              gap: '12px',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#B45309' }}>
              <AlertCircle size={15} style={{ flexShrink: 0 }} />
              <span>
                <strong>Guest Mode:</strong> Sign in to save preferences permanently and enable email alerts.
              </span>
            </div>
            {onOpenAuth && (
              <button
                type="button"
                onClick={() => {
                  onClose();
                  onOpenAuth();
                }}
                style={{
                  background: 'var(--brass)',
                  color: '#FFFFFF',
                  border: 'none',
                  borderRadius: '5px',
                  padding: '4px 12px',
                  fontSize: '11.5px',
                  fontWeight: '600',
                  cursor: 'pointer',
                  whiteSpace: 'nowrap',
                  flexShrink: 0,
                }}
              >
                Sign In
              </button>
            )}
          </div>
        )}

        {/* Tab Navigation */}
        <div
          style={{
            display: 'flex',
            alignItems: 'center',
            gap: '8px',
            padding: '12px 24px',
            background: '#FFFFFF',
            borderBottom: '1px solid var(--line)',
            flexWrap: 'wrap',
          }}
        >
          <button
            type="button"
            onClick={() => {
              setActiveTab('categories');
              setFilterQuery('');
            }}
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              padding: '6px 14px',
              borderRadius: '6px',
              fontSize: '13px',
              fontWeight: activeTab === 'categories' ? '700' : '500',
              background: activeTab === 'categories' ? 'var(--navy)' : 'transparent',
              color: activeTab === 'categories' ? '#FFFFFF' : '#475569',
              border: 'none',
              cursor: 'pointer',
            }}
          >
            <Tag size={13} />
            <span>Topics &amp; Industries ({selectedCategories.length + selectedRfpIndustries.length})</span>
          </button>

          <button
            type="button"
            onClick={() => {
              setActiveTab('agencies');
              setFilterQuery('');
            }}
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              padding: '6px 14px',
              borderRadius: '6px',
              fontSize: '13px',
              fontWeight: activeTab === 'agencies' ? '700' : '500',
              background: activeTab === 'agencies' ? 'var(--navy)' : 'transparent',
              color: activeTab === 'agencies' ? '#FFFFFF' : '#475569',
              border: 'none',
              cursor: 'pointer',
            }}
          >
            <Building size={13} />
            <span>Funders &amp; States ({selectedAgencies.length + selectedRfpAgencyTypes.length + selectedStates.length})</span>
          </button>

          <button
            type="button"
            onClick={() => {
              setActiveTab('org');
              setFilterQuery('');
            }}
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              padding: '6px 14px',
              borderRadius: '6px',
              fontSize: '13px',
              fontWeight: activeTab === 'org' ? '700' : '500',
              background: activeTab === 'org' ? 'var(--navy)' : 'transparent',
              color: activeTab === 'org' ? '#FFFFFF' : '#475569',
              border: 'none',
              cursor: 'pointer',
            }}
          >
            <Sliders size={13} />
            <span>Org Type &amp; Keywords</span>
          </button>

          <button
            type="button"
            onClick={() => {
              setActiveTab('notifications');
              setFilterQuery('');
            }}
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              padding: '6px 14px',
              borderRadius: '6px',
              fontSize: '13px',
              fontWeight: activeTab === 'notifications' ? '700' : '500',
              background: activeTab === 'notifications' ? 'var(--navy)' : 'transparent',
              color: activeTab === 'notifications' ? '#FFFFFF' : '#475569',
              border: 'none',
              cursor: 'pointer',
            }}
          >
            <Bell size={13} />
            <span>Email Alerts {emailNotificationsEnabled ? '•' : '(Off)'}</span>
          </button>
        </div>

        {/* Modal Body */}
        <div style={{ padding: '20px 24px', overflowY: 'auto', flex: 1 }}>
          {/* TAB 1: Scope, Grant Topics & RFP Industries */}
          {activeTab === 'categories' && (
            <div>
              <div style={{ display: 'flex', gap: '10px', marginBottom: '16px', flexWrap: 'wrap' }}>
                <button
                  type="button"
                  onClick={() => toggleOpportunityType('grants')}
                  style={{
                    padding: '8px 14px',
                    borderRadius: '8px',
                    border: grantsEnabled ? '1.5px solid var(--navy)' : '1px solid var(--line)',
                    background: grantsEnabled ? 'var(--navy)' : '#FFFFFF',
                    color: grantsEnabled ? '#FFFFFF' : '#334155',
                    fontSize: '12.5px',
                    fontWeight: '600',
                    cursor: 'pointer',
                  }}
                >
                  {grantsEnabled ? '✓ ' : ''}Federal &amp; State Grants
                </button>
                <button
                  type="button"
                  onClick={() => toggleOpportunityType('rfps')}
                  style={{
                    padding: '8px 14px',
                    borderRadius: '8px',
                    border: rfpsEnabled ? '1.5px solid var(--navy)' : '1px solid var(--line)',
                    background: rfpsEnabled ? 'var(--navy)' : '#FFFFFF',
                    color: rfpsEnabled ? '#FFFFFF' : '#334155',
                    fontSize: '12.5px',
                    fontWeight: '600',
                    cursor: 'pointer',
                  }}
                >
                  {rfpsEnabled ? '✓ ' : ''}Government RFPs &amp; Bids
                </button>
              </div>

              <div
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: '8px',
                  background: 'var(--mist)',
                  border: '1px solid var(--line)',
                  borderRadius: '6px',
                  padding: '8px 12px',
                  marginBottom: '16px',
                }}
              >
                <Search size={15} style={{ color: 'var(--muted)' }} />
                <input
                  type="text"
                  placeholder="Search grant topics and RFP industries..."
                  value={filterQuery}
                  onChange={(e) => setFilterQuery(e.target.value)}
                  style={{
                    border: 'none',
                    background: 'transparent',
                    outline: 'none',
                    fontSize: '13px',
                    width: '100%',
                    color: 'var(--navy)',
                  }}
                />
              </div>

              {grantsEnabled && (
                <div style={{ marginBottom: rfpsEnabled ? '20px' : 0 }}>
                  <div style={{ fontSize: '12px', fontWeight: '700', color: 'var(--navy)', marginBottom: '8px' }}>
                    Grant Focus Areas
                  </div>
                  <div
                    style={{
                      display: 'grid',
                      gridTemplateColumns: 'repeat(auto-fill, minmax(230px, 1fr))',
                      gap: '10px',
                    }}
                  >
                    {filteredCategories.map((cat) => {
                      const isSelected = isCategorySelected(cat);
                      return (
                        <button
                          key={cat.id}
                          type="button"
                          onClick={() => toggleCategory(cat)}
                          style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            padding: '10px 12px',
                            borderRadius: '8px',
                            border: isSelected ? '1.5px solid var(--brass)' : '1px solid var(--line)',
                            background: isSelected ? 'var(--brass-wash)' : '#FFFFFF',
                            color: isSelected ? 'var(--brass-text)' : '#334155',
                            fontSize: '12.5px',
                            fontWeight: isSelected ? '700' : '500',
                            cursor: 'pointer',
                            textAlign: 'left',
                          }}
                        >
                          <span>{cat.name}</span>
                          {isSelected ? <Check size={14} /> : <Plus size={14} />}
                        </button>
                      );
                    })}
                  </div>
                </div>
              )}

              {rfpsEnabled && (
                <div>
                  <div style={{ fontSize: '12px', fontWeight: '700', color: 'var(--navy)', marginBottom: '8px' }}>
                    RFP &amp; Bid Industries
                  </div>
                  <div
                    style={{
                      display: 'grid',
                      gridTemplateColumns: 'repeat(auto-fill, minmax(230px, 1fr))',
                      gap: '10px',
                    }}
                  >
                    {filteredRfpIndustries.map((ind) => {
                      const isSelected = selectedRfpIndustries.includes(ind.name);
                      return (
                        <button
                          key={ind.id}
                          type="button"
                          onClick={() => toggleRfpIndustry(ind)}
                          style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            padding: '10px 12px',
                            borderRadius: '8px',
                            border: isSelected ? '1.5px solid var(--brass)' : '1px solid var(--line)',
                            background: isSelected ? 'var(--brass-wash)' : '#FFFFFF',
                            color: isSelected ? 'var(--brass-text)' : '#334155',
                            fontSize: '12.5px',
                            fontWeight: isSelected ? '700' : '500',
                            cursor: 'pointer',
                            textAlign: 'left',
                          }}
                        >
                          <span>{ind.name}</span>
                          {isSelected ? <Check size={14} /> : <Plus size={14} />}
                        </button>
                      );
                    })}
                  </div>
                </div>
              )}
            </div>
          )}

          {/* TAB 2: Funders & States */}
          {activeTab === 'agencies' && (
            <div>
              <div
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: '8px',
                  background: 'var(--mist)',
                  border: '1px solid var(--line)',
                  borderRadius: '6px',
                  padding: '8px 12px',
                  marginBottom: '16px',
                }}
              >
                <Search size={15} style={{ color: 'var(--muted)' }} />
                <input
                  type="text"
                  placeholder="Filter agencies or states..."
                  value={filterQuery}
                  onChange={(e) => setFilterQuery(e.target.value)}
                  style={{
                    border: 'none',
                    background: 'transparent',
                    outline: 'none',
                    fontSize: '13px',
                    width: '100%',
                    color: 'var(--navy)',
                  }}
                />
              </div>

              {rfpsEnabled && (
                <div style={{ marginBottom: '18px' }}>
                  <div style={{ fontSize: '12px', fontWeight: '700', color: 'var(--navy)', marginBottom: '8px' }}>
                    RFP Agency Levels
                  </div>
                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(180px, 1fr))', gap: '8px' }}>
                    {RFP_AGENCY_TYPES.map((lvl) => {
                      const isSelected = selectedRfpAgencyTypes.includes(lvl.id);
                      return (
                        <button
                          key={lvl.id}
                          type="button"
                          onClick={() => toggleRfpAgencyType(lvl.id)}
                          style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            padding: '9px 12px',
                            borderRadius: '8px',
                            border: isSelected ? '1.5px solid var(--brass)' : '1px solid var(--line)',
                            background: isSelected ? 'var(--brass-wash)' : '#FFFFFF',
                            color: isSelected ? 'var(--brass-text)' : '#334155',
                            fontSize: '12px',
                            fontWeight: isSelected ? '700' : '500',
                            cursor: 'pointer',
                            textAlign: 'left',
                          }}
                        >
                          <span>{lvl.name}</span>
                          {isSelected ? <Check size={13} /> : <Plus size={13} />}
                        </button>
                      );
                    })}
                  </div>
                </div>
              )}

              <div style={{ marginBottom: grantsEnabled ? '18px' : 0 }}>
                <div style={{ fontSize: '12px', fontWeight: '700', color: 'var(--navy)', marginBottom: '8px' }}>
                  Target States ({selectedStates.length || 'All'})
                </div>
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(150px, 1fr))', gap: '8px' }}>
                  {filteredStates.map((st) => {
                    const isSelected = selectedStates.includes(st.code);
                    return (
                      <button
                        key={st.code}
                        type="button"
                        onClick={() => toggleState(st.code)}
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                          padding: '8px 10px',
                          borderRadius: '7px',
                          border: isSelected ? '1.5px solid var(--brass)' : '1px solid var(--line)',
                          background: isSelected ? 'var(--brass-wash)' : '#FFFFFF',
                          color: isSelected ? 'var(--brass-text)' : '#334155',
                          fontSize: '12px',
                          fontWeight: isSelected ? '700' : '500',
                          cursor: 'pointer',
                          textAlign: 'left',
                        }}
                      >
                        <span>{st.name} ({st.code})</span>
                        {isSelected ? <Check size={12} /> : <Plus size={12} />}
                      </button>
                    );
                  })}
                </div>
              </div>

              {grantsEnabled && (
                <div>
                  <div style={{ fontSize: '12px', fontWeight: '700', color: 'var(--navy)', marginBottom: '8px' }}>
                    Preferred Grant Funders
                  </div>
                  <div
                    style={{
                      display: 'grid',
                      gridTemplateColumns: 'repeat(auto-fill, minmax(290px, 1fr))',
                      gap: '10px',
                    }}
                  >
                    {filteredAgencies.map((agency) => {
                      const isSelected = isAgencySelected(agency);
                      return (
                        <button
                          key={agency.id}
                          type="button"
                          onClick={() => toggleAgency(agency)}
                          style={{
                            display: 'flex',
                            alignItems: 'flex-start',
                            justifyContent: 'space-between',
                            padding: '10px 12px',
                            borderRadius: '8px',
                            border: isSelected ? '1.5px solid var(--brass)' : '1px solid var(--line)',
                            background: isSelected ? 'var(--brass-wash)' : '#FFFFFF',
                            color: isSelected ? 'var(--brass-text)' : '#334155',
                            fontSize: '12.5px',
                            fontWeight: isSelected ? '700' : '500',
                            cursor: 'pointer',
                            textAlign: 'left',
                            gap: '8px',
                          }}
                        >
                          <div>
                            <span style={{ fontWeight: '700', marginRight: '6px' }}>{agency.code}</span>
                            <span>{agency.name}</span>
                          </div>
                          {isSelected ? <Check size={14} /> : <Plus size={14} />}
                        </button>
                      );
                    })}
                  </div>
                </div>
              )}
            </div>
          )}

          {/* TAB 3: Org Type & Keywords */}
          {activeTab === 'org' && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>
              <div>
                <label style={{ fontSize: '13px', fontWeight: '700', color: 'var(--navy)', display: 'block', marginBottom: '8px' }}>
                  Applicant Organization Structure
                </label>
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(280px, 1fr))', gap: '8px' }}>
                  {ORG_TYPES.map((org) => {
                    const isSelected = selectedOrgType === org.id;
                    return (
                      <button
                        key={org.id}
                        type="button"
                        onClick={() => setSelectedOrgType(isSelected ? '' : org.id)}
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                          padding: '10px 12px',
                          borderRadius: '8px',
                          border: isSelected ? '1.5px solid var(--brass)' : '1px solid var(--line)',
                          background: isSelected ? 'var(--brass-wash)' : '#FFFFFF',
                          color: isSelected ? 'var(--brass-text)' : '#334155',
                          fontSize: '12.5px',
                          fontWeight: isSelected ? '700' : '500',
                          cursor: 'pointer',
                          textAlign: 'left',
                        }}
                      >
                        <span>{org.name}</span>
                        {isSelected && <Check size={14} />}
                      </button>
                    );
                  })}
                </div>
              </div>

              <div style={{ borderTop: '1px solid var(--line)', paddingTop: '14px', display: 'flex', flexDirection: 'column', gap: '6px' }}>
                <label style={{ fontSize: '12px', fontWeight: '700', color: 'var(--navy)' }}>
                  Target Keywords / Solicitation Terms (Optional)
                </label>
                <input
                  type="text"
                  placeholder="e.g. cybersecurity, EV charging, cloud migration, bilingual education..."
                  value={customKeyword}
                  onChange={(e) => setCustomKeyword(e.target.value)}
                  style={{
                    padding: '8px 12px',
                    borderRadius: '6px',
                    border: '1px solid var(--line)',
                    fontSize: '13px',
                    outline: 'none',
                    color: 'var(--navy)',
                  }}
                />
              </div>
            </div>
          )}

          {/* TAB 4: Email Notifications */}
          {activeTab === 'notifications' && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>
              <div
                style={{
                  background: '#FFFFFF',
                  border: '1px solid var(--line)',
                  borderRadius: '10px',
                  padding: '20px',
                }}
              >
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '16px', flexWrap: 'wrap' }}>
                  <div style={{ maxWidth: '520px' }}>
                    <h4 style={{ fontSize: '15px', fontWeight: '700', color: 'var(--navy)', margin: '0 0 4px 0' }}>
                      Grant &amp; RFP Opportunity Email Alerts
                    </h4>
                    <p style={{ fontSize: '12.5px', color: 'var(--muted)', margin: 0, lineHeight: '1.45' }}>
                      Automatically notify <strong>{user?.email || 'your registered email'}</strong> when new Grants and/or RFPs match your saved profile.
                    </p>
                  </div>

                  <button
                    type="button"
                    role="switch"
                    aria-checked={emailNotificationsEnabled}
                    onClick={() => setEmailNotificationsEnabled(!emailNotificationsEnabled)}
                    style={{
                      position: 'relative',
                      width: '54px',
                      height: '28px',
                      borderRadius: '30px',
                      background: emailNotificationsEnabled ? 'var(--brass)' : '#CBD5E1',
                      border: 'none',
                      cursor: 'pointer',
                      padding: 0,
                      flexShrink: 0,
                    }}
                  >
                    <span
                      style={{
                        display: 'block',
                        width: '22px',
                        height: '22px',
                        borderRadius: '50%',
                        backgroundColor: '#FFFFFF',
                        transform: emailNotificationsEnabled ? 'translateX(28px)' : 'translateX(3px)',
                        transition: 'transform 0.2s ease',
                      }}
                    />
                  </button>
                </div>
              </div>
            </div>
          )}
        </div>

        {/* Modal Footer */}
        <div
          style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            padding: '16px 24px',
            borderTop: '1px solid var(--line)',
            background: 'var(--mist)',
          }}
        >
          <button
            type="button"
            onClick={handleReset}
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              background: 'transparent',
              border: 'none',
              color: '#64748B',
              fontSize: '13px',
              fontWeight: '600',
              cursor: 'pointer',
            }}
          >
            <RotateCcw size={13} />
            <span>Reset All Criteria</span>
          </button>

          <div style={{ display: 'flex', gap: '10px' }}>
            <button
              type="button"
              onClick={onClose}
              style={{
                background: '#FFFFFF',
                border: '1px solid var(--line)',
                color: 'var(--navy)',
                borderRadius: '6px',
                padding: '9px 18px',
                fontSize: '13.5px',
                fontWeight: '600',
                cursor: 'pointer',
              }}
            >
              Cancel
            </button>

            <button
              type="button"
              onClick={handleSave}
              disabled={loading}
              style={{
                background: 'var(--navy)',
                border: '1px solid var(--navy)',
                color: '#FFFFFF',
                borderRadius: '6px',
                padding: '9px 22px',
                fontSize: '13.5px',
                fontWeight: '600',
                cursor: 'pointer',
                opacity: loading ? 0.7 : 1,
              }}
            >
              {loading ? 'Saving...' : 'Save & Find Matches'}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
