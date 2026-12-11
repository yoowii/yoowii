/* Local/isolated acceptance test. See docs/operations/happy-cms-recette-execution.md. */
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const { chromium } = require('playwright');

const base = new URL(process.env.YOOWII_BROWSER_BASE_URL || 'http://localhost:18086');
if (base.protocol !== 'http:' || !['localhost', '127.0.0.1', '[::1]'].includes(base.hostname)) {
    throw new Error('Only an HTTP loopback test server is allowed.');
}
const dbContainer = process.env.YOOWII_CMS_MYSQL_CONTAINER || 'yoowii-happy-local-mysql-1';
const dbName = process.env.YOOWII_CMS_DATABASE || 'yoowii_historical_clone';
const channelCode = process.env.YOOWII_CMS_CHANNEL_CODE || 'WEB_EUR';
if (!/^[a-zA-Z0-9_-]+$/.test(dbContainer) || !/^[a-zA-Z0-9_]+$/.test(dbName)) throw new Error('Invalid database settings');
if (dbName !== 'yoowii_historical_clone' && !dbName.endsWith('_test')) throw new Error('Use the local clone or a disposable database ending in _test.');
const marker = `yoowii-recette-${randomBytes(8).toString('hex')}`;
const sqlString = (value) => `CONVERT(0x${Buffer.from(value).toString('hex')} USING utf8mb4)`;
function query(sql) {
    const result = execFileSync('docker', ['exec', '-i', dbContainer, 'mysql', '-uroot', '--batch', '--skip-column-names', '--raw', dbName, '-e', sql], { encoding: 'utf8' }).trim();
    return result ? result.split('\n').map((line) => JSON.parse(line)) : [];
}
function snapshot(id) {
    const [page] = query(`SELECT JSON_OBJECT('id',p.id,'state',p.publishState,'name',t.name,'slug',t.slug,'seoTitle',t.seo_title,'seoDescription',t.seo_description) FROM sylius_happy_cms__page p JOIN sylius_happy_cms__page_translation t ON t.translatable_id=p.id WHERE p.id=${id} AND t.locale='fr_FR'`);
    const blocks = query(`SELECT JSON_OBJECT('id',id,'draft',draft_data,'published',published_data,'state',publishState) FROM sylius_happy_cms__page_content_block WHERE page_id=${id} AND locale='fr_FR' ORDER BY id`);
    return { page, blocks };
}
async function formData(page, selector) {
    return page.locator(selector).evaluate((form) => ({
        action: form.action,
        fields: Object.fromEntries([...new FormData(form).entries()].filter(([, value]) => typeof value === 'string')),
    }));
}
async function submitForm(page, form, fields = {}) {
    const response = await page.request.post(form.action, { form: { ...form.fields, ...fields } });
    assert.ok(response.ok(), `Form failed: HTTP ${response.status()} ${new URL(form.action).pathname}`);
    return response;
}
async function openBuilder(page, id) {
    const response = await page.goto(new URL(`/admin/happy-cms-builder/sylius_happy_cms.page/${id}?locale=fr_FR`, base).href);
    assert.equal(response.status(), 200, 'Builder must load');
    await page.locator('#yoowii-cms-publication').waitFor({ state: 'attached' });
    return page.evaluate(() => {
        const builder = document.querySelector('[data-builder-configuration]');
        const live = document.querySelector('[data-live-props-value]');
        const pub = document.querySelector('#yoowii-cms-publication');
        return { preview: builder.dataset.iframeUrl, liveUrl: live.dataset.liveUrlValue, props: JSON.parse(live.dataset.livePropsValue), publication: { ...pub.dataset } };
    });
}
async function addBlock(page, builder) {
    const response = await page.request.post(new URL(`${builder.liveUrl}/addBlock`, base).href, {
        headers: { Accept: 'application/vnd.live-component+html', 'X-Requested-With': 'XMLHttpRequest' },
        form: { data: JSON.stringify({ props: builder.props, args: { blockType: 'Adeliom\\SyliusHappyCMSPlugin\\Block\\WysiwygBlockType' } }) },
    });
    assert.equal(response.status(), 200, 'Adding a block must succeed');
    builder.props = await page.evaluate((html) => JSON.parse(new DOMParser().parseFromString(html, 'text/html').querySelector('[data-live-props-value]').getAttribute('data-live-props-value')), await response.text());
    assert.ok(Number.isInteger(builder.props.blockId));
    return builder.props.blockId;
}
async function editBlock(page, id, blockId, text) {
    const response = await page.goto(new URL(`/admin/happy-cms-builder/sylius_happy_cms.page/${id}/block/${blockId}/edit?locale=fr_FR`, base).href);
    assert.equal(response.status(), 200);
    const form = await formData(page, 'form');
    await submitForm(page, form, { 'wysiwyg_block[content]': `<p>${text}</p>` });
}
async function publish(page, builder, operation) {
    const config = builder.publication;
    const response = await page.request.post(new URL(operation === 'publish' ? config.publishUrl : config.unpublishUrl, base).href, {
        form: { _token: operation === 'publish' ? config.publishToken : config.unpublishToken, channel: config.channel, 'locales[]': 'fr_FR' },
    });
    assert.ok(response.ok(), `${operation} failed: HTTP ${response.status()}`);
}
async function main() {
    const username = process.env.YOOWII_CMS_TEST_USERNAME;
    const password = process.env.YOOWII_CMS_TEST_PASSWORD;
    if (!username || !password) throw new Error('Set YOOWII_CMS_TEST_USERNAME and YOOWII_CMS_TEST_PASSWORD.');
    // Fail before creating a page if the read-only database check is unavailable.
    query('SELECT JSON_OBJECT(\'ok\',1)');
    const browser = await chromium.launch({ headless: process.env.YOOWII_BROWSER_HEADFUL !== '1' });
    let id;
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
        const home = await page.goto(new URL('/fr_FR/', base).href);
        assert.equal(home.status(), 200);
        assert.ok(await page.locator('header').count());
        assert.ok(await page.locator('footer').count());
        assert.ok(await page.locator('a[href*="/taxons/"], a[href*="/products/"]').count());
        if (process.env.YOOWII_CHECK_PRESCRIPT === '1') {
            await page.goto(new URL('/fr_FR/products/print-carte-de-visite-calendrier', base).href);
            await page.locator('.yoowii-prescript-shell.is-prescript-ready').waitFor({ state: 'visible', timeout: 30000 });
            await page.locator('[data-realisaprint-prescript-quote-target="supplierCalculate"]').waitFor({ state: 'visible' });
            console.log('PASS Prescript: configurator and calculation button visible; calculation and cart not tested');
        }
        await page.goto(new URL('/admin/login', base).href);
        await page.locator('input[name*="_username"]').fill(username);
        await page.locator('input[name*="_password"]').fill(password);
        await Promise.all([page.waitForURL((url) => !url.pathname.endsWith('/login')), page.locator('form').filter({ has: page.locator('input[name*="_password"]') }).locator('button[type="submit"]').click()]);
        await page.goto(new URL('/admin/pages/new', base).href);
        await page.locator('form[name="page_admin"]').waitFor();
        const form = await formData(page, 'form[name="page_admin"]');
        const channels = query(`SELECT JSON_OBJECT('id',id) FROM sylius_channel WHERE enabled=1 AND code=${sqlString(channelCode)}`);
        assert.equal(channels.length, 1, 'An enabled test channel is required');
        const channel = String(channels[0].id);
        assert.equal(await page.locator('[name="page_admin[channel]"] option').evaluateAll((options, value) => options.some((option) => option.value === value && !option.disabled), channel), true, 'Test channel must be offered by the form');
        const title = `Recette CMS ${marker}`;
        const seoTitle = `SEO ${marker}`;
        const seoDescription = `Description ${marker}`;
        const seoTitleKey = Object.keys(form.fields).find((key) => /seoTranslations.*fr_FR.*seo.*title/i.test(key));
        const seoDescriptionKey = Object.keys(form.fields).find((key) => /seoTranslations.*fr_FR.*seo.*description/i.test(key));
        assert.ok(seoTitleKey && seoDescriptionKey, 'French SEO fields must exist');
        await submitForm(page, form, { 'page_admin[channel]': channel, 'page_admin[translations][fr_FR][name]': title, 'page_admin[translations][fr_FR][slug]': marker, 'page_admin[publishState]': 'unpublished', [seoTitleKey]: seoTitle, [seoDescriptionKey]: seoDescription });
        const matches = query(`SELECT JSON_OBJECT('id',translatable_id) FROM sylius_happy_cms__page_translation WHERE locale='fr_FR' AND slug=${sqlString(marker)}`);
        assert.equal(matches.length, 1, 'Exactly one marked test page must be created');
        id = Number(matches[0].id);
        assert.ok(Number.isSafeInteger(id) && id > 0);
        let state = snapshot(id);
        assert.equal(state.page.name, title);
        assert.equal(state.page.slug, marker);
        assert.equal(state.page.seoTitle, seoTitle);
        assert.equal(state.page.seoDescription, seoDescription);
        let builder = await openBuilder(page, id);
        const first = await addBlock(page, builder);
        const second = await addBlock(page, builder);
        await editBlock(page, id, first, `${marker} bloc 1`);
        await editBlock(page, id, second, `${marker} brouillon`);
        state = snapshot(id);
        assert.equal(state.blocks.length, 2);
        assert.ok(state.blocks.every((block) => block.published === null));
        assert.match(JSON.stringify(state.blocks), /brouillon/);
        builder = await openBuilder(page, id);
        const preview = await page.request.get(new URL(builder.preview, base).href);
        assert.equal(preview.status(), 200);
        assert.ok((await preview.text()).includes(`${marker} brouillon`));
        await publish(page, builder, 'publish');
        state = snapshot(id);
        assert.equal(state.page.state, 'published');
        assert.ok(state.blocks.every((block) => block.state === 'published' && JSON.stringify(block.published) === JSON.stringify(block.draft)));
        const publicUrl = new URL(builder.preview, base); publicUrl.search = '';
        assert.ok(publicUrl.pathname.includes(marker), 'Public URL must contain the test slug');
        let publicResponse = await page.request.get(publicUrl.href);
        assert.equal(publicResponse.status(), 200);
        const publicHtml = await publicResponse.text();
        assert.ok(publicHtml.includes(`${marker} brouillon`));
        assert.ok(publicHtml.includes(seoTitle) && publicHtml.includes(seoDescription), 'Public SEO fields must be rendered');
        await editBlock(page, id, second, `${marker} republication`);
        state = snapshot(id);
        assert.ok(JSON.stringify(state.blocks).includes('republication'));
        assert.ok(!JSON.stringify(state.blocks.find((block) => block.id === second).published).includes('republication'));
        builder = await openBuilder(page, id);
        await publish(page, builder, 'publish');
        publicResponse = await page.request.get(publicUrl.href);
        assert.equal(publicResponse.status(), 200);
        assert.ok((await publicResponse.text()).includes(`${marker} republication`));
        state = snapshot(id);
        assert.ok(JSON.stringify(state.blocks.find((block) => block.id === second).published).includes('republication'));
        builder = await openBuilder(page, id);
        await publish(page, builder, 'unpublish');
        assert.equal(snapshot(id).page.state, 'unpublished');
        publicResponse = await page.request.get(publicUrl.href);
        assert.ok([403, 404].includes(publicResponse.status()), 'Unpublished page must not be public');
        console.log('PASS CMS: page, SEO, two blocks, draft, preview, publication, republication, unpublication and database checks');
    } finally {
        if (id) console.log(`Page de recette uniquement : ${marker}, id ${id}. Dépubliée si le scénario a réussi ; supprimer manuellement depuis /admin/pages/ après vérification.`);
        else console.log(`Identifiant de recette : ${marker}. En cas d’échec après création, rechercher cet identifiant dans /admin/pages/.`);
        await browser.close();
    }
}
main().catch((error) => { console.error(error.stack || error.message); process.exitCode = 1; });
