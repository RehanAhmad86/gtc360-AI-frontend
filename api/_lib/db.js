import mongoose from 'mongoose';
import Rfp from './Rfp.js';

let connectionPromise;

export async function connectDb() {
  const uri = process.env.MONGODB_URI;
  const dbName = process.env.MONGODB_DB;
  if (!uri || !dbName) {
    throw new Error('MONGODB_URI and MONGODB_DB must be configured.');
  }

  if (mongoose.connection.readyState === 1) return Rfp;
  if (!connectionPromise) {
    connectionPromise = mongoose.connect(uri, {
      dbName,
      maxPoolSize: 5,
      serverSelectionTimeoutMS: 15000,
    }).then(() => Rfp).catch((error) => {
      connectionPromise = null;
      throw error;
    });
  }

  return connectionPromise;
}
