import React, { useState, useEffect, useCallback } from 'react';
import { Routes, Route } from 'react-router-dom';
import Navbar from './components/layout/Navbar';
import Footer from './components/layout/Footer';
import LoginPage from './pages/LoginPage';
import SignupPage from './pages/SignupPage';
import SearchHistoryPage from './pages/SearchHistoryPage';
import PreferencesPage from './pages/PreferencesPage';
import DashboardPage from './pages/DashboardPage';
import HomePage from './pages/HomePage';
import PricingPage from './pages/PricingPage';
import RfpsPage from './pages/RfpsPage';
import RfpDetailPage from './pages/RfpDetailPage';
import ScrollToTop from './components/common/ScrollToTop';
import { authAPI, userAPI, matchingAPI, systemAPI } from './services/api';

export default function App() {
  const [user, setUser] = useState(authAPI.getCurrentUser());
  const [activePreferences, setActivePreferences] = useState(() => {
    const userPrefs = authAPI.getCurrentUser()?.preferences;
    if (userPrefs) return userPrefs;
    try {
      const savedGuest = localStorage.getItem('gtc360_guest_preferences');
      if (savedGuest) return JSON.parse(savedGuest);
    } catch {}
    return null;
  });
  const [matches, setMatches] = useState([]);
  const [comparedGrants, setComparedGrants] = useState([]);
  const [loading, setLoading] = useState(true);
  const [isSyncing, setIsSyncing] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [sourceFilter, setSourceFilter] = useState('all');
  const [currentPage, setCurrentPage] = useState(1);
  const [pageSize, setPageSize] = useState(24);
  const [isCompareOpen, setIsCompareOpen] = useState(false);
  const [systemStatus, setSystemStatus] = useState(null);

  useEffect(() => { setCurrentPage(1); }, [searchQuery, sourceFilter, activePreferences]);

  useEffect(() => {
    const handleAuthChange = () => {
      const u = authAPI.getCurrentUser();
      setUser(u);
      if (u?.preferences) setActivePreferences(u.preferences);
    };
    window.addEventListener('gtc360_auth_change', handleAuthChange);
    if (authAPI.getToken()) {
      userAPI.getProfile().catch(() => {});
    }
    return () => window.removeEventListener('gtc360_auth_change', handleAuthChange);
  }, []);

  // Synchronize current user plan state in cookies & localStorage
  // Since paid tiers are not yet implemented on the backend, only 'explorer' (Free Account) or 'visitor' (No Account) exist.
  useEffect(() => {
    authAPI.syncPlanStorage(user);
  }, [user]);

  const fetchMatches = useCallback(async (customPrefs = null) => {
    setLoading(true);
    try {
      const currentUser = user || authAPI.getCurrentUser();
      let prefsToUse = null;
      if (currentUser) {
        prefsToUse = customPrefs !== null ? customPrefs : (currentUser.preferences || activePreferences || null);
      }
      const res = await matchingAPI.getMatches({
        userId: currentUser?._id || currentUser?.id || null,
        preferences: prefsToUse,
        top_k: 5000,
      });
      setMatches(res.matches || []);
    } catch (err) {
      console.error('Failed to fetch AI matches:', err);
    } finally {
      setLoading(false);
    }
  }, [user, activePreferences]);

  useEffect(() => {
    fetchMatches();
    systemAPI.getHealth()
      .then((data) => setSystemStatus(data))
      .catch((err) => console.log('System health check notice:', err));
  }, []);

  const handleSyncGrants = async () => {
    setIsSyncing(true);
    try {
      await systemAPI.triggerSync(true);
      await fetchMatches();
    } catch (err) {
      alert('Sync notice: External API rate limit or network delay. Baseline funding dataset remains active.');
    } finally {
      setIsSyncing(false);
    }
  };

  const isUserAuthenticated = Boolean(user && (user._id || user.id || user.email));
  const currentPreferences = isUserAuthenticated ? (user.preferences || activePreferences || null) : null;
  const activeCategories = currentPreferences?.targetCategories || [];
  const activeAgencies = currentPreferences?.targetAgencies || [];
  const hasSavedPreferences = Boolean(
    isUserAuthenticated && (
      (activeCategories && activeCategories.length > 0) ||
      (currentPreferences?.targetRfpIndustries && currentPreferences.targetRfpIndustries.length > 0) ||
      (activeAgencies && activeAgencies.length > 0) ||
      (currentPreferences?.targetRfpAgencyTypes && currentPreferences.targetRfpAgencyTypes.length > 0) ||
      (currentPreferences?.targetStates && currentPreferences.targetStates.length > 0) ||
      (currentPreferences?.customKeywords && currentPreferences.customKeywords.trim().length > 0)
    )
  );

  useEffect(() => {
    if (!user) {
      setComparedGrants([]);
      setIsCompareOpen(false);
    }
  }, [user]);

  const handleAuthSuccess = (newUser) => {
    setUser(newUser);
    const prefs = newUser?.preferences || activePreferences;
    setActivePreferences(prefs);
    fetchMatches(prefs);
  };

  const handlePreferencesSaved = (newPrefs, updatedUser) => {
    setActivePreferences(newPrefs);
    if (updatedUser) setUser(updatedUser);
    fetchMatches(newPrefs);
  };

  return (
    <div style={{ minHeight: '100vh', display: 'flex', flexDirection: 'column' }}>
      <ScrollToTop />
      <Navbar
        user={user}
        onSyncGrants={handleSyncGrants}
        isSyncing={isSyncing}
        systemStatus={systemStatus}
        hasSavedPreferences={hasSavedPreferences}
        compareCount={comparedGrants.length}
        onOpenCompare={() => setIsCompareOpen(true)}
      />

      <Routes>
        <Route
          path="/"
          element={
            <HomePage
              user={user}
              matches={matches}
              onApplySearch={(q) => setSearchQuery(q)}
            />
          }
        />
        <Route
          path="/grants"
          element={
            <DashboardPage
              user={user}
              matches={matches}
              loading={loading}
              searchQuery={searchQuery}
              setSearchQuery={setSearchQuery}
              sourceFilter={sourceFilter}
              setSourceFilter={setSourceFilter}
              activePreferences={activePreferences}
              comparedGrants={comparedGrants}
              setComparedGrants={setComparedGrants}
              isCompareOpen={isCompareOpen}
              setIsCompareOpen={setIsCompareOpen}
              currentPage={currentPage}
              setCurrentPage={setCurrentPage}
              pageSize={pageSize}
              setPageSize={setPageSize}
              hasSavedPreferences={hasSavedPreferences}
            />
          }
        />
        <Route path="/rfps" element={<RfpsPage />} />
        <Route path="/rfps/:slug" element={<RfpDetailPage />} />
        <Route
          path="/dashboard"
          element={
            <DashboardPage
              user={user}
              matches={matches}
              loading={loading}
              searchQuery={searchQuery}
              setSearchQuery={setSearchQuery}
              sourceFilter={sourceFilter}
              setSourceFilter={setSourceFilter}
              activePreferences={activePreferences}
              comparedGrants={comparedGrants}
              setComparedGrants={setComparedGrants}
              isCompareOpen={isCompareOpen}
              setIsCompareOpen={setIsCompareOpen}
              currentPage={currentPage}
              setCurrentPage={setCurrentPage}
              pageSize={pageSize}
              setPageSize={setPageSize}
              hasSavedPreferences={hasSavedPreferences}
            />
          }
        />
        <Route path="/login" element={<LoginPage onAuthSuccess={handleAuthSuccess} />} />
        <Route path="/signup" element={<SignupPage onAuthSuccess={handleAuthSuccess} />} />
        <Route
          path="/preferences"
          element={
            <PreferencesPage
              user={user}
              onPreferencesSaved={handlePreferencesSaved}
            />
          }
        />
        <Route
          path="/search-history"
          element={
            <SearchHistoryPage
              onApplySearch={(q) => setSearchQuery(q)}
            />
          }
        />
        <Route path="/pricing" element={<PricingPage user={user} />} />
      </Routes>

      <Footer />
    </div>
  );
}
