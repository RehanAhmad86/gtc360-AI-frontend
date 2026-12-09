async function requestRfps(path, params, signal) {
  const query = new URLSearchParams();
  Object.entries(params || {}).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') query.set(key, String(value));
  });

  const queryString = query.toString();
  const response = await fetch(`${path}${queryString ? `?${queryString}` : ''}`, { signal });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const error = new Error(data.detail || data.error || 'Unable to load RFP solicitations.');
    error.status = response.status;
    throw error;
  }
  return data;
}

export const rfpsAPI = {
  list: async (params, signal) => {
    const data = await requestRfps('/api/rfps', params, signal);
    if (!Array.isArray(data.rfps) || typeof data.total !== 'number') {
      throw new Error('RFP service returned an invalid listing response.');
    }
    return data;
  },
  getBySlug: async (slug, signal) => {
    const data = await requestRfps(`/api/rfps/${encodeURIComponent(slug)}`, {}, signal);
    if (!data.rfp || typeof data.rfp !== 'object') {
      throw new Error('RFP service returned an invalid detail response.');
    }
    return data;
  },
};
