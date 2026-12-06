import { defineConfig, devices } from '@playwright/test';
export default defineConfig({
 testDir:'tests/e2e',
 fullyParallel:false,
 workers:1,
 timeout:90000,
 expect:{timeout:10000},
 reporter:[['list'],['html',{open:'never'}]],
 use:{baseURL:process.env.E2E_BASE_URL??'http://localhost:5100',actionTimeout:15000,trace:'retain-on-failure',screenshot:'only-on-failure'},
 projects:[{name:'desktop',use:{...devices['Desktop Chrome']}},{name:'mobile',use:{...devices['Pixel 7'],defaultBrowserType:'chromium'}}]
});
