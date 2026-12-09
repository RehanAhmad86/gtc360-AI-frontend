import mongoose from 'mongoose';

const documentSchema = new mongoose.Schema({
  name: { type: String, default: '' },
  url: { type: String, default: '' },
  size: { type: String, default: '' },
}, { _id: false });

const rfpSchema = new mongoose.Schema({
  rfpId: { type: String, required: true, unique: true, trim: true },
  solicitationNumber: { type: String, default: '', index: true, trim: true },
  title: { type: String, required: true, trim: true },
  slug: { type: String, required: true, unique: true, trim: true },
  overview: { type: String, default: '' },
  agency: { type: String, default: '' },
  agencyType: { type: String, default: 'State & Local', index: true },
  department: { type: String, default: '' },
  state: { type: String, default: '' },
  stateCode: { type: String, default: '', index: true, uppercase: true },
  publishDate: { type: Date, default: null, index: true },
  dueDate: { type: Date, default: null, index: true },
  dueDateRaw: { type: String, default: '' },
  status: { type: String, enum: ['open', 'closed'], default: 'open', index: true },
  procurementVehicle: { type: String, default: 'RFP / Bid' },
  fiscalYear: { type: String, default: '' },
  typeCode: { type: String, default: '' },
  locationCode: { type: String, default: '' },
  allowElectronicQuote: { type: String, default: '' },
  industrySlug: { type: String, default: '' },
  industryCategory: { type: String, default: 'General Procurement', index: true },
  nigpCodes: { type: [String], default: [] },
  naicsCode: { type: String, default: '' },
  noticeType: { type: String, default: '' },
  setAsideCode: { type: String, default: '' },
  setAside: { type: String, default: '' },
  awardAmount: { type: Number, default: null },
  awardee: { type: String, default: '' },
  buyerContact: { type: String, default: '' },
  rfpUrl: { type: String, default: '' },
  sourceUrl: { type: String, default: '' },
  documentsCount: { type: Number, default: 0 },
  documents: { type: [documentSchema], default: [] },
  source: { type: String, enum: ['govspend', 'sam.gov'], default: 'govspend', index: true },
}, {
  collection: 'rfps',
  timestamps: true,
  strict: true,
});

rfpSchema.index({ title: 'text', agency: 'text', solicitationNumber: 'text', overview: 'text' });

const Rfp = mongoose.models.Rfp || mongoose.model('Rfp', rfpSchema);

export default Rfp;
