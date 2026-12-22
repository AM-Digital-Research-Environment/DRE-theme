import { test as base, expect } from '@playwright/test';

import { AMIRA_BASE } from '../../scripts/lib/amira-pages.mjs';
import { productionRequestDecision } from './production-request-policy.mjs';

/**
 * DRE Visualizations' published snapshot. Since 2.29.0 it lives in private
 * storage and is served only through this site route; the old public
 * `/modules/DreVisualizations/asset/data/` tree is purged on upgrade.
 */
export const SNAPSHOT_ROOT = `${AMIRA_BASE}/dre-data/`;

export function watchErrors(page) {
    const errors = [];
    page.on('console', (message) => {
        if (message.type() === 'error') errors.push(`console: ${message.text()}`);
    });
    page.on('pageerror', (error) => errors.push(`page: ${error.message}`));
    return errors;
}

export function versionAtLeast(version, minimum) {
    const current = version.split('.').map((part) => Number.parseInt(part, 10) || 0);
    const floor = minimum.split('.').map((part) => Number.parseInt(part, 10) || 0);
    const length = Math.max(current.length, floor.length);

    for (let index = 0; index < length; index += 1) {
        const currentPart = current[index] || 0;
        const floorPart = floor[index] || 0;
        if (currentPart !== floorPart) return currentPart > floorPart;
    }

    return true;
}

export async function collectDreAssetVersions(page) {
    const assetUrls = await page.locator('link[href], script[src]').evaluateAll((elements) => elements
        .map((element) => element.href || element.src)
        .filter(Boolean));

    const owners = {
        'DRE-theme': /\/themes\/DRE-theme\//i,
        DRESearch: /\/modules\/DRESearch\//i,
        'DRE-Visualizations': /\/modules\/(?:DRE-?Visualizations|ResourceVisualizations)\//i,
        Mirador: /\/modules\/Mirador\//i,
    };

    return Object.fromEntries(Object.entries(owners).map(([owner, pattern]) => {
        const urls = [...new Set(assetUrls.filter((url) => pattern.test(url)))];
        const versions = [...new Set(urls.map((url) => {
            const parsed = new URL(url);
            return parsed.searchParams.get('v') || parsed.searchParams.get('version');
        }).filter(Boolean))];
        return [owner, { versions, urls }];
    }));
}

export const test = base.extend({
    productionRequestSafety: [async ({ page, baseURL }, use, testInfo) => {
        const blocked = [];
        const allowedReadOnlyPosts = [];
        const stubbedAnalytics = [];
        const failedRequests = [];
        page.on('response', (response) => {
            if (response.status() >= 400) {
                failedRequests.push({ url: response.url(), status: response.status(), type: response.request().resourceType() });
            }
        });
        page.on('requestfailed', (request) => {
            failedRequests.push({ url: request.url(), failure: request.failure()?.errorText, type: request.resourceType() });
        });
        await page.route('**/*', async (route) => {
            const request = route.request();
            const decision = productionRequestDecision(
                request.method(),
                request.url(),
                request.headers(),
                baseURL,
            );
            if (!decision.allowed) {
                blocked.push(`${request.method()} ${request.url()}`);
                await route.abort('blockedbyclient');
                return;
            }
            if (decision.reason === 'analytics-stub') {
                stubbedAnalytics.push(`${request.method()} ${request.url()}`);
                await route.fulfill({ status: 204, body: '' });
                return;
            }
            if (decision.reason === 'read-only-search-post') {
                allowedReadOnlyPosts.push(`${request.method()} ${request.url()}`);
            }
            await route.continue();
        });

        await use({ blocked, allowedReadOnlyPosts, stubbedAnalytics });
        await testInfo.attach('failed-requests.json', {
            body: JSON.stringify(failedRequests, null, 2),
            contentType: 'application/json',
        });
        await testInfo.attach('production-request-safety.json', {
            body: JSON.stringify({ blocked, allowedReadOnlyPosts, stubbedAnalytics }, null, 2),
            contentType: 'application/json',
        });
        const critical = failedRequests.filter(r => new URL(r.url).origin === new URL(baseURL).origin
            && ['document', 'script', 'stylesheet'].includes(r.type)
            && !/ERR_ABORTED|NS_BINDING_ABORTED/.test(r.failure || ''));
        expect(critical, 'first-party documents and executable assets must load').toEqual([]);
        expect(blocked, 'production tests must never attempt a mutating request').toEqual([]);
    }, { auto: true }],
});

test.afterEach(async ({ page }, testInfo) => {
    if (!page.url().startsWith('http')) return;
    const versions = await collectDreAssetVersions(page);
    await testInfo.attach('dre-asset-versions.json', {
        body: JSON.stringify({ page: page.url(), capturedAt: new Date().toISOString(), ...versions }, null, 2),
        contentType: 'application/json',
    });
});

export { expect };
