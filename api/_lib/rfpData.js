import { createHash } from 'node:crypto';

export const INDUSTRY_CATEGORIES = {
  'information-technology': 'Information Technology & Software',
  'cybersecurity-and-security': 'Cybersecurity & Security',
  'construction-and-infrastructure': 'Construction & Infrastructure',
  'architecture-and-engineering': 'Architecture & Engineering',
  'water-wastewater-and-utilities': 'Water/Wastewater & Utilities',
  'electrical-plumbing-and-hvac': 'Electrical/Plumbing & HVAC',
  'transportation-and-fleet': 'Transportation & Fleet',
  'healthcare-and-medical': 'Healthcare & Medical',
  'environmental-and-waste': 'Environmental & Waste',
  'energy-and-solar': 'Energy & Solar',
  'janitorial-and-facilities': 'Janitorial & Facilities',
  'marketing-branding-and-communications': 'Marketing & Communications',
  'auditing-finance-and-accounting': 'Auditing/Finance & Accounting',
  'legal-and-compliance': 'Legal & Compliance',
  'staffing-hr-and-recruiting': 'Staffing/HR & Recruiting',
  'education-and-training': 'Education & Training',
  'consulting-and-management': 'Management & Strategy Consulting',
  'social-and-human-services': 'Social & Human Services',
  'translation-and-interpretation': 'Translation & Interpretation',
  'printing-mail-and-office-supplies': 'Printing/Mail & Office Supplies',
  'food-and-catering': 'Food & Catering',
  'public-safety-and-emergency': 'Public Safety & Emergency',
  'parks-recreation-and-tourism': 'Parks/Recreation & Tourism',
  'equipment-and-industrial-supplies': 'Equipment & Industrial Supplies',
};

const NAICS_CATEGORY_PREFIXES = [
  ['2382', 'electrical-plumbing-and-hvac'],
  ['2213', 'water-wastewater-and-utilities'],
  ['2211', 'energy-and-solar'],
  ['2212', 'energy-and-solar'],
  ['334', 'information-technology'],
  ['335', 'electrical-plumbing-and-hvac'],
  ['323', 'printing-mail-and-office-supplies'],
  ['4244', 'food-and-catering'],
  ['4241', 'printing-mail-and-office-supplies'],
  ['4236', 'electrical-plumbing-and-hvac'],
  ['423', 'equipment-and-industrial-supplies'],
  ['311', 'food-and-catering'],
  ['312', 'food-and-catering'],
  ['541930', 'translation-and-interpretation'],
  ['54162', 'environmental-and-waste'],
  ['5411', 'legal-and-compliance'],
  ['5412', 'auditing-finance-and-accounting'],
  ['5413', 'architecture-and-engineering'],
  ['5415', 'information-technology'],
  ['5416', 'consulting-and-management'],
  ['5418', 'marketing-branding-and-communications'],
  ['5613', 'staffing-hr-and-recruiting'],
  ['5616', 'cybersecurity-and-security'],
  ['5617', 'janitorial-and-facilities'],
  ['562', 'environmental-and-waste'],
  ['621', 'healthcare-and-medical'],
  ['622', 'healthcare-and-medical'],
  ['623', 'social-and-human-services'],
  ['624', 'social-and-human-services'],
  ['491', 'printing-mail-and-office-supplies'],
  ['492', 'printing-mail-and-office-supplies'],
  ['488', 'transportation-and-fleet'],
  ['8111', 'transportation-and-fleet'],
  ['811', 'equipment-and-industrial-supplies'],
  ['922', 'public-safety-and-emergency'],
  ['23', 'construction-and-infrastructure'],
  ['22', 'water-wastewater-and-utilities'],
  ['48', 'transportation-and-fleet'],
  ['49', 'transportation-and-fleet'],
  ['61', 'education-and-training'],
  ['62', 'healthcare-and-medical'],
  ['71', 'parks-recreation-and-tourism'],
  ['72', 'food-and-catering'],
  ['31', 'equipment-and-industrial-supplies'],
  ['32', 'equipment-and-industrial-supplies'],
  ['33', 'equipment-and-industrial-supplies'],
];

const stateEntries = [
  ['Alabama', 'AL'], ['Alaska', 'AK'], ['Arizona', 'AZ'], ['Arkansas', 'AR'], ['California', 'CA'],
  ['Colorado', 'CO'], ['Connecticut', 'CT'], ['Delaware', 'DE'], ['Florida', 'FL'], ['Georgia', 'GA'],
  ['Hawaii', 'HI'], ['Idaho', 'ID'], ['Illinois', 'IL'], ['Indiana', 'IN'], ['Iowa', 'IA'],
  ['Kansas', 'KS'], ['Kentucky', 'KY'], ['Louisiana', 'LA'], ['Maine', 'ME'], ['Maryland', 'MD'],
  ['Massachusetts', 'MA'], ['Michigan', 'MI'], ['Minnesota', 'MN'], ['Mississippi', 'MS'],
  ['Missouri', 'MO'], ['Montana', 'MT'], ['Nebraska', 'NE'], ['Nevada', 'NV'], ['New Hampshire', 'NH'],
  ['New Jersey', 'NJ'], ['New Mexico', 'NM'], ['New York', 'NY'], ['North Carolina', 'NC'],
  ['North Dakota', 'ND'], ['Ohio', 'OH'], ['Oklahoma', 'OK'], ['Oregon', 'OR'], ['Pennsylvania', 'PA'],
  ['Rhode Island', 'RI'], ['South Carolina', 'SC'], ['South Dakota', 'SD'], ['Tennessee', 'TN'],
  ['Texas', 'TX'], ['Utah', 'UT'], ['Vermont', 'VT'], ['Virginia', 'VA'], ['Washington', 'WA'],
  ['West Virginia', 'WV'], ['Wisconsin', 'WI'], ['Wyoming', 'WY'], ['District of Columbia', 'DC'],
  ['American Samoa', 'AS'], ['Northern Mariana Islands', 'MP'], ['Puerto Rico', 'PR'], ['Guam', 'GU'],
  ['U.S. Virgin Islands', 'VI'], ['Federated States of Micronesia', 'FM'], ['Palau', 'PW'],
  ['Alberta', 'AB'], ['British Columbia', 'BC'], ['Manitoba', 'MB'], ['New Brunswick', 'NB'],
  ['Newfoundland and Labrador', 'NL'], ['Northwest Territories', 'NT'], ['Nova Scotia', 'NS'],
  ['Nunavut', 'NU'], ['Ontario', 'ON'], ['Prince Edward Island', 'PE'], ['Quebec', 'QC'],
  ['Saskatchewan', 'SK'], ['Yukon', 'YT'],
];

const stateNameByCode = new Map(stateEntries.map(([name, code]) => [code.toLowerCase(), name]));
const stateCodeByName = new Map(stateEntries.map(([name, code]) => [name.toLowerCase(), code]));
export const STATE_NAMES_BY_CODE = Object.fromEntries(stateEntries.map(([name, code]) => [code, name]));

export function normalizeState(stateValue, stateCodeValue) {
  const stateText = String(stateValue || '').trim();
  const codeText = String(stateCodeValue || '').trim().toUpperCase();
  const resolvedCode = stateNameByCode.has(codeText.toLowerCase())
    ? codeText
    : stateCodeByName.get(codeText.toLowerCase()) ||
      (stateNameByCode.has(stateText.toLowerCase()) ? stateText.toUpperCase() : stateCodeByName.get(stateText.toLowerCase())) ||
      '';
  const codeName = stateNameByCode.get(resolvedCode.toLowerCase());
  const nameCode = stateCodeByName.get(stateText.toLowerCase());
  if (codeName) return { state: codeName, stateCode: resolvedCode };
  if (nameCode) return { state: stateNameByCode.get(nameCode.toLowerCase()), stateCode: nameCode };
  return {
    state: stateText,
    stateCode: codeText,
  };
}

export function industryCategoryFor(slug, title = '') {
  const cleanSlug = String(slug || '').trim().toLowerCase();
  if (INDUSTRY_CATEGORIES[cleanSlug]) return INDUSTRY_CATEGORIES[cleanSlug];

  const words = `${cleanSlug} ${title}`.toLowerCase();
  const keywordMappings = [
    [['software', 'information technology', 'it services'], 'information-technology'],
    [['cybersecurity', 'security'], 'cybersecurity-and-security'],
    [['construction', 'infrastructure'], 'construction-and-infrastructure'],
    [['architecture', 'engineering'], 'architecture-and-engineering'],
    [['wastewater', 'water utility', 'utilities'], 'water-wastewater-and-utilities'],
    [['electrical', 'plumbing', 'hvac'], 'electrical-plumbing-and-hvac'],
    [['transportation', 'fleet'], 'transportation-and-fleet'],
    [['healthcare', 'medical'], 'healthcare-and-medical'],
    [['environmental', 'waste management'], 'environmental-and-waste'],
    [['energy', 'solar'], 'energy-and-solar'],
    [['janitorial', 'facilities'], 'janitorial-and-facilities'],
    [['marketing', 'communications', 'branding'], 'marketing-branding-and-communications'],
    [['auditing', 'finance', 'accounting'], 'auditing-finance-and-accounting'],
    [['legal', 'compliance'], 'legal-and-compliance'],
    [['staffing', 'recruiting', 'human resources'], 'staffing-hr-and-recruiting'],
    [['education', 'training'], 'education-and-training'],
    [['consulting', 'management'], 'consulting-and-management'],
    [['social services', 'human services'], 'social-and-human-services'],
    [['translation', 'interpretation'], 'translation-and-interpretation'],
    [['printing', 'mail', 'office supplies'], 'printing-mail-and-office-supplies'],
    [['food', 'catering'], 'food-and-catering'],
    [['public safety', 'emergency'], 'public-safety-and-emergency'],
    [['parks', 'recreation', 'tourism'], 'parks-recreation-and-tourism'],
    [['equipment', 'industrial supplies'], 'equipment-and-industrial-supplies'],
  ];

  for (const [keywords, categorySlug] of keywordMappings) {
    if (keywords.some((keyword) => words.includes(keyword))) return INDUSTRY_CATEGORIES[categorySlug];
  }
  return 'General Procurement';
}

export function industryForSam(naicsCode, title = '', overview = '') {
  const naicsDigits = String(naicsCode || '').match(/\d+/)?.[0] || '';
  const prefixMatch = NAICS_CATEGORY_PREFIXES.find(([prefix]) => naicsDigits.startsWith(prefix));
  if (prefixMatch) {
    const industrySlug = prefixMatch[1];
    return { industrySlug, industryCategory: INDUSTRY_CATEGORIES[industrySlug] };
  }

  const industryCategory = industryCategoryFor('', `${title} ${overview}`);
  const industrySlug = Object.keys(INDUSTRY_CATEGORIES)
    .find((slug) => INDUSTRY_CATEGORIES[slug] === industryCategory) || '';
  return { industrySlug, industryCategory };
}

export function normalizeSolicitationNumber(value) {
  return String(value || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
}

export function slugifyRfpTitle(value) {
  return String(value || 'rfp-solicitation')
    .normalize('NFKD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 120)
    .replace(/-+$/g, '') || 'rfp-solicitation';
}

export function createUniqueRfpSlug(title, rfpId, slugOwners = new Map()) {
  const hash = createHash('sha256').update(String(rfpId)).digest('hex');
  const base = slugifyRfpTitle(title);
  for (let length = 10; length <= hash.length; length += 2) {
    const candidate = `${base}-${hash.slice(0, length)}`;
    const owner = slugOwners.get(candidate);
    if (!owner || owner === rfpId) {
      slugOwners.set(candidate, rfpId);
      return candidate;
    }
  }
  const candidate = `${base}-${Buffer.from(String(rfpId)).toString('base64url')}`;
  if (slugOwners.has(candidate) && slugOwners.get(candidate) !== rfpId) {
    throw new Error('Could not generate a unique slug for an RFP identifier.');
  }
  slugOwners.set(candidate, rfpId);
  return candidate;
}

export function parseDate(value) {
  if (value === null || value === undefined || value === '') return null;
  const normalized = typeof value === 'string'
    ? value.trim().replace(/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?)$/, '$1T$2Z')
    : value;
  const parsed = normalized instanceof Date ? normalized : new Date(normalized);
  return Number.isNaN(parsed.getTime()) || parsed.getUTCFullYear() > 2100 ? null : parsed;
}

export function cleanNarrative(value) {
  return String(value || '')
    .replace(/<br\s*\/?>/gi, '\n')
    .replace(/<\/(?:p|div|li|h[1-6])\s*>/gi, '\n')
    .replace(/<[^>]*>/g, ' ')
    .replace(/&#(\d+);/g, (_, code) => String.fromCodePoint(Number(code)))
    .replace(/&#x([0-9a-f]+);/gi, (_, code) => String.fromCodePoint(parseInt(code, 16)))
    .replace(/&nbsp;/gi, ' ')
    .replace(/&amp;/gi, '&')
    .replace(/&quot;/gi, '"')
    .replace(/&#39;|&apos;/gi, "'")
    .replace(/&lt;/gi, '<')
    .replace(/&gt;/gi, '>')
    .replace(/[ \t]+\n/g, '\n')
    .replace(/\n{3,}/g, '\n\n')
    .replace(/[ \t]{2,}/g, ' ')
    .trim();
}

export function computedStatus(dueDate, now = new Date()) {
  if (!dueDate) return 'open';
  const todayUtc = new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate()));
  return new Date(dueDate) < todayUtc ? 'closed' : 'open';
}

function firstValue(...values) {
  return values.find((value) => value !== undefined && value !== null && String(value).trim() !== '');
}

function parseDocuments(value) {
  if (!Array.isArray(value)) return [];
  return value.map((document) => {
    if (typeof document === 'string') return { name: document, url: document, size: '' };
    if (!document || typeof document !== 'object') return null;
    return {
      name: String(firstValue(document.name, document.title, document.fileName, document.filename) || ''),
      url: String(firstValue(document.url, document.href, document.downloadUrl, document.download_url) || ''),
      size: String(firstValue(document.size, document.fileSize, document.file_size) || ''),
    };
  }).filter((document) => document && (document.name || document.url));
}

function parseAwardAmount(value) {
  if (value === null || value === undefined || value === '') return null;
  const parsed = Number(String(value).replace(/[$,\s]/g, ''));
  return Number.isFinite(parsed) ? parsed : null;
}

export function normalizeRfp(raw, slug) {
  const rfpId = String(firstValue(raw.rfp_id, raw.rfpId, raw.NoticeId, raw.noticeId) || '').trim();
  const title = String(firstValue(raw.title, raw.Title) || '').trim();
  if (!rfpId || !title) throw new Error('RFP source record must include rfp_id/NoticeId and title.');

  const solicitationNumber = String(firstValue(
    raw.bid_number, raw.solicitationNumber, raw['Sol#'], raw.Sol, raw.SolicitationNumber,
  ) || '').trim();
  const publishDate = parseDate(firstValue(raw.publish_date, raw.publishDate, raw.PostedDate));
  const dueDate = parseDate(firstValue(raw.due_date, raw.dueDate, raw.ResponseDeadLine));
  const sourceValue = String(firstValue(raw.source, raw.Source) || 'govspend').toLowerCase();
  const source = sourceValue.includes('sam') ? 'sam.gov' : 'govspend';
  const stateInfo = normalizeState(firstValue(raw.state, raw.State), firstValue(raw.state_code, raw.stateCode));
  const industrySlug = String(firstValue(raw.industry_slug, raw.industrySlug) || '').trim();
  const documents = parseDocuments(firstValue(raw.documents, raw.Attachments));
  const nigpValue = firstValue(raw.nigp_codes, raw.nigpCodes);
  const nigpCodes = Array.isArray(nigpValue)
    ? nigpValue.map((code) => String(code).trim()).filter(Boolean)
    : String(nigpValue || '').split('|').map((code) => code.trim()).filter(Boolean);
  const agencyType = String(firstValue(raw.agency_type, raw.agencyType, raw.AgencyType) || 'State & Local').trim();

  return {
    rfpId,
    solicitationNumber,
    title,
    slug,
    overview: cleanNarrative(firstValue(raw.overview, raw.description, raw.Description)),
    agency: String(firstValue(raw.agency, raw.Agency) || '').trim(),
    agencyType,
    department: String(firstValue(raw.department, raw.Department) || '').trim(),
    ...stateInfo,
    publishDate,
    dueDate,
    dueDateRaw: String(firstValue(raw.due_date_raw, raw.dueDateRaw, raw.ResponseDeadLine) || ''),
    status: computedStatus(dueDate),
    procurementVehicle: String(firstValue(raw.procurement_vehicle, raw.procurementVehicle) || 'RFP / Bid').trim(),
    fiscalYear: String(firstValue(raw.fiscal_year, raw.fiscalYear) || '').trim(),
    typeCode: String(firstValue(raw.type_code, raw.typeCode) || '').trim(),
    locationCode: String(firstValue(raw.location_code, raw.locationCode) || '').trim(),
    allowElectronicQuote: String(firstValue(raw.allow_electronic_quote, raw.allowElectronicQuote) || '').trim(),
    industrySlug,
    industryCategory: industryCategoryFor(industrySlug, title),
    nigpCodes,
    naicsCode: String(firstValue(raw.naicsCode, raw.naics_code, raw.NAICSCode) || '').trim(),
    noticeType: String(firstValue(raw.noticeType, raw.notice_type, raw.Type) || '').trim(),
    setAsideCode: String(firstValue(raw.setAsideCode, raw.set_aside_code, raw.TypeOfSetAside) || '').trim(),
    setAside: String(firstValue(raw.setAside, raw.set_aside, raw.SetAside) || '').trim(),
    awardAmount: parseAwardAmount(firstValue(raw.awardAmount, raw.award_amount, raw.AwardAmount)),
    awardee: String(firstValue(raw.awardee, raw.Awardee) || '').trim(),
    buyerContact: String(firstValue(raw.buyer_contact, raw.buyerContact, raw.ContactInfo) || '').trim(),
    rfpUrl: String(firstValue(raw.rfp_url, raw.rfpUrl, raw.UILink) || '').trim(),
    sourceUrl: String(firstValue(raw.source_url, raw.sourceUrl) || '').trim(),
    documentsCount: Number(firstValue(raw.documents_count, raw.documentsCount) ?? documents.length) || 0,
    documents,
    source,
  };
}
