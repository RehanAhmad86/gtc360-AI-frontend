import { connectDb } from '../_lib/db.js';
import { computedStatus } from '../_lib/rfpData.js';

export default async function handler(req, res) {
  if (req.method !== 'GET') {
    res.setHeader('Allow', 'GET');
    return res.status(405).json({ error: 'Method not allowed.' });
  }

  try {
    const Rfp = await connectDb();
    const rfp = await Rfp.findOne({ slug: req.query.slug }).lean();
    if (!rfp) return res.status(404).json({ error: 'RFP solicitation not found.' });
    return res.status(200).json({ rfp: { ...rfp, status: computedStatus(rfp.dueDate) } });
  } catch (error) {
    console.error('RFP detail request failed:', error.name || 'UnknownError');
    return res.status(500).json({ error: 'Unable to retrieve this RFP solicitation.' });
  }
}
