import { timingSafeEqual } from 'node:crypto';
import { syncSamRfps } from '../_lib/samSync.js';

function sendError(res, status, message) {
  return res.status(status).json({ error: message });
}

function authorized(req, secret) {
  const authorization = req.headers?.authorization || '';
  const supplied = Buffer.from(authorization);
  const expected = Buffer.from(`Bearer ${secret}`);
  return supplied.length === expected.length && timingSafeEqual(supplied, expected);
}

export default async function handler(req, res) {
  if (!['GET', 'POST'].includes(req.method)) {
    res.setHeader('Allow', 'GET, POST');
    return sendError(res, 405, 'Method not allowed.');
  }

  const secret = process.env.CRON_SECRET;
  if (!secret) return sendError(res, 500, 'CRON_SECRET must be configured.');
  if (!authorized(req, secret)) return sendError(res, 401, 'Unauthorized.');

  try {
    const result = await syncSamRfps({ useFeed: true, limit: 1000, allowFewer: true });
    return res.status(200).json({
      rowsRead: result.rowsRead,
      eligibleCount: result.eligibleCount,
      inserted: result.inserted,
      updated: result.updated,
      countBefore: result.countBefore,
      countAfter: result.countAfter,
      storageSizeBytes: result.storageSizeBytes,
      totalIndexSizeBytes: result.totalIndexSizeBytes,
    });
  } catch (error) {
    console.error('SAM.gov cron sync failed:', error.name || 'UnknownError');
    return sendError(res, 500, 'Unable to sync SAM.gov solicitations.');
  }
}
