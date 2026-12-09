import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import mongoose from 'mongoose';
import { syncSamRfps } from '../api/_lib/samSync.js';

const expectedBefore = 14912;
const expectedInserted = 1000;
const publicBaseUrl = process.env.RFP_PUBLIC_BASE_URL || 'https://grantsignal.gtc360.com/rfps';
const useFeed = process.argv.includes('--feed');
const pathArgument = process.argv.slice(2).find((argument) => argument !== '--feed' && !argument.startsWith('--'));
const csvPath = pathArgument || process.env.SAM_CSV_PATH;

function csvEscape(value) {
  return `"${String(value ?? '').replace(/"/g, '""')}"`;
}

async function writeExports(records) {
  const exportDirectory = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', 'exports');
  await fs.mkdir(exportDirectory, { recursive: true });

  const rows = [
    ['Title', 'Solicitation #', 'Agency', 'Due Date', 'URL'],
    ...records.map((record) => [
      record.title,
      record.solicitationNumber,
      record.agency,
      record.dueDate ? record.dueDate.toISOString() : '',
      `${publicBaseUrl.replace(/\/+$/, '')}/${record.slug}`,
    ]),
  ];
  const csv = `\uFEFF${rows.map((row) => row.map(csvEscape).join(',')).join('\r\n')}\r\n`;
  const urls = records.map((record) => `${publicBaseUrl.replace(/\/+$/, '')}/${record.slug}`).join('\r\n');

  await Promise.all([
    fs.writeFile(path.join(exportDirectory, 'sam-1000-urls.csv'), csv, 'utf8'),
    fs.writeFile(path.join(exportDirectory, 'sam-1000-urls.txt'), `${urls}\r\n`, 'utf8'),
  ]);
}

function toMb(bytes) {
  return (bytes / (1024 * 1024)).toFixed(2);
}

function safeErrorMessage(error) {
  const message = error instanceof Error ? error.message : String(error);
  return message.replace(/mongodb(?:\+srv)?:\/\/[^\s]+/gi, '[MongoDB URI redacted]');
}

try {
  const result = await syncSamRfps({
    csvPath,
    useFeed,
    limit: expectedInserted,
    expectedCountBefore: expectedBefore,
    requiredInsertedCount: expectedInserted,
  });

  if (result.inserted !== expectedInserted || result.countAfter !== expectedBefore + expectedInserted) {
    throw new Error(`Post-import verification failed: inserted ${result.inserted}, total ${result.countAfter}.`);
  }
  await writeExports(result.selected);

  console.log(`SAM.gov records inserted: ${result.inserted}`);
  console.log(`Final rfps document count: ${result.countAfter}`);
  console.log(`rfps storageSize: ${toMb(result.storageSizeBytes)} MB`);
  console.log(`rfps totalIndexSize: ${toMb(result.totalIndexSizeBytes)} MB`);
  console.log('15 sample live URLs:');
  result.selected.slice(0, 15).forEach((record, index) => {
    console.log(`${index + 1}. ${publicBaseUrl.replace(/\/+$/, '')}/${record.slug}`);
  });
  console.log('Exports: exports/sam-1000-urls.csv and exports/sam-1000-urls.txt');
} catch (error) {
  console.error('SAM.gov import failed:', safeErrorMessage(error));
  process.exitCode = 1;
} finally {
  await mongoose.disconnect();
}
