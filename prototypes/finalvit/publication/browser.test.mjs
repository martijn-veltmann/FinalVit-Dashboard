// Optional: FV_STORE points at a private, unpacked 4.1 preview, outside the repository.
import test from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { preview } from './preview.mjs';
import { publication } from './fixture.mjs';
import { checkpoints, initialize } from './checkpoint.mjs';
import { mkdtempSync, rmSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { tmpdir } from 'node:os';

const dir = process.env.FV_STORE;
test('private storefront', {skip:!dir}, async t => {
  const { chromium } = createRequire(import.meta.url)('playwright');
  const start = Date.now() - 300;
  let liveCase = 'normal', revision = 1;
  const temp = mkdtempSync(join(tmpdir(),'fv-browser-'));
  const files = [join(temp,'local.sqlite'),join(temp,'witness.sqlite')];
  t.after(() => rmSync(temp,{recursive:true,force:true}));
  initialize(...files);
  let journal = checkpoints(...files);
  const rehearsal = process.env.FV_PHP_REPLAY
    ? JSON.parse(readFileSync(process.env.FV_PHP_REPLAY,'utf8')) : null;
  const launch = () => preview(dir,0,(scenario,links) => {
    const name=scenario === 'normal' ? liveCase : scenario;
    if (rehearsal) return rehearsal[name][revision];
    return publication(links,name,start,revision);
  },journal);
  let server = await launch();
  let browser;
  try {
    browser = await chromium.launch({executablePath:process.env.CHROMIUM_PATH || undefined,headless:true});
    for (const [width,height] of [[1440,1000],[390,844]]) {
      const page = await browser.newPage({viewport:{width,height},serviceWorkers:'block'});
      page.setDefaultTimeout(4500);
      const issues = [];
      page.on('pageerror',e => issues.push(e.message));
      await page.route('**/*',r => {
        const request = r.request(), url = new URL(request.url());
        if (url.origin !== server.url || request.method() !== 'GET' || request.headers().authorization) {
          issues.push(url.origin);
          return r.abort();
        }
        return r.continue();
      });
      const open = async (scenario='normal') => {
        await page.goto(server.url + '/' + scenario + '/#/nl/producten/');
        await page.locator('#lab-bar').waitFor();
      };
      const cases = page.locator('#lab-bar select');
      const badges = page.locator('.lab-stock span');
      const cards = page.locator('li.product');
      const fit = async () => {
        const dimensions = await page.evaluate(() => [document.documentElement.scrollWidth,innerWidth]);
        assert.ok(dimensions[0] <= dimensions[1]+1,dimensions.join(' > '));
        assert.equal(await page.locator('button.single_add_to_cart_button:visible,a[data-act="quick"]:visible').count(),0);
      };
      await t.test(width + 'px • full scope, Dutch and English',async () => {
        await open();
        assert.equal(await cards.count(),3);
        assert.equal(await badges.count(),5);
        assert.match((await badges.allTextContents()).join(' '),/7 beschikbaar.*3 beschikbaar/);
        assert.equal(await page.locator('.lab-stock small').count(),1);
        await fit();
        await page.locator('#lab-bar a').last().click();
        await page.getByText('7 available',{exact:true}).waitFor();
        assert.equal(await badges.count(),5);
        await fit();
      });
      await t.test(width + 'px • detail, supported flavours and translation',async () => {
        await open();
        await cards.filter({hasText:'Kaneel'}).locator('a').first().click();
        const select = page.locator('#pa_taste');
        await select.selectOption({index:1});
        await page.locator('.lab-stock span').filter({hasText:'4 beschikbaar'}).waitFor();
        assert.equal(await badges.count(),1);
        await fit();
        await page.locator('#lab-bar a').last().click();
        await page.locator('.lab-stock span').filter({hasText:'4 available'}).waitFor();
        await select.selectOption({index:2});
        assert.match(await badges.first().textContent(),/Sold out/);
        await select.selectOption({index:3});
        assert.match(await badges.first().textContent(),/2 available/);
        await fit();
      });
      await t.test(width + 'px • pack, filter and missing proof',async () => {
        await open('last');
        assert.equal(await badges.nth(1).textContent(),'Uitverkocht');
        await page.locator('#available').check();
        assert.equal(await cards.count(),2);
        await open('missing');
        assert.equal(await page.locator('.lab-stock .unknown').count(),2);
        await cards.first().locator('a').first().click();
        await page.locator('h1.product_title').first().waitFor();
        assert.equal(await page.locator('.lab-stock .unknown').count(),1);
        await fit();
        await cases.selectOption('stale');
        await page.locator('.lab-stock .stale').first().waitFor();
        await open('empty');
        assert.equal(await page.locator('.lab-stock .sold-out').count(),3);
      });
      await t.test(width + 'px • removal, no checkout and no session fallback',async () => {
        await open('limited');
        assert.equal(await cards.count(),2);
        assert.equal(await badges.count(),3);
        await cards.filter({hasText:'Kaneel'}).locator('a').first().click();
        await page.locator('#pa_taste').waitFor();
        assert.equal(await page.locator('#pa_taste option').count(),3);
        await page.goto(server.url + '/limited/#/nl/afrekenen/');
        await cards.first().waitFor();
        assert.equal(await page.locator('.j-surface').count(),0);
        assert.equal(await page.evaluate(() => sessionStorage.length),0);
        await fit();
      });
      await t.test(width + 'px • offline and revoked block the entire catalogue',async () => {
        for (const key of ['offline','revoked']) {
          await open(key);
          await page.locator('.lab-error').waitFor();
          assert.equal(await badges.count(),0);
          assert.equal(await cards.count(),0);
          await fit();
        }
        assert.deepEqual(issues,[]);
      });
      if (width === 390) await t.test('fresh revision and withdrawal while the page is open',async () => {
        await open();
        await page.getByText('7 beschikbaar',{exact:true}).waitFor();
        liveCase = 'last'; revision++;
        await page.getByText('1 beschikbaar',{exact:true}).waitFor({timeout:11000});
        liveCase = 'revoked';
        await page.locator('.lab-error').waitFor({timeout:11000});
        assert.equal(await badges.count(),0);
        assert.equal(await cards.count(),0);
        assert.deepEqual(issues,[]);
      });
      await page.close();
    }
    await t.test('server only exposes public data, no writes, no token', async () => {
      for (const path of ['reader.mjs','fixture.mjs','bindings.json','v1/publications/current','.htaccess']) {
        assert.equal((await fetch(server.url + '/normal/' + path)).status,404);
      }
      const url = server.url + '/last/catalog.json';
      for (const method of ['POST','PUT','PATCH','DELETE']) {
        assert.equal((await fetch(url,{method})).status,405);
      }
      const r = await fetch(url);
      assert.match(r.headers.get('x-robots-tag'),/noindex/);
      assert.match(r.headers.get('cache-control'),/no-store/);
      assert.doesNotMatch(await r.text(),/Bearer|lab-proof|stockUnit|token|organizationId|accountId/);
    });
    await t.test('the restarted shop refuses a restored response in either language', async () => {
      await server.close();
      journal.close();
      journal = checkpoints(...files);
      liveCase = 'last';
      server = await launch();
      const p = await browser.newPage({serviceWorkers:'block'});
      await p.route('**/*',r => new URL(r.request().url()).origin === server.url ? r.continue() : r.abort());
      for (const path of ['/shop/','/nl/producten/']) {
        await p.goto(server.url + '/normal/#' + path);
        await p.locator('.lab-error').waitFor({timeout:4000});
        assert.equal(await p.locator('li.product,.lab-stock').count(),0);
      }
      revision++;
      await p.reload();
      await p.getByText('1 beschikbaar',{exact:true}).waitFor({timeout:4000});
      await p.close();
    });
  } finally { await browser?.close(); await server.close(); journal.close(); }
});
