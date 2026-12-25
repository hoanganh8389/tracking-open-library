/*
 * [2026-12-25 09:11 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 — tự kiểm chỉ đọc cho trang /open-ba/ (plugin 0.23.0).
 *
 * Trình duyệt: mở bất kỳ trang nào của site (ví dụ https://bizcity.vn/open-ba/), dán cả tệp vào DevTools → Console.
 *   Đường gốc khác /open-ba/: đặt window.OPEN_BA_BASE = '/duong-khac/' trước khi dán.
 * Node 18+:  node docs/tools/open-ba-selfcheck.js http://localhost:8080/open-ba/
 *
 * Chỉ gửi GET cùng nguồn, không đăng nhập, không ghi gì. In bảng PASS / FAIL / SKIP và một dòng [claude-handoff].
 * SKIP không phải PASS: /en/ cần plugin dịch của site; không có chủ đề nào có trang thì bỏ ca trang chủ đề.
 */
(async () => {
  const isNode = typeof window === 'undefined';
  const base = new URL(isNode ? (process.argv[2] || 'http://localhost/open-ba/') : (window.OPEN_BA_BASE || '/open-ba/'), isNode ? undefined : location.origin).href.replace(/\/?$/, '/');
  const origin = new URL(base).origin;
  const rows = [];
  const add = (check, status, url, detail) => rows.push({ check, status, url: url.replace(origin, ''), detail: String(detail).slice(0, 140) });
  const get = async (u) => { try { const r = await fetch(u, { credentials: 'same-origin', redirect: 'follow' }); return { status: r.status, url: r.url, html: await r.text() }; } catch (e) { return { status: 0, html: '', err: e.message }; } };
  const part = (html) => { const a = html.indexOf('<!--bol:start-->'); const b = html.indexOf('<!--bol:end-->'); return a >= 0 && b > a ? html.slice(a, b) : ''; };
  const links = (p) => [...p.matchAll(/<a\s[^>]*href="([^"]*)"/g)].map((m) => m[1].replace(/&amp;/g, '&'));
  const safeLinks = (p) => links(p).filter((h) => !(h.startsWith('#') || h.startsWith('/') || h.startsWith(origin + '/') || /^https:\/\/github\.com\/[\w.-]+\/[\w.-]+\/(blob|tree)\/([0-9a-f]{40}|main)\//.test(h)));
  const unsafe = (p) => /<(script|iframe|form|input|img|object|embed)\b/i.test(p.replace(/^<!--bol:start--><style>[\s\S]*?<\/style>/, '')) || /\son\w+\s*=/i.test(p);

  // 1. trang gốc
  const L = await get(base); const lp = part(L.html);
  add('Trang gốc 200 + khung Open BA', L.status === 200 && lp.includes('bol-ba') ? 'PASS' : 'FAIL', base, `HTTP ${L.status}${L.err ? ' ' + L.err : ''}${lp ? '' : ', không thấy khung bol-ba'}`);
  const noData = lp.includes('Chưa có dữ liệu Open BA') || lp.includes('No Open BA data yet');
  add('Có dữ liệu library/_ba/', lp && !noData ? 'PASS' : 'FAIL', base, noData ? 'thế hệ đang dùng không có library/_ba/ (plugin < 0.22.0 hoặc chưa đồng bộ)' : (lp.match(/\d+ miền, \d+ chủ đề, \d+ trang|\d+ domains, \d+ topics, \d+ pages/) || ['không đọc được số đếm'])[0]);
  add('Trang gốc: không thẻ / link lạ', lp && !unsafe(lp) && !safeLinks(lp).length ? 'PASS' : 'FAIL', base, safeLinks(lp).slice(0, 2).join(' ') || 'chỉ link trong site và GitHub');

  // tìm một chủ đề có trang và một chủ đề chưa có trang từ bảng của trang gốc
  const topicRe = new RegExp('<tr[^>]*><td><a href="(' + base.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '[a-z][a-z0-9-]*/[a-z0-9][a-z0-9-]*/)">[^<]*</a></td><td>(<span class="b-badge t-(?:ok|info)">|<span class="b-soft">|[^<]*</td>)', 'g'); // [2026-12-25 09:39 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bố cục — hàng có class b-has / b-none
  const topics = [...lp.matchAll(topicRe)].map((m) => ({ url: m[1].replace(/&amp;/g, '&'), page: m[2].startsWith('<span class="b-badge'), src: m[2].startsWith('<span class="b-badge t-ok') }));
  // [2026-12-25 10:28 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES chắt từ Silk — ưu tiên trang viết tay (có luồng, bảng sổ); trang chắt kiểm riêng
  const withPage = topics.find((t) => t.page && t.src) || topics.find((t) => t.page); const distilled = topics.find((t) => t.page && !t.src); const without = topics.find((t) => !t.page);

  // 2. một trang nghiệp vụ
  if (!withPage) add('Trang chủ đề có trang', 'SKIP', base, 'mục lục chưa có chủ đề nào có trang');
  else {
    const P = await get(withPage.url); const pp = part(P.html);
    const need = ['<h1', 'Số liệu minh hoạ', 'class="b-flow"', 'Silk làm nền'];
    const miss = need.filter((s) => !pp.includes(s));
    add('Trang chủ đề 200 + đủ phần', P.status === 200 && !miss.length ? 'PASS' : 'FAIL', withPage.url, `HTTP ${P.status}${miss.length ? ', thiếu: ' + miss.join(', ') : ', ' + (pp.match(/<li[ >]/g) || []).length + ' mục danh sách'}`);
    const st = [...pp.matchAll(/b-badge t-(ok|info|mute|warn|bad)">(Đã có, đã kiểm|Đã có, chưa kiểm lại|Mới có đặc tả|Có mã, chưa có Silk|Kế hoạch|Chưa đo)</g)].map((m) => m[2]);
    add('Tiến độ có nhãn suy từ bằng chứng', st.length ? 'PASS' : (pp.includes('Tiến độ') ? 'FAIL' : 'SKIP'), withPage.url, st.length ? [...new Set(st)].join(' · ') : 'trang không có mục tiến độ');
    add('Trang chủ đề: không thẻ / link lạ', pp && !unsafe(pp) && !safeLinks(pp).length ? 'PASS' : 'FAIL', withPage.url, safeLinks(pp).slice(0, 2).join(' ') || 'chỉ link trong site và GitHub');
    const canon = (P.html.match(/<link rel="canonical" href="([^"]+)"/) || [])[1];
    add('Canonical đúng đường chủ đề', canon ? (canon === withPage.url ? 'PASS' : 'FAIL') : 'SKIP', withPage.url, canon || 'theme / SEO plugin không in canonical');
  }

  // 2b. một trang chắt từ Silk ([2026-12-25 10:28 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES chắt từ Silk)
  if (!distilled) add('Trang chắt từ Silk', 'SKIP', base, 'chưa có chủ đề nào chỉ có Silk');
  else {
    const D = await get(distilled.url); const dp = part(D.html);
    const need = ['<h1', 'Silk làm nền', 'Trang chắt tự động từ Silk', 'Nội dung từ Silk'];
    const miss = need.filter((s) => !dp.includes(s)); const rules = (dp.match(/<table class="b-rules">/g) || []).length;
    add('Trang chắt từ Silk 200 + đủ phần', D.status === 200 && !miss.length ? 'PASS' : 'FAIL', distilled.url, `HTTP ${D.status}${miss.length ? ', thiếu: ' + miss.join(', ') : `, ${rules} bảng quy tắc`}`);
    add('Trang chắt: không thẻ / link lạ', dp && !unsafe(dp) && !safeLinks(dp).length ? 'PASS' : 'FAIL', distilled.url, safeLinks(dp).slice(0, 2).join(' ') || 'chỉ link trong site và GitHub');
  }

  // 3. chủ đề chưa có trang ⇒ 200 kèm hướng dẫn
  if (!without) add('Chủ đề chưa có trang', 'SKIP', base, 'mọi chủ đề đều có trang');
  else { const M = await get(without.url); const mp = part(M.html); add('Chủ đề chưa có trang ⇒ 200 + hướng dẫn', M.status === 200 && /Chưa có trang nghiệp vụ|No business page yet/.test(mp) && mp.includes('trang/') ? 'PASS' : 'FAIL', without.url, `HTTP ${M.status}`); }

  // 4. mã chủ đề không có ⇒ 404
  const bad = base + 'multi/khong-co-chu-de-nay/';
  const N = await get(bad); add('Mã chủ đề lạ ⇒ 404 (không chuyển hướng)', N.status === 404 && (!N.url || N.url === bad) ? 'PASS' : 'FAIL', bad, `HTTP ${N.status}${N.url && N.url !== bad ? ' sau khi chuyển về ' + N.url.replace(origin, '') : ''}`);

  // 5. bản tiếng Anh /en/… (cần plugin dịch của site)
  const enUrl = origin + '/en' + new URL(base).pathname;
  const E = await get(enUrl); const ep = part(E.html);
  if (E.status !== 200 || !ep || (E.url && !E.url.startsWith(enUrl))) add('Bản /en/', 'SKIP', enUrl, `HTTP ${E.status}${E.url && !E.url.startsWith(enUrl) ? ', chuyển về ' + E.url.replace(origin, '') : ''}: site không có plugin dịch ghép /en/`);
  else add('Bản /en/: nhãn tiếng Anh, no_translate', ep.includes('no_translate') && /Business analysis library|Business domains/.test(ep) ? 'PASS' : 'FAIL', enUrl, `HTTP ${E.status}`);

  const fail = rows.filter((r) => r.status === 'FAIL').length; const skip = rows.filter((r) => r.status === 'SKIP').length;
  if (isNode) console.table(rows); else console.table(rows);
  console.log(`[claude-handoff] phase=OPEN-BA-PAGES task=buoc-3 surface=${base.replace(origin, '')} failed=${fail} skipped=${skip} checks=${rows.length}`);
  if (isNode) process.exitCode = fail ? 1 : 0;
})();
