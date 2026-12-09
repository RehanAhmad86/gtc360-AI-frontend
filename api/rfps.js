import { connectDb } from './_lib/db.js';
import { computedStatus, STATE_NAMES_BY_CODE } from './_lib/rfpData.js';

const sortOptions = {
  deadline_asc: { dueDate: 1, publishDate: -1, _id: 1 },
  posted_desc: { publishDate: -1, updatedAt: -1, _id: 1 },
  deadline_desc: { dueDate: -1, publishDate: -1, _id: 1 },
};

function sendError(res, status, message) {
  return res.status(status).json({ error: message });
}

export default async function handler(req, res) {
  if (req.method !== 'GET') {
    res.setHeader('Allow', 'GET');
    return sendError(res, 405, 'Method not allowed.');
  }

  const { q = '', industry = '', state = '', agencyType = '', status = '', source = '' } = req.query;
  const sort = String(req.query.sort || 'posted_desc');
  const page = Number(req.query.page || 1);
  const pageSize = Number(req.query.pageSize || 24);
  if (!Number.isInteger(page) || page < 1 || !Number.isInteger(pageSize) || pageSize < 1 || pageSize > 100) {
    return sendError(res, 400, 'Page must be a positive integer and pageSize must be between 1 and 100.');
  }
  if (!sortOptions[sort]) return sendError(res, 400, 'Unsupported sort order.');
  if (status && !['open', 'closed'].includes(String(status))) return sendError(res, 400, 'Unsupported status filter.');
  if (source && !['govspend', 'sam.gov'].includes(String(source).toLowerCase())) {
    return sendError(res, 400, 'Unsupported source filter.');
  }

  try {
    const Rfp = await connectDb();
    const filter = {};
    if (q && String(q).trim()) filter.$text = { $search: String(q).trim() };
    if (industry) filter.industryCategory = String(industry);
    if (state) {
      const stateFilter = String(state).trim();
      filter.stateCode = stateFilter.length === 2 ? stateFilter.toUpperCase() : undefined;
      if (stateFilter.length !== 2) filter.state = new RegExp(`^${stateFilter.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}$`, 'i');
      else delete filter.stateCode;
    }
    if (state && String(state).trim().length === 2) filter.stateCode = String(state).trim().toUpperCase();
    if (agencyType) filter.agencyType = String(agencyType);
    if (source) filter.source = String(source).toLowerCase();

    if (status === 'closed') {
      filter.dueDate = { $lt: new Date(Date.UTC(new Date().getUTCFullYear(), new Date().getUTCMonth(), new Date().getUTCDate())) };
    } else if (status === 'open') {
      const today = new Date();
      const startOfToday = new Date(Date.UTC(today.getUTCFullYear(), today.getUTCMonth(), today.getUTCDate()));
      filter.$and = [
        { $or: [{ dueDate: null }, { dueDate: { $gte: startOfToday } }] },
      ];
    }

    const includeFacets = req.query.includeFacets === 'true';
    const [records, total, facets] = await Promise.all([
      Rfp.find(filter)
        .sort(sortOptions[sort])
        .skip((page - 1) * pageSize)
        .limit(pageSize)
        .lean(),
      Rfp.countDocuments(filter),
      includeFacets
        ? Promise.all([
          Rfp.distinct('industryCategory', { industryCategory: { $nin: ['', null] } }),
          Rfp.distinct('stateCode', { stateCode: { $nin: ['', null] } }),
          Rfp.distinct('agencyType', { agencyType: { $nin: ['', null] } }),
        ]).then(([industries, stateCodes, agencyTypes]) => ({
          industries: industries.sort((a, b) => a.localeCompare(b)),
          states: stateCodes
            .sort()
            .map((stateCode) => ({ state: STATE_NAMES_BY_CODE[stateCode] || stateCode, stateCode })),
          agencyTypes: agencyTypes.sort((a, b) => a.localeCompare(b)),
        }))
        : Promise.resolve(undefined),
    ]);

    return res.status(200).json({
      rfps: records.map((rfp) => ({ ...rfp, status: computedStatus(rfp.dueDate) })),
      total,
      page,
      pageSize,
      totalPages: Math.ceil(total / pageSize),
      ...(facets ? { facets } : {}),
    });
  } catch (error) {
    console.error('RFP list request failed:', error.name || 'UnknownError');
    return sendError(res, 500, 'Unable to retrieve RFP solicitations.');
  }
}
