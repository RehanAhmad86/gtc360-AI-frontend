import fs from 'node:fs';
import { Readable } from 'node:stream';
import { pipeline } from 'node:stream/promises';
import { parse } from 'csv-parse';
import iconv from 'iconv-lite';
import Rfp from './Rfp.js';
import { connectDb } from './db.js';
import {
  cleanNarrative,
  createUniqueRfpSlug,
  industryForSam,
  normalizeSolicitationNumber,
  normalizeState,
  parseDate,
} from './rfpData.js';

export const SAM_CSV_URL = 'https://s3.amazonaws.com/falcdn.us.sam.gov/data-services/Contract%20Opportunities/datagov/ContractOpportunitiesFullCSV.csv';
export const DEFAULT_SAM_CSV_PATH = 'C:\\Users\\PMLS\\Downloads\\ContractOpportunitiesFullCSV.csv';

const OPEN_NOTICE_TYPES = new Set([
  'combined synopsis/solicitation',
  'solicitation',
  'presolicitation',
  'sources sought',
]);

function cleanText(value) {
  return cleanNarrative(value).replace(/\s+/g, ' ').trim();
}

function tomorrowUtc(now = new Date()) {
  return new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate() + 1));
}

function comparePostedDate(left, right) {
  const leftTime = left.publishDate?.getTime() || 0;
  const rightTime = right.publishDate?.getTime() || 0;
  if (leftTime !== rightTime) return leftTime - rightTime;
  return String(left.rfpId).localeCompare(String(right.rfpId));
}

function compareCandidateOrder(left, right) {
  const postedOrder = comparePostedDate(right, left);
  if (postedOrder !== 0) return postedOrder;
  return (left.dueDate?.getTime() || Number.MAX_SAFE_INTEGER)
    - (right.dueDate?.getTime() || Number.MAX_SAFE_INTEGER);
}

function candidateFromRow(row) {
  const rfpId = cleanText(row.NoticeId);
  if (!rfpId) return null;

  const title = cleanText(row.Title);
  const description = cleanText(row.Description).slice(0, 1500);
  const solicitationNumber = cleanText(row['Sol#']) || rfpId;
  const stateValue = cleanText(row.PopState) || cleanText(row.State);
  const stateInfo = normalizeState(stateValue, '');
  const noticeType = cleanText(row.Type);
  const industry = industryForSam(row.NaicsCode, title, description);
  const buyerContact = [
    row.PrimaryContactFullname,
    row.PrimaryContactEmail,
    row.PrimaryContactPhone,
  ].map(cleanText).filter(Boolean).join(' · ');
  const link = cleanText(row.Link);

  return {
    active: cleanText(row.Active).toLowerCase() === 'yes',
    rfpId,
    solicitationNumber,
    title,
    slug: '',
    overview: description,
    agency: cleanText(row['Department/Ind.Agency']),
    agencyType: 'Federal',
    department: cleanText(row['Sub-Tier']) || cleanText(row.Office),
    ...stateInfo,
    publishDate: parseDate(row.PostedDate),
    dueDate: parseDate(row.ResponseDeadLine),
    dueDateRaw: String(row.ResponseDeadLine || '').trim(),
    status: 'open',
    procurementVehicle: noticeType || 'RFP / Bid',
    fiscalYear: '',
    typeCode: noticeType,
    locationCode: '',
    allowElectronicQuote: '',
    ...industry,
    nigpCodes: [],
    naicsCode: cleanText(row.NaicsCode),
    noticeType,
    setAsideCode: cleanText(row.SetASideCode),
    setAside: cleanText(row.SetASide),
    awardAmount: null,
    awardee: '',
    buyerContact,
    rfpUrl: link,
    sourceUrl: link,
    documentsCount: 0,
    documents: [],
    source: 'sam.gov',
  };
}

async function openCsvStream({ csvPath, useFeed }) {
  if (!useFeed) return fs.createReadStream(csvPath);

  const response = await fetch(SAM_CSV_URL);
  if (!response.ok || !response.body) {
    throw new Error(`SAM.gov CSV download failed with HTTP ${response.status}.`);
  }
  return Readable.fromWeb(response.body);
}

async function* readSamRows({ csvPath, useFeed }) {
  const source = await openCsvStream({ csvPath, useFeed });
  const decoder = iconv.decodeStream('win1252');
  const parser = parse({
    bom: true,
    columns: (headers) => headers.map((header) => header.trim()),
    relax_column_count: true,
    skip_empty_lines: true,
    trim: true,
  });

  const pipelinePromise = pipeline(source, decoder, parser);
  pipelinePromise.catch(() => {});
  try {
    for await (const row of parser) yield row;
    await pipelinePromise;
  } catch (error) {
    await pipelinePromise.catch(() => {});
    throw error;
  }
}

async function loadExistingRecords(RfpModel) {
  const govSpendSolicitations = new Set();
  const samBySolicitation = new Map();
  const samById = new Map();
  const allIds = new Set();
  const slugOwners = new Map();
  const cursor = RfpModel.find(
    {},
    { _id: 1, rfpId: 1, slug: 1, source: 1, solicitationNumber: 1, publishDate: 1 },
  ).lean().cursor();

  for await (const record of cursor) {
    allIds.add(record.rfpId);
    if (record.slug) slugOwners.set(record.slug, record.rfpId);
    if (record.source === 'sam.gov') {
      samById.set(record.rfpId, record);
      const key = normalizeSolicitationNumber(record.solicitationNumber);
      if (key) {
        const previous = samBySolicitation.get(key);
        if (!previous || comparePostedDate(record, previous) > 0) samBySolicitation.set(key, record);
      }
    } else {
      const key = normalizeSolicitationNumber(record.solicitationNumber);
      if (key) govSpendSolicitations.add(key);
    }
  }

  return { govSpendSolicitations, samBySolicitation, samById, allIds, slugOwners };
}

function laterAmendment(candidate, existing) {
  if (!existing) return false;
  return comparePostedDate(candidate, existing) > 0;
}

function actionForCandidate(candidate, existing) {
  if (!existing) return 'insert';
  return laterAmendment(candidate, existing) ? 'update' : '';
}

function toOperation(candidate, action, existing, now) {
  const { active: _active, ...record } = candidate;
  const rfp = {
    ...record,
    updatedAt: now,
  };

  if (action === 'update') {
    return {
      updateOne: {
        filter: { _id: existing._id },
        update: { $set: rfp },
      },
    };
  }
  return {
    updateOne: {
      filter: { rfpId: candidate.rfpId },
      update: { $set: rfp, $setOnInsert: { createdAt: now } },
      upsert: true,
    },
  };
}

export async function syncSamRfps({
  csvPath = process.env.SAM_CSV_PATH || DEFAULT_SAM_CSV_PATH,
  useFeed = false,
  limit = 1000,
  allowFewer = false,
  expectedCountBefore,
  requiredInsertedCount,
} = {}) {
  if (!Number.isInteger(limit) || limit < 1) throw new Error('SAM sync limit must be a positive integer.');

  const RfpModel = await connectDb();
  await RfpModel.createIndexes();
  const countBefore = await RfpModel.countDocuments({});
  if (expectedCountBefore !== undefined && countBefore !== expectedCountBefore) {
    throw new Error(`Expected ${expectedCountBefore} existing RFPs before import; found ${countBefore}. No records were written.`);
  }

  const existing = await loadExistingRecords(RfpModel);
  const newestBySolicitation = new Map();
  let rowsRead = 0;

  for await (const row of readSamRows({ csvPath, useFeed })) {
    rowsRead += 1;
    const rfpId = cleanText(row.NoticeId);
    if (!rfpId) continue;

    const solicitationNumber = cleanText(row['Sol#']) || rfpId;
    const normalizedSolicitation = normalizeSolicitationNumber(solicitationNumber);
    if (normalizedSolicitation && existing.govSpendSolicitations.has(normalizedSolicitation)) continue;

    const key = normalizedSolicitation || `NOTICE:${rfpId.toUpperCase()}`;
    const previous = newestBySolicitation.get(key);
    const postedDate = parseDate(row.PostedDate);
    if (previous) {
      const previousTime = previous.publishDate?.getTime() || 0;
      const currentTime = postedDate?.getTime() || 0;
      if (currentTime < previousTime || (currentTime === previousTime && rfpId <= previous.rfpId)) continue;
    }

    const candidate = candidateFromRow(row);
    if (candidate) newestBySolicitation.set(key, candidate);
  }

  const cutoff = tomorrowUtc();
  const eligible = [...newestBySolicitation.values()].filter((candidate) => (
    candidate.active
    &&
    OPEN_NOTICE_TYPES.has(candidate.noticeType.toLowerCase())
    && candidate.dueDate
    && candidate.dueDate >= cutoff
    && candidate.title
  )).sort(compareCandidateOrder);

  const candidates = [];
  const seenIds = new Set();
  for (const candidate of eligible) {
    if (seenIds.has(candidate.rfpId)) continue;
    seenIds.add(candidate.rfpId);

    const solicitationKey = normalizeSolicitationNumber(candidate.solicitationNumber);
    const existingSam = existing.samBySolicitation.get(solicitationKey)
      || existing.samById.get(candidate.rfpId);
    const action = actionForCandidate(candidate, existingSam);
    if (!action && existing.allIds.has(candidate.rfpId) && !existingSam) continue;
    if (!action) continue;
    candidate.slug = existingSam?.slug
      || createUniqueRfpSlug(candidate.title, candidate.rfpId, existing.slugOwners);
    candidates.push({ candidate, action, existing: existingSam });
    if (candidates.length === limit) break;
  }

  if (!allowFewer && candidates.length < limit) {
    throw new Error(`Only ${candidates.length} eligible new or updated SAM.gov records were found; ${limit} are required. No records were written.`);
  }
  const insertCount = candidates.filter(({ action }) => action === 'insert').length;
  if (requiredInsertedCount !== undefined && insertCount !== requiredInsertedCount) {
    throw new Error(`Expected ${requiredInsertedCount} brand-new SAM.gov records; selected ${insertCount}. No records were written.`);
  }

  let inserted = 0;
  let updated = 0;
  const now = new Date();
  for (let offset = 0; offset < candidates.length; offset += 500) {
    const batch = candidates.slice(offset, offset + 500);
    const operations = batch.map(({ candidate, action, existing: current }) => (
      toOperation(candidate, action, current, now)
    ));
    const result = await RfpModel.bulkWrite(operations, { ordered: false });
    inserted += result.upsertedCount || 0;
    updated += result.modifiedCount || 0;
  }

  const countAfter = await RfpModel.countDocuments({});
  const stats = await RfpModel.db.db.command({ collStats: 'rfps' });
  return {
    rowsRead,
    eligibleCount: eligible.length,
    inserted,
    updated,
    countBefore,
    countAfter,
    storageSizeBytes: stats.storageSize,
    totalIndexSizeBytes: stats.totalIndexSize,
    selected: candidates.map(({ candidate }) => candidate),
  };
}
