import React from 'react';
import { getPublicRfpUrl } from '../../utils/rfpLinks';

const industries = [
  ['Information Technology & Software', 'information-technology'],
  ['Cybersecurity, Security & Surveillance', 'cybersecurity-and-security'],
  ['Construction & Infrastructure', 'construction-and-infrastructure'],
  ['Architecture & Engineering', 'architecture-and-engineering'],
  ['Water, Wastewater & Utilities', 'water-wastewater-and-utilities'],
  ['Electrical, Plumbing & HVAC', 'electrical-plumbing-and-hvac'],
  ['Transportation, Vehicles & Fleet', 'transportation-and-fleet'],
  ['Healthcare & Medical Services', 'healthcare-and-medical'],
  ['Environmental & Waste Management', 'environmental-and-waste'],
  ['Energy, Solar & Clean Tech', 'energy-and-solar'],
  ['Janitorial, Cleaning & Facilities Maintenance', 'janitorial-and-facilities'],
  ['Marketing, Branding & Communications', 'marketing-branding-and-communications'],
  ['Auditing, Finance & Accounting', 'auditing-finance-and-accounting'],
  ['Legal & Compliance Services', 'legal-and-compliance'],
  ['Staffing, HR & Recruiting', 'staffing-hr-and-recruiting'],
  ['Education & Training', 'education-and-training'],
  ['Management & Strategy Consulting', 'consulting-and-management'],
  ['Social, Housing & Human Services', 'social-and-human-services'],
  ['Translation & Interpretation', 'translation-and-interpretation'],
  ['Printing, Mail & Office Supplies', 'printing-mail-and-office-supplies'],
  ['Food Services & Catering', 'food-and-catering'],
  ['Public Safety & Emergency Management', 'public-safety-and-emergency'],
  ['Parks, Recreation & Tourism', 'parks-recreation-and-tourism'],
  ['Equipment, Machinery & Industrial Supplies', 'equipment-and-industrial-supplies'],
];

const states = [
  'Alabama', 'Alaska', 'Arizona', 'Arkansas', 'California', 'Colorado', 'Connecticut', 'Delaware',
  'District of Columbia', 'Florida', 'Georgia', 'Hawaii', 'Idaho', 'Illinois', 'Indiana', 'Iowa',
  'Kansas', 'Kentucky', 'Louisiana', 'Maine', 'Maryland', 'Massachusetts', 'Michigan', 'Minnesota',
  'Mississippi', 'Missouri', 'Montana', 'Nebraska', 'Nevada', 'New Hampshire', 'New Jersey',
  'New Mexico', 'New York', 'North Carolina', 'North Dakota', 'Ohio', 'Oklahoma', 'Oregon',
  'Pennsylvania', 'Rhode Island', 'South Carolina', 'South Dakota', 'Tennessee', 'Texas', 'Utah',
  'Vermont', 'Virginia', 'Washington', 'West Virginia', 'Wisconsin', 'Wyoming', 'Alberta',
  'British Columbia', 'Manitoba', 'New Brunswick', 'Newfoundland and Labrador', 'Nova Scotia',
  'Ontario', 'Prince Edward Island', 'Quebec', 'Saskatchewan', 'Yukon',
];

function toSlug(value) {
  return value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}

function BrowseSection({ title, links }) {
  return (
    <section className="rfp-browse-section">
      <h2>{title}</h2>
      <div className="rfp-browse-pills">
        {links.map(([label, slug]) => (
          <a className="rfp-browse-pill" href={getPublicRfpUrl(slug)} key={slug}>
            {label}
          </a>
        ))}
      </div>
    </section>
  );
}

export default function RfpBrowseLinks() {
  return (
    <div className="rfp-browse-panel">
      <BrowseSection title="Browse RFPs & Government Bids by Industry" links={industries} />
      <BrowseSection
        title="Browse RFPs & Government Bids by State"
        links={states.map((state) => [state, toSlug(state)])}
      />
    </div>
  );
}
