import http from 'k6/http';
import { check, sleep } from 'k6';
import { Rate } from 'k6/metrics';

// Live read-only ramp of the routes the mobile app hits on open and the
// next tap. Any status 0 or 5xx aborts once it exceeds 2% after 12s.
const hardFail = new Rate('hard_fail');

const base = __ENV.BASE_URL;
const buyerToken = __ENV.BUYER_TOKEN;
const sellerToken = __ENV.SELLER_TOKEN;
const productId = __ENV.PRODUCT_ID;
const shopId = __ENV.SHOP_ID;

export const options = {
  discardResponseBodies: true,
  scenarios: {
    buyer_home: {
      executor: 'ramping-vus',
      exec: 'buyerHome',
      startVUs: 1,
      stages: [
        { duration: '15s', target: 2 },
        { duration: '20s', target: 5 },
        { duration: '25s', target: 10 },
        { duration: '25s', target: 15 },
        { duration: '15s', target: 0 },
      ],
      gracefulRampDown: '10s',
    },
    signed_in: {
      executor: 'ramping-vus',
      exec: 'signedIn',
      startVUs: 1,
      stages: [
        { duration: '15s', target: 1 },
        { duration: '20s', target: 2 },
        { duration: '25s', target: 4 },
        { duration: '25s', target: 6 },
        { duration: '15s', target: 0 },
      ],
      gracefulRampDown: '10s',
    },
  },
  thresholds: {
    hard_fail: [{ threshold: 'rate<0.02', abortOnFail: true, delayAbortEval: '12s' }],
  },
};

function params(token, endpoint) {
  const headers = { Accept: 'application/json' };
  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }
  return { headers, tags: { endpoint } };
}

function note(res, endpoint) {
  const failed = res.status === 0 || res.status >= 500;
  hardFail.add(failed);
  check(res, {
    ok: (r) => r.status >= 200 && r.status < 500,
  });
}

export function buyerHome() {
  const home = [
    ['categories', `${base}/categories`],
    ['products', `${base}/products?per_page=100&page=1&sort_by=created_at&sort_order=desc`],
    ['services', `${base}/services?per_page=20&page=1&sort_by=created_at&sort_order=desc`],
    ['special_offers', `${base}/special-offers?per_page=5&page=1`],
    ['bespoke', `${base}/vendor-registration/bespoke-services`],
  ];
  const responses = http.batch(
    home.map(([endpoint, url]) => ['GET', url, null, params(null, endpoint)]),
  );
  responses.forEach((res, index) => note(res, home[index][0]));

  const roll = Math.random();
  let follow;
  if (roll < 0.4) {
    follow = ['product_show', `${base}/products/${productId}`, null];
  } else if (roll < 0.7) {
    follow = ['waw_feed', `${base}/waw-videos?per_page=10&page=1&sort_by=created_at&sort_order=desc`, null];
  } else if (roll < 0.9) {
    follow = ['shop_products', `${base}/shops/${shopId}/products?per_page=20`, null];
  } else {
    follow = ['cart', `${base}/cart`, null];
  }
  note(http.get(follow[1], params(follow[2], follow[0])), follow[0]);
  sleep(0.4 + Math.random() * 0.4);
}

export function signedIn() {
  const calls = [
    ['orders', `${base}/orders?per_page=15`, buyerToken],
    ['chat', `${base}/chat/conversations?per_page=20`, buyerToken],
    ['chat_unread', `${base}/chat/unread-count`, buyerToken],
    ['notifications', `${base}/notifications/unread-count`, buyerToken],
    ['analytics', `${base}/vendor/analytics?period=month`, sellerToken],
  ];
  const pick = calls[Math.floor(Math.random() * calls.length)];
  note(http.get(pick[1], params(pick[2], pick[0])), pick[0]);
  sleep(0.4 + Math.random() * 0.4);
}
