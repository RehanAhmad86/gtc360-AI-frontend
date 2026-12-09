import React, { useEffect, useMemo, useState } from 'react';
import { useSearchParams, useNavigate } from 'react-router-dom';
import { Search, ChevronDown, MapPin, Building2, Clock3, FileText, ArrowUpRight } from 'lucide-react';
import Pagination from '../components/dashboard/Pagination';
import { rfpsAPI } from '../services/rfps';

const initialPageSize = 24;
const sortOptions = [
  { value: 'posted_desc', label: 'Recently posted' },
  { value: 'deadline_asc', label: 'Soonest deadline' },
  { value: 'deadline_desc', label: 'Latest deadline' },
];

function formatDate(value) {
  if (!value) return 'No deadline listed';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return 'No deadline listed';
  return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' }).format(date);
}

function FilterSelect({ label, value, options, onChange }) {
  return (
    <label className="rfp-filter-pill">
      <span>{label}</span>
      <select value={value} onChange={(event) => onChange(event.target.value)} aria-label={label}>
        {options.map((option) => (
          <option value={option.value} key={`${option.value}-${option.label}`}>{option.label}</option>
        ))}
      </select>
      <ChevronDown size={13} aria-hidden="true" />
    </label>
  );
}

function filterOptions(values, emptyLabel) {
  return [
    { value: '', label: emptyLabel },
    ...values.map((value) => ({ value, label: value })),
  ];
}

export default function RfpsPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const navigate = useNavigate();
  const initialQuery = searchParams.get('q') || '';
  const [searchInput, setSearchInput] = useState(initialQuery);
  const [query, setQuery] = useState(initialQuery);
  const [filters, setFilters] = useState({
    industry: searchParams.get('industry') || '',
    state: searchParams.get('state') || '',
    agencyType: searchParams.get('agencyType') || '',
    status: searchParams.get('status') || '',
    source: searchParams.get('source') || '',
    sort: searchParams.get('sort') || 'posted_desc',
  });
  const [page, setPage] = useState(Math.max(1, Number(searchParams.get('page')) || 1));
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [result, setResult] = useState({ rfps: [], total: 0, totalPages: 0 });
  const [facets, setFacets] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    const controller = new AbortController();
    setLoading(true);
    setError('');
    rfpsAPI.list({
      q: query,
      ...filters,
      page,
      pageSize,
      includeFacets: facets === null ? 'true' : '',
    }, controller.signal)
      .then((data) => {
        setResult(data);
        if (data.facets) setFacets(data.facets);
      })
      .catch((requestError) => {
        if (requestError.name !== 'AbortError') setError(requestError.message);
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false);
      });
    return () => controller.abort();
  }, [query, filters, page, pageSize, facets]);

  useEffect(() => {
    const nextParams = new URLSearchParams();
    if (query) nextParams.set('q', query);
    Object.entries(filters).forEach(([key, value]) => {
      if (value && value !== 'posted_desc') nextParams.set(key, value);
    });
    if (page > 1) nextParams.set('page', String(page));
    setSearchParams(nextParams, { replace: true });
  }, [query, filters, page, setSearchParams]);

  const updateFilter = (key, value) => {
    setFilters((current) => ({ ...current, [key]: value }));
    setPage(1);
  };

  const industryOptions = useMemo(() => filterOptions(facets?.industries || [], 'All Industries'), [facets]);
  const stateOptions = useMemo(() => [
    { value: '', label: 'All States' },
    ...(facets?.states || []).map((state) => ({
      value: state.stateCode || state.state,
      label: state.stateCode ? `${state.state} (${state.stateCode})` : state.state,
    })),
  ], [facets]);
  const agencyOptions = useMemo(() => filterOptions(facets?.agencyTypes || [], 'All Agency Levels'), [facets]);

  return (
    <div style={{ background: '#FAFBFC', minHeight: '100vh', color: 'var(--navy)' }}>
      <section className="rfp-hero">
        <div className="rfp-hero-inner">
          <p className="rfp-eyebrow">PUBLIC PROCUREMENT INTELLIGENCE</p>
          <h1>Find government bids and RFPs</h1>
          <p className="rfp-hero-copy">
            Search public-sector solicitations from state, local, education, and federal agencies.
          </p>
          <form
            className="rfp-search-form"
            onSubmit={(event) => {
              event.preventDefault();
              setQuery(searchInput.trim());
              setPage(1);
            }}
          >
            <Search size={18} aria-hidden="true" />
            <input
              type="search"
              value={searchInput}
              onChange={(event) => setSearchInput(event.target.value)}
              placeholder="Search opportunities, agencies, or solicitation numbers"
              aria-label="Search RFP solicitations"
            />
            <button type="submit">Search RFPs</button>
          </form>
          <div className="rfp-filter-row">
            <FilterSelect
              label="Industry"
              value={filters.industry}
              options={industryOptions}
              onChange={(value) => updateFilter('industry', value)}
            />
            <FilterSelect
              label="State"
              value={filters.state}
              options={stateOptions}
              onChange={(value) => updateFilter('state', value)}
            />
            <FilterSelect
              label="Agency Level"
              value={filters.agencyType}
              options={agencyOptions}
              onChange={(value) => updateFilter('agencyType', value)}
            />
            <FilterSelect
              label="Status"
              value={filters.status}
              options={[
                { value: '', label: 'All Statuses' },
                { value: 'open', label: 'Open' },
                { value: 'closed', label: 'Closed' },
              ]}
              onChange={(value) => updateFilter('status', value)}
            />
            <FilterSelect
              label="Source"
              value={filters.source}
              options={[
                { value: '', label: 'All Sources' },
                { value: 'govspend', label: 'GovSpend' },
                { value: 'sam.gov', label: 'SAM.gov' },
              ]}
              onChange={(value) => updateFilter('source', value)}
            />
          </div>
        </div>
      </section>

      <main className="rfp-results" id="rfps-results-top">
        <div className="rfp-results-toolbar">
          <div>
            <h2>Government solicitations</h2>
            <p>{loading ? 'Updating results…' : `${result.total.toLocaleString()} solicitations found`}</p>
          </div>
          <label className="rfp-sort-label">
            <span>Sort by</span>
            <select value={filters.sort} onChange={(event) => updateFilter('sort', event.target.value)}>
              {sortOptions.map((option) => <option value={option.value} key={option.value}>{option.label}</option>)}
            </select>
          </label>
        </div>

        {error && <div className="rfp-message rfp-error" role="alert">{error}</div>}
        {!error && loading && <div className="rfp-message">Loading solicitations…</div>}
        {!error && !loading && result.rfps.length === 0 && (
          <div className="rfp-message">
            <h3>No solicitations match those filters</h3>
            <p>Try a broader search or clear one or more filters.</p>
          </div>
        )}

        {!error && !loading && result.rfps.length > 0 && (
          <div className="rfp-card-list">
            {result.rfps.map((rfp) => (
              <button
                type="button"
                className="rfp-list-card"
                key={rfp.rfpId}
                onClick={() => navigate(`/rfps/${encodeURIComponent(rfp.slug)}`)}
              >
                <div className="rfp-list-card-main">
                  <div className="rfp-badge-row">
                    <span className={`rfp-status-badge ${rfp.status === 'closed' ? 'is-closed' : 'is-open'}`}>
                      {rfp.status === 'closed' ? 'Closed' : 'Open'}
                    </span>
                    <span className="rfp-source-badge">{rfp.source === 'sam.gov' ? 'SAM.gov' : 'GovSpend'}</span>
                    {rfp.industryCategory && <span className="rfp-category-badge">{rfp.industryCategory}</span>}
                  </div>
                  <h3>{rfp.title}</h3>
                  <p className="rfp-list-agency">{rfp.agency || rfp.department || 'Public agency'}</p>
                  <div className="rfp-list-meta">
                    <span><FileText size={14} /> {rfp.solicitationNumber || 'Solicitation number not listed'}</span>
                    <span><MapPin size={14} /> {rfp.state || rfp.stateCode || 'Location not listed'}</span>
                    <span><Building2 size={14} /> {rfp.agencyType || 'Agency level not listed'}</span>
                  </div>
                </div>
                <div className="rfp-deadline">
                  <span><Clock3 size={15} /> Due date</span>
                  <strong>{formatDate(rfp.dueDate)}</strong>
                  <span className="rfp-card-link">View solicitation <ArrowUpRight size={14} /></span>
                </div>
              </button>
            ))}
          </div>
        )}

        {!error && result.total > 0 && (
          <Pagination
            currentPage={page}
            totalItems={result.total}
            pageSize={pageSize}
            onPageChange={(nextPage) => {
              setPage(nextPage);
              document.getElementById('rfps-results-top')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }}
            onPageSizeChange={(nextSize) => {
              setPageSize(nextSize);
              setPage(1);
            }}
            pageSizeOptions={[24, 48, 96]}
            itemLabel="solicitations"
          />
        )}
      </main>
    </div>
  );
}
