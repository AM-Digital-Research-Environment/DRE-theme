const safeMethods = new Set(['GET', 'HEAD', 'OPTIONS']);
const readOnlyJsonPostPaths = new Set([
    '/dre-search/api/search',
    '/dre-search/api/suggest',
    '/dre-search/api/suggest-all',
    '/dre-search/api/search-all',
    '/dre-search/api/union',
    '/dre-search/api/map',
]);
// The site's self-hosted Matomo (enabled 2026-12-14) records a page view on
// every load, by POST or by GET. The fixture answers these with an empty 204:
// the tracker's write must not reach production, nor may a blocked beacon
// surface as a console error, and smoke runs must not inflate the statistics.
const analyticsBeaconPath = /\/(?:matomo|piwik)\.php$/;

export function productionRequestDecision(method, url, headers = {}, baseURL) {
    const normalizedMethod = method.toUpperCase();
    const requestUrl = new URL(url);
    const targetOrigin = new URL(baseURL).origin;
    if (requestUrl.origin === targetOrigin && analyticsBeaconPath.test(requestUrl.pathname)) {
        return { allowed: true, reason: 'analytics-stub' };
    }

    if (safeMethods.has(normalizedMethod)) return { allowed: true, reason: 'safe-method' };

    const contentType = headers['content-type'] || headers['Content-Type'] || '';
    const hasAuthorization = Boolean(headers.authorization || headers.Authorization);
    const isReadOnlySearchPost = normalizedMethod === 'POST'
        && requestUrl.origin === targetOrigin
        && readOnlyJsonPostPaths.has(requestUrl.pathname)
        && contentType.toLowerCase().startsWith('application/json')
        && !hasAuthorization;

    if (isReadOnlySearchPost) return { allowed: true, reason: 'read-only-search-post' };
    return { allowed: false, reason: 'potential-mutation' };
}
