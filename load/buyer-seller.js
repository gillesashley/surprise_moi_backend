import http from 'k6/http';
import { check, sleep } from 'k6';

const base = __ENV.BASE_URL;
const buyerToken = __ENV.BUYER_TOKEN;
const sellerToken = __ENV.SELLER_TOKEN;
const productId = __ENV.PRODUCT_ID;
const shopId = __ENV.SHOP_ID;

export const options = {
  discardResponseBodies: true,
  scenarios: {
    buyer: {
      executor: 'ramping-vus',
      exec: 'buyer',
      startVUs: 0,
      stages: [
        { duration: '20s', target: 10 },
        { duration: '30s', target: 40 },
        { duration: '40s', target: 80 },
        { duration: '30s', target: 80 },
        { duration: '20s', target: 0 },
      ],
      gracefulRampDown: '10s',
    },
    seller: {
      executor: 'ramping-vus',
      exec: 'seller',
      startVUs: 0,
      stages: [
        { duration: '20s', target: 5 },
        { duration: '30s', target: 15 },
        { duration: '40s', target: 30 },
        { duration: '30s', target: 30 },
        { duration: '20s', target: 0 },
      ],
      gracefulRampDown: '10s',
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    'http_req_duration{endpoint:products_index}': ['p(95)<800'],
    'http_req_duration{endpoint:product_show}': ['p(95)<800'],
    'http_req_duration{endpoint:waw_feed}': ['p(95)<800'],
    'http_req_duration{endpoint:seller_orders}': ['p(95)<800'],
    'http_req_duration{endpoint:analytics_overview}': ['p(95)<800'],
  },
};

function hit(url, token, endpoint) {
  const params = {
    tags: { endpoint },
    headers: {
      Accept: 'application/json',
    },
  };
  if (token) {
    params.headers.Authorization = `Bearer ${token}`;
  }
  const res = http.get(url, params);
  check(res, { '2xx': (r) => r.status >= 200 && r.status < 300 });
  return res;
}

function pause() {
  sleep(0.2 + Math.random() * 0.4);
}

export function buyer() {
  const roll = Math.random();
  if (roll < 0.22) {
    hit(`${base}/api/v1/products?per_page=20`, null, 'products_index');
  } else if (roll < 0.32) {
    hit(`${base}/api/v1/products?per_page=20&search=gift`, null, 'products_search');
  } else if (roll < 0.46) {
    hit(`${base}/api/v1/products/${productId}`, null, 'product_show');
  } else if (roll < 0.54) {
    hit(`${base}/api/v1/categories`, null, 'categories');
  } else if (roll < 0.62) {
    hit(`${base}/api/v1/shops`, null, 'shops');
  } else if (roll < 0.70) {
    hit(`${base}/api/v1/shops/${shopId}/products`, null, 'shop_products');
  } else if (roll < 0.82) {
    hit(`${base}/api/v1/waw-videos?per_page=10`, null, 'waw_feed');
  } else if (roll < 0.88) {
    hit(`${base}/api/v1/special-offers`, null, 'special_offers');
  } else if (roll < 0.93) {
    hit(`${base}/api/v1/cart`, null, 'cart');
  } else if (roll < 0.97) {
    hit(`${base}/api/v1/orders?per_page=15`, buyerToken, 'buyer_orders');
  } else {
    hit(`${base}/api/v1/notifications/unread-count`, buyerToken, 'buyer_unread');
  }
  pause();
}

export function seller() {
  const roll = Math.random();
  if (roll < 0.22) {
    hit(`${base}/api/v1/vendor/analytics/overview?period=month`, sellerToken, 'analytics_overview');
  } else if (roll < 0.34) {
    hit(`${base}/api/v1/vendor/analytics/top-products?period=month`, sellerToken, 'analytics_top');
  } else if (roll < 0.54) {
    hit(`${base}/api/v1/orders?per_page=15`, sellerToken, 'seller_orders');
  } else if (roll < 0.66) {
    hit(`${base}/api/v1/vendor/balance`, sellerToken, 'seller_balance');
  } else if (roll < 0.78) {
    hit(`${base}/api/v1/chat/conversations?per_page=20`, sellerToken, 'seller_chat');
  } else if (roll < 0.86) {
    hit(`${base}/api/v1/chat/unread-count`, sellerToken, 'seller_chat_unread');
  } else if (roll < 0.93) {
    hit(`${base}/api/v1/notifications/unread-count`, sellerToken, 'seller_unread');
  } else {
    hit(`${base}/api/v1/my-shops`, sellerToken, 'my_shops');
  }
  pause();
}
