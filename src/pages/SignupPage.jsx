import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Lock, Mail, Building2, AlertCircle, ArrowRight } from 'lucide-react';
import { authAPI, userAPI } from '../services/api';

const ORG_TYPES = [
  'Nonprofit 501(c)(3)',
  'Higher Education - Public',
  'Higher Education - Private',
  'Municipality / Local Government',
  'Small Business (SBIR / STTR)',
  'Tribal Government / Organization',
  'School District / Educational Agency',
  'For-Profit Enterprise',
];

export default function SignupPage({ onAuthSuccess }) {
  const navigate = useNavigate();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [organizationType, setOrganizationType] = useState(ORG_TYPES[0]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);

    try {
      let initialOpportunityTypes = ['grants', 'rfps'];
      let initialCategories = [];
      let initialRfpIndustries = [];
      let initialAgencies = [];
      let initialRfpAgencyTypes = [];
      let initialStates = [];
      let customKeywords = '';
      let emailNotificationsEnabled = true;

      try {
        const guestPrefsStr = localStorage.getItem('gtc360_guest_preferences');
        if (guestPrefsStr) {
          const guestPrefs = JSON.parse(guestPrefsStr);
          if (Array.isArray(guestPrefs.opportunityTypes) && guestPrefs.opportunityTypes.length > 0) {
            initialOpportunityTypes = guestPrefs.opportunityTypes;
          }
          if (guestPrefs.targetCategories) initialCategories = guestPrefs.targetCategories;
          if (guestPrefs.targetRfpIndustries) initialRfpIndustries = guestPrefs.targetRfpIndustries;
          if (guestPrefs.targetAgencies) initialAgencies = guestPrefs.targetAgencies;
          if (guestPrefs.targetRfpAgencyTypes) initialRfpAgencyTypes = guestPrefs.targetRfpAgencyTypes;
          if (guestPrefs.targetStates) initialStates = guestPrefs.targetStates;
          if (guestPrefs.customKeywords) customKeywords = guestPrefs.customKeywords;
          if (typeof guestPrefs.emailNotificationsEnabled === 'boolean') {
            emailNotificationsEnabled = guestPrefs.emailNotificationsEnabled;
          }
        }
      } catch {}

      const data = await authAPI.signup({
        email,
        password,
        organizationType,
        opportunityTypes: initialOpportunityTypes,
        targetCategories: initialCategories,
        targetRfpIndustries: initialRfpIndustries,
        targetAgencies: initialAgencies,
        targetRfpAgencyTypes: initialRfpAgencyTypes,
        targetStates: initialStates,
        customKeywords,
        emailNotificationsEnabled,
      });

      const finalUser = data.user;

      if (onAuthSuccess) onAuthSuccess(finalUser);

      // Always force to preferences after signup
      navigate('/preferences', { replace: true, state: { fromSignup: true } });
    } catch (err) {
      const msg = err.response?.data?.detail || 'Registration failed. Please try again.';
      setError(msg);
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="auth-page">
      <div className="auth-card animate-slide-up">
        <div className="auth-header">
          <div className="auth-logo-section">
            <img
              src="/GrantSignal_logo_Alt.png"
              alt="GrantSignal 360°"
              className="auth-logo"
            />
          </div>
          <h1 className="auth-title" style={{ fontSize: '20px', lineHeight: '1.3' }}>
            Find the funding opportunities that fit your organization.
          </h1>
          <p className="auth-subtitle">
            GrantSignal 360° uses your organization’s priorities, eligibility, and funding goals to identify and prioritize relevant grant opportunities.
          </p>
        </div>

        <form onSubmit={handleSubmit} className="auth-form">
          {error && (
            <div className="auth-error">
              <AlertCircle size={16} />
              <span>{error}</span>
            </div>
          )}

          <div className="auth-field">
            <label className="auth-label">Organization Entity Type</label>
            <div className="auth-input-wrapper">
              <Building2 size={16} className="auth-input-icon" />
              <select value={organizationType} onChange={(e) => setOrganizationType(e.target.value)} className="auth-input auth-select">
                {ORG_TYPES.map((t) => (
                  <option key={t} value={t}>{t}</option>
                ))}
              </select>
            </div>
          </div>

          <div className="auth-field">
            <label className="auth-label">Email Address</label>
            <div className="auth-input-wrapper">
              <Mail size={16} className="auth-input-icon" />
              <input type="email" required value={email} onChange={(e) => setEmail(e.target.value)} placeholder="name@organization.org" className="auth-input" />
            </div>
          </div>

          <div className="auth-field">
            <label className="auth-label">Password</label>
            <div className="auth-input-wrapper">
              <Lock size={16} className="auth-input-icon" />
              <input type="password" required minLength={6} value={password} onChange={(e) => setPassword(e.target.value)} placeholder="Create a secure password" className="auth-input" />
            </div>
          </div>

          <button type="submit" disabled={loading} className="auth-submit-btn">
            {loading ? <span>Creating Account...</span> : <><span>Get Started</span><ArrowRight size={16} /></>}
          </button>
        </form>

        <div className="auth-footer">
          <p>Already have an account?</p>
          <Link to="/login" className="auth-link">Sign In</Link>
        </div>
      </div>
    </div>
  );
}
