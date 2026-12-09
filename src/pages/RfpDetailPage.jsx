import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, ArrowUpRight, CalendarDays, Clock3, Download, FileText, MapPin } from 'lucide-react';
import { rfpsAPI } from '../services/rfps';

function formatDate(value) {
  if (!value) return 'Not specified';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return 'Not specified';
  return new Intl.DateTimeFormat('en-US', { month: 'long', day: 'numeric', year: 'numeric' }).format(date);
}

function safeHttpUrl(value) {
  try {
    const url = new URL(value);
    return url.protocol === 'https:' || url.protocol === 'http:' ? url.href : '';
  } catch {
    return '';
  }
}

function deadlineSummary(rfp) {
  if (!rfp.dueDate) return { title: 'No deadline listed', detail: 'Confirm the response deadline with the issuing agency.' };
  const due = new Date(rfp.dueDate);
  if (Number.isNaN(due.getTime())) return { title: 'No deadline listed', detail: 'Confirm the response deadline with the issuing agency.' };
  const days = Math.ceil((due.getTime() - Date.now()) / 86400000);
  if (rfp.status === 'closed' || days < 0) return { title: 'Deadline passed', detail: `Closed ${formatDate(rfp.dueDate)}` };
  if (days === 0) return { title: 'Due today', detail: formatDate(rfp.dueDate) };
  return { title: `${days} day${days === 1 ? '' : 's'} remaining`, detail: formatDate(rfp.dueDate) };
}

function InfoCard({ title, children }) {
  return (
    <section className="rfp-detail-card">
      <h2>{title}</h2>
      {children}
    </section>
  );
}

function InfoRow({ label, value }) {
  return (
    <div className="rfp-info-row">
      <span>{label}</span>
      <strong>{value || 'Not specified'}</strong>
    </div>
  );
}

export default function RfpDetailPage() {
  const { slug } = useParams();
  const [rfp, setRfp] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    const controller = new AbortController();
    setLoading(true);
    setError('');
    rfpsAPI.getBySlug(slug, controller.signal)
      .then((data) => setRfp(data.rfp))
      .catch((requestError) => {
        if (requestError.name !== 'AbortError') setError(requestError.status === 404 ? 'not-found' : requestError.message);
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false);
      });
    return () => controller.abort();
  }, [slug]);

  if (loading) return <main className="rfp-detail-loading">Loading solicitation…</main>;
  if (error === 'not-found') {
    return (
      <main className="rfp-detail-loading">
        <h1>Solicitation not found</h1>
        <p>This RFP may have been removed or its link may be incorrect.</p>
        <Link to="/rfps" className="rfp-back-link"><ArrowLeft size={16} /> Browse RFPs</Link>
      </main>
    );
  }
  if (error || !rfp) {
    return (
      <main className="rfp-detail-loading" role="alert">
        <h1>Unable to load this solicitation</h1>
        <p>{error || 'Please try again.'}</p>
        <Link to="/rfps" className="rfp-back-link"><ArrowLeft size={16} /> Browse RFPs</Link>
      </main>
    );
  }

  const countdown = deadlineSummary(rfp);
  const sourceLabel = rfp.source === 'sam.gov' ? 'SAM.gov' : 'GovSpend';
  const officialUrl = safeHttpUrl(rfp.rfpUrl || rfp.sourceUrl);
  const location = [rfp.state, rfp.locationCode].filter(Boolean).join(' · ');

  return (
    <main className="rfp-detail-page">
      <Link to="/rfps" className="rfp-back-link"><ArrowLeft size={16} /> Back to RFPs</Link>
      <div className="rfp-detail-header">
        <div className="rfp-badge-row">
          <span className={`rfp-status-badge ${rfp.status === 'closed' ? 'is-closed' : 'is-open'}`}>
            {rfp.status === 'closed' ? 'Closed' : 'Open'}
          </span>
          <span className="rfp-source-badge">{sourceLabel}</span>
          {rfp.industryCategory && <span className="rfp-category-badge">{rfp.industryCategory}</span>}
        </div>
        <h1>{rfp.title}</h1>
        <p className="rfp-detail-agency">{rfp.agency || rfp.department || 'Public agency'}</p>
        <div className="rfp-list-meta">
          <span><FileText size={14} /> Solicitation #{rfp.solicitationNumber || 'Not listed'}</span>
          <span><MapPin size={14} /> {rfp.state || rfp.stateCode || 'Location not listed'}</span>
          <span><CalendarDays size={14} /> Posted {formatDate(rfp.publishDate)}</span>
        </div>
      </div>

      <div className="rfp-deadline-banner">
        <div className="rfp-deadline-icon"><Clock3 size={20} /></div>
        <div>
          <span>Response deadline</span>
          <strong>{countdown.title}</strong>
          <small>{countdown.detail}</small>
        </div>
        {officialUrl && (
          <a href={officialUrl} target="_blank" rel="noreferrer" className="rfp-official-link">
            {rfp.source === 'sam.gov' ? 'View Official SAM.gov Notice ↗' : 'Open source notice'}
            {rfp.source !== 'sam.gov' && <ArrowUpRight size={15} />}
          </a>
        )}
      </div>

      <div className="rfp-stat-grid">
        <div><span>Procurement Vehicle</span><strong>{rfp.procurementVehicle || 'RFP / Bid'}</strong></div>
        <div><span>Jurisdiction Level</span><strong>{rfp.agencyType || 'Not specified'}</strong></div>
        <div><span>Place of Performance</span><strong>{location || 'Not specified'}</strong></div>
        <div><span>Attached Documents</span><strong>{Number(rfp.documentsCount || rfp.documents?.length || 0)}</strong></div>
      </div>

      <div className="rfp-detail-grid">
        <div className="rfp-detail-main-column">
          <InfoCard title="Solicitation Overview">
            <p className="rfp-overview">{rfp.overview || 'The issuing agency has not provided an overview.'}</p>
          </InfoCard>

          <InfoCard title="Awarding Agency">
            <div className="rfp-info-list">
              <InfoRow label="Agency" value={rfp.agency} />
              <InfoRow label="Department" value={rfp.department} />
              <InfoRow label="Jurisdiction" value={location} />
              <InfoRow label="Agency Level" value={rfp.agencyType} />
              <InfoRow label="Buyer / Contact" value={rfp.buyerContact} />
              <InfoRow label="Fiscal Year" value={rfp.fiscalYear} />
              <InfoRow label="Source" value={sourceLabel} />
            </div>
          </InfoCard>

          <InfoCard title="Solicitation Documents & Addenda">
            {rfp.documents?.length ? (
              <ul className="rfp-document-list">
                {rfp.documents.map((document, index) => {
                  const url = safeHttpUrl(document.url);
                  return (
                    <li key={`${document.url}-${index}`}>
                      <FileText size={17} />
                      <div>
                        <strong>{document.name || `Solicitation document ${index + 1}`}</strong>
                        {document.size && <span>{document.size}</span>}
                      </div>
                      {url ? (
                        <a href={url} target="_blank" rel="noreferrer" download>
                          <Download size={16} /><span className="sr-only">Download document</span>
                        </a>
                      ) : <span className="rfp-document-unavailable">Link unavailable</span>}
                    </li>
                  );
                })}
              </ul>
            ) : Number(rfp.documentsCount || 0) > 0 ? (
              <p className="rfp-muted">
                {rfp.documentsCount} document{rfp.documentsCount === 1 ? '' : 's'} listed by the source, but download links are not available in this record.
              </p>
            ) : (
              <p className="rfp-muted">No documents or addenda are attached to this notice.</p>
            )}
          </InfoCard>
        </div>

        <aside className="rfp-detail-sidebar">
          <InfoCard title="At a Glance">
            <div className="rfp-info-list">
              <InfoRow label="Status" value={rfp.status === 'closed' ? 'Closed' : 'Open'} />
              <InfoRow label="Solicitation #" value={rfp.solicitationNumber} />
              <InfoRow label="Industry" value={rfp.industryCategory} />
              <InfoRow label="State" value={rfp.stateCode ? `${rfp.state || ''} (${rfp.stateCode})`.trim() : rfp.state} />
              <InfoRow label="Publish date" value={formatDate(rfp.publishDate)} />
              <InfoRow label="Due date" value={formatDate(rfp.dueDate)} />
              <InfoRow label="Notice type" value={rfp.noticeType || rfp.typeCode} />
              {rfp.source === 'sam.gov' && rfp.naicsCode && <InfoRow label="NAICS code" value={rfp.naicsCode} />}
              {rfp.source === 'sam.gov' && (rfp.setAside || rfp.setAsideCode) && (
                <InfoRow label="Set-aside" value={rfp.setAside || rfp.setAsideCode} />
              )}
            </div>
          </InfoCard>
          {rfp.nigpCodes?.length > 0 && (
            <InfoCard title="NIGP Codes">
              <div className="rfp-code-list">{rfp.nigpCodes.map((code) => <span key={code}>{code}</span>)}</div>
            </InfoCard>
          )}
        </aside>
      </div>
    </main>
  );
}
