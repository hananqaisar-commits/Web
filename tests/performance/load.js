// Only run against the isolated Nginx copy. No forms, external providers or public traffic.
import http from 'k6/http';
import { check, sleep } from 'k6';
const vus = Number(__ENV.USERS || 100);
const paths = ['/', '/umrah-packages/', '/package/airport-london-3star-7n/', '/contact-us/',
    '/about-us/', '/assets/images/makkah-portrait.webp', '/assets/style.css', '/hotels/'];
export const options = {
    discardResponseBodies: true,
    scenarios: { visitors: { executor: 'per-vu-iterations', vus, iterations: 6, maxDuration: '1m' } },
    summaryTrendStats: ['min', 'avg', 'med', 'p(95)', 'p(99)', 'max'],
    thresholds: { http_req_failed: ['rate<0.001'], http_req_duration: ['avg<200', 'med<150', 'p(95)<300', 'p(99)<500'] },
};
export default function () {
    const path = paths[(__VU + __ITER) % paths.length];
    const response = http.get('http://127.0.0.1:18931' + path, { redirects: 0, timeout: '8s' });
    check(response, { 'HTTP 200': r => r.status === 200 });
    sleep(0.35 + Math.random() * 0.3);
}
