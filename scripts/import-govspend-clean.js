import fs from 'node:fs';
import readline from 'node:readline';
import mongoose from 'mongoose';
import Rfp from '../api/_lib/Rfp.js';
import { createUniqueRfpSlug, normalizeRfp } from '../api/_lib/rfpData.js';

const DEFAULT_INPUT = 'C:\\Users\\PMLS\\Downloads\\wp_rfps_cache_clean.jsonl';
const BATCH_SIZE = 500;

function safeError(error) {
  return String(error?.message || error || 'Unknown error')
    .replace(/mongodb(?:\+srv)?:\/\/[^\s]+/gi, '[redacted MongoDB URI]');
}

async function writeBatch(operations) {
  if (operations.length) await Rfp.bulkWrite(operations, { ordered: false });
}

async function main() {
  const inputPath = process.argv[2] || process.env.RFP_IMPORT_FILE || DEFAULT_INPUT;
  const mongoUri = process.env.MONGODB_URI;
  const dbName = process.env.MONGODB_DB;
  if (!mongoUri || !dbName) throw new Error('Set MONGODB_URI and MONGODB_DB before importing.');
  if (!fs.existsSync(inputPath)) throw new Error(`Input JSONL file not found: ${inputPath}`);

  await mongoose.connect(mongoUri, {
    dbName,
    maxPoolSize: 5,
    serverSelectionTimeoutMS: 15000,
  });
  await Rfp.createIndexes();

  const slugOwners = new Map();
  const existing = await Rfp.find({}, { rfpId: 1, slug: 1 }).lean();
  for (const record of existing) slugOwners.set(record.slug, record.rfpId);

  const input = fs.createReadStream(inputPath, { encoding: 'utf8' });
  const lines = readline.createInterface({ input, crlfDelay: Infinity });
  let lineNumber = 0;
  let imported = 0;
  let operations = [];

  for await (const line of lines) {
    lineNumber += 1;
    if (!line.trim()) continue;
    let raw;
    try {
      raw = JSON.parse(line);
    } catch (error) {
      throw new Error(`Invalid JSON on line ${lineNumber}: ${safeError(error)}`);
    }

    const rfpId = String(raw.rfp_id || raw.rfpId || raw.NoticeId || raw.noticeId || '').trim();
    const title = String(raw.title || raw.Title || '').trim();
    if (!rfpId || !title) throw new Error(`Missing rfp_id/NoticeId or title on line ${lineNumber}.`);
    const slug = createUniqueRfpSlug(title, rfpId, slugOwners);
    const record = normalizeRfp(raw, slug);
    const now = new Date();
    operations.push({
      updateOne: {
        filter: { rfpId: record.rfpId },
        update: {
          $set: { ...record, updatedAt: now },
          $setOnInsert: { createdAt: now },
        },
        upsert: true,
      },
    });

    if (operations.length === BATCH_SIZE) {
      await writeBatch(operations);
      imported += operations.length;
      operations = [];
    }
  }
  await writeBatch(operations);
  imported += operations.length;

  const finalCount = await Rfp.countDocuments();
  const stats = await mongoose.connection.db.command({ collStats: 'rfps', scale: 1024 * 1024 });
  console.log(`Imported/upserted records: ${imported}`);
  console.log(`Final rfps document count: ${finalCount}`);
  console.log(`rfps storageSize: ${stats.storageSize.toFixed(3)} MB`);
  console.log(`rfps totalIndexSize: ${stats.totalIndexSize.toFixed(3)} MB`);
  if (imported !== 14912 || finalCount !== 14912) {
    throw new Error(`Expected exactly 14912 RFP documents; imported ${imported}, collection contains ${finalCount}.`);
  }
}

main()
  .catch((error) => {
    console.error(`RFP import failed: ${safeError(error)}`);
    process.exitCode = 1;
  })
  .finally(async () => {
    await mongoose.disconnect();
  });
