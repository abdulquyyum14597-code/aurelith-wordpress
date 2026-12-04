// Runs against the local Playground site (start it first: bash tools/serve.sh).
export default {
  testDir: 'e2e',
  timeout: 60000,
  workers: 2,
  use: { baseURL: process.env.BASE_URL || 'http://127.0.0.1:9400', viewport: { width: 1440, height: 900 } },
};
