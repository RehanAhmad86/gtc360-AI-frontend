const PUBLIC_RFP_ROOT = 'https://gtc360.com/rfps';

export function getPublicRfpUrl(slug = '') {
  const cleanSlug = String(slug || '').replace(/^\/+|\/+$/g, '');
  return cleanSlug
    ? `${PUBLIC_RFP_ROOT}/${encodeURIComponent(cleanSlug)}/`
    : `${PUBLIC_RFP_ROOT}/`;
}
