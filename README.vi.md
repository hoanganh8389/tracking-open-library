# Tracking Open Library

[English](README.md) · **Tiếng Việt**

Plugin WordPress phục vụ [Open BA](https://github.com/hoanganh8389/open-ba) (Open Business Analysis, tên cũ Bizcity Open Library) trên [bizcity.vn/open-library/](https://bizcity.vn/open-library/) và thêm phần theo dõi cộng đồng. <!-- [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — chủ chốt 2026-12-22: Open Library đổi tên Open BA; slug plugin, đường dẫn, REST, shortcode, bảng, khoá giữ nguyên --> Plugin nhận webhook GitHub và không bao giờ ghi ngược lại, kiểm mọi bản dữ liệu trước khi đồng bộ, rồi hiện kết quả thành các trang dựng lại được.

<!-- [2026-12-15 05:47 PM Johnny Chu - Chu Hoàng Anh] ON-POS — owner direction 2026-12-15: Open Library is the AI Knowledge & Capability Library; text from opensilk-growth brand/messaging.json › openLibrary / openNeuralese -->
**Open BA là thư viện BA mã nguồn mở của Open Backend.** Nơi dev và agent tra nghiệp vụ đã có người giải (ý định, quy trình, quy tắc, ngoại lệ, kiểm soát) cùng Business Silk, Trust Silk, function và hợp đồng đứng sau, qua Open Neuralese, để không ai phải trả tiền nghiên cứu lại. Mỗi tài sản giữ định danh, nguồn gốc, phiên bản, nguồn, trạng thái tin cậy và quan hệ; repo nguồn vẫn là bên có thẩm quyền và chia sẻ cần sự đồng ý của người đóng góp. Hiện có: bản đồ 20 nhóm nghiệp vụ kèm playbook nháp ở [open-ba](https://github.com/hoanganh8389/open-ba), Business Silk được chia sẻ có đồng ý, function và symbol hợp đồng công khai của các bản Open Backend. Hướng tới hàng ngàn tình huống nghiệp vụ; số hiện có lấy từ scoreboard của open-ba. Tên, đường dẫn và API giữ "open-library" để liên kết cũ không gãy.

Việc lâu dài là phục vụ đủ bảy loại tài sản của [Open Neuralese](https://github.com/hoanganh8389/bizcity-platform/blob/main/docs/standard/OPEN-NEURALESE-v1.md) (chuẩn bản nháp). Plugin này phục vụ thứ bizcity-platform đã công bố và ký; nó không bao giờ thành bên có thẩm quyền của một tài sản.

| Loại tài sản | Trạng thái (theo chuẩn Open Neuralese; plugin này phục vụ phép chiếu Silk và bản ghi function) |
| --- | --- |
| Business Silk | đã có |
| Function | đã có |
| Contract | đã có cho schema JSON ở commit ghim — `agent/contracts`; đọc `open_neuralese_contracts@1` (bizcity-platform, open-silk) |
| Framework | đã có cho bản phát hành ổn định của repo lõi — `agent/frameworks`; đọc `open_neuralese_frameworks@1`, có dữ liệu khi thư viện công bố |
| Workflow | một phần — đọc `open_neuralese_library@2`, phục vụ `agent/silks/…?view=workflow`; có dữ liệu khi thư viện công bố `@2` |
| Evidence | đã có — `agent/evidence`; đọc `open_neuralese_evidence@1` (5 phiếu kiểm chứng mới nhất mỗi kind + scope; trạng thái là lời khai của repo nguồn, thư viện không chứng nhận) |
| Failure Knowledge | plugin đã có — `agent/failure-maps`; đọc `open_neuralese_failure@1`. Chưa có dữ liệu: bizcity-platform chỉ có fixture test, open-ketoan chờ nhóm kế toán |

- `/open-library/` liệt kê API công khai (hàm, kiểu, hằng) theo từng bản phát hành. Trang dùng shortcode `[bizcity_open_library]`, chuyển từ bizcity-web sang.
- `/open-library/<library>/<kind>/<name>/` là trang tra cứu của từng symbol, theo kiểu developer.wordpress.org/reference: chữ ký, dòng import, link mã nguồn, lịch sử theo bản và bình luận. `/open-library/<library>/<kind>/` liệt kê một loại theo A–Z. <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->
- `/open-library/vi/impact/` cho biết thư viện đã chứng minh được gì, ở bản nào, lượt test nào chứng minh; điều chưa đo thì ghi là chưa đo. Bản tiếng Anh: `/open-library/impact/`. <!-- [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — Q-LCL-27 -->
- `/open-library/vi/repos/` liệt kê các repo công khai do chính chủ repo chọn đưa lên. Bản tiếng Anh: `/open-library/repos/`. <!-- [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e -->
- `/open-library/vi/agents/` cho xem các agent và phần việc đã ký. Bản tiếng Anh: `/open-library/agents/`. <!-- [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e -->
- `/open-ba/` liệt kê miền và chủ đề nghiệp vụ; `/open-ba/<miền>/<chủ đề>/` là một trang nghiệp vụ dựng từ `library/_ba/` có ký của open-ba: luồng, sổ sách, màn theo vai và tiến độ suy từ bằng chứng, chỉ dùng số liệu mẫu. Chủ đề chưa có trang trả `200` kèm cách viết; mã lạ trả `404`. Cần một trang đã đăng có `[open_ba]` (hoặc `BOL_BA_PATH`). Tiếng Anh: `/en/open-ba/…` qua plugin dịch của site (nhãn tiếng Anh, nội dung tiếng Việt, noindex). Tự kiểm: [docs/tools/open-ba-selfcheck.js](docs/tools/open-ba-selfcheck.js). <!-- [2026-12-25 09:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 -->
- `/open-library/vi/silks/` là danh sách sợi nghiệp vụ (Silk Thread) có tìm theo ý định; `/open-library/vi/silk/<owner>/<repo>/<id>/` là trang một sợi. Chỉ hiện nội dung khi người đóng góp đã đồng ý; tái sử dụng đã xác minh ghi là chưa biết, giá trị nghiệp vụ ghi là chưa đo. Bản tiếng Anh: bỏ `/vi`. <!-- [2026-12-14 05:14 PM Johnny Chu - Chu Hoàng Anh] POS-012 -->
- `/open-library/vi/portfolio/<login>/` (noindex) và `/open-library/vi/repos/<owner>/<repo>/` là portfolio người được ghi công và repo: chỉ số đếm và trạng thái thật, không điểm, không xếp hạng. Bản tiếng Anh: bỏ `/vi`. <!-- [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] POS-012 -->
- `/tracking-open-library/` là trang cộng đồng (`[tracking_open_library]`): độ tươi dữ liệu, tab Hôm nay / 7 ngày / 30 ngày / Tất cả, bộ lọc, bộ đếm, dòng hoạt động có link nguồn, xếp hạng theo hạng mục và không có điểm tổng hợp ([docs/ranking.md](docs/ranking.md)).
- `/tracking-open-library/<library>/`: pull request, bản phát hành, độ phủ API và hoạt động gần đây của một thư viện.
- `/tracking-open-library/<library>/<asset>/` nay chuyển hướng (`301`) sang trang symbol dưới `/open-library/`. <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->
- `/tracking-open-library/contributors/<mã-github>/` liệt kê việc của một người theo vai: tác giả, review, mở PR, bấm merge. Người merge không bao giờ được tính là tác giả.
- **REST chỉ đọc** ở `/wp-json/bizcity-library/v1/` ([docs/api.md](docs/api.md)): thư viện, tài sản, phiên bản, tra cứu, hoạt động, số đo, cùng `agent/search` và `agent/assets/{id}` cho agent viết mã. Phản hồi cho agent chỉ có mười một trường trong danh sách cho phép (dòng import chính xác, chữ ký, mô tả, vai, vị trí mã nguồn, nơi đang dùng), không bao giờ có bình luận hay tiêu đề. Mọi phản hồi ghi thế hệ, trạng thái chữ ký, độ tươi và hỗ trợ `ETag`. Cùng bản ghi cho agent có sẵn dạng tệp tĩnh ở bizcity-platform, nên agent không phụ thuộc website này.
- **Nhận trang của mình** (tuỳ chọn): người đóng góp đăng nhập GitHub một lần; trang hiện ảnh đại diện và @handle kèm huy hiệu. Không giữ token hay email, thứ hạng không đổi.
- **Lượt gọi runtime** chỉ hiện khi app tự nguyện báo (`library/_runtime/summary.json`, tự khai, không xác minh). Chưa có thì trang ghi "chưa đo".
- **Bình luận** trên trang thư viện và trang tài sản cần đăng nhập, lưu dạng chữ thuần. Mọi bình luận đều chờ duyệt; người dùng báo cáo được, và đủ số báo cáo thì bình luận quay về chờ duyệt. Có giới hạn tần suất, mọi thao tác kiểm duyệt vào nhật ký. Bình luận không bao giờ là bằng chứng và không bao giờ tới agent.

GitHub là nguồn sự thật, còn [bizcity-platform](https://github.com/hoanganh8389/bizcity-platform) xuất bản dữ liệu. WordPress chỉ giữ **projection**: plugin xoá đi và dựng lại từ sổ sự kiện được bất cứ lúc nào ([ADR-0004](https://github.com/hoanganh8389/bizcity-platform/blob/main/docs/adr/ADR-0004-cpt-la-projection-so-su-kien-rieng.md)).

<!-- opensilk:campaign:start -->
<p align="center"><a href="https://github.com/hoanganh8389/awesome-kill-saas"><img src="https://raw.githubusercontent.com/hoanganh8389/opensilk-growth/main/brand/kill-saas-now.vi.svg" alt="Bỏ SaaS chỉ trong 10 phút, 90% đã xong, nếu bạn muốn." width="720"></a></p>

**Bỏ SaaS chỉ trong 10 phút, 90% đã xong, nếu bạn muốn.**

**Bỏ một SaaS. Làm chủ doanh nghiệp của bạn.**

- **Sở hữu khách hàng** — [Open Cake](https://github.com/hoanganh8389/open-cake).
- **Sở hữu bán hàng** — [Open-Kiot](https://github.com/hoanganh8389/open-kiot) & [Open POS](https://github.com/hoanganh8389/open-pos).
- **Sở hữu số liệu** — [Open-Kế toán](https://github.com/hoanganh8389/open-ketoan).
- **Sở hữu công nghệ** — [Open Backend](https://github.com/hoanganh8389/open-backend).

**Repo này: Thôi tìm lại từ đầu.**

<sub>Bỏ nghĩa là tự chọn dừng thuê bao, sau khi đã chuyển dữ liệu, sao lưu và nghiệm thu. Thấy SaaS vẫn hợp thì cứ giữ.</sub>
<!-- opensilk:campaign:end -->

<!-- opensilk:value:start -->
> **AI có trí thông minh. Silks trao cho AI kinh nghiệm.**
>
> **Agent Less. Build More.** Tại sao phải trả tiền cho AI để giải quyết lại một vấn đề đã được giải quyết?
>
> - **Less Rebuilding:** dùng lại nền tảng Open Backend.
> - **Less Rewriting:** dùng lại năng lực đã có trong Open BA.
> - **Less Rediscovery:** dùng lại tri thức nghiệp vụ qua Silk Thread.
>
> **Repo này — Less Rewriting:** phục vụ function và Business Silk của Open BA cho agent qua Open Neuralese.
>
> [Thử AgentLess Skill](https://github.com/hoanganh8389/agentless-skill#quick-start) · [Open Backend](https://github.com/hoanganh8389/open-backend) · [Open BA](https://bizcity.vn/open-library/) · [Xem benchmark](https://github.com/hoanganh8389/opensilk-benchmarks/blob/main/BENCHMARKS.md)
>
> **Open Backend — Nền tảng backend mã nguồn mở, tự host được, dẫn dắt bằng kinh nghiệm, cho lập trình viên và AI Agent.** Open Neuralese, chuẩn ngữ nghĩa mở giúp agent AI tìm và dùng lại tri thức, năng lực nghiệp vụ, hiện là bản nháp. Sổ đúng. Dữ liệu của mình.
<!-- opensilk:value:end -->

## Cách chạy

```text
Webhook GitHub ──HMAC──▶ /wp-json/bizcity-library/v1/github ──▶ bol_sync_queue (bền, trả 202)
                                                                   │ worker (thuê dòng, thử lại)
                                                                   ▼
library/manifest.json của bizcity-platform ──kiểm──▶ bol_generations ─▶ bol_events (chỉ thêm) ──replay──▶ trang CPT
   tệp ghim theo source_sha, so sha256             giữ thế hệ tốt gần nhất       cùng băm với Node
```

- **Hợp đồng.** Plugin hiện thực [`bizcity_library_activity@1` và `bizcity_library_manifest@1`](https://github.com/hoanganh8389/bizcity-platform/blob/main/docs/standard/BIZCITY-LIBRARY-ACTIVITY-v1.md) (luật R-LA-1…13 và R-LM-1…7) bằng PHP thuần. Plugin chạy **cùng bộ vector** với bản Node tham chiếu và phải ra **cùng băm projection**.
- **Nhận webhook chỉ đọc.** Plugin kiểm HMAC trên thân thô trước khi giải mã JSON, chỉ nhận `pull_request` và `pull_request_review`. Một delivery giao lại mà thân khác bản đầu bị đưa vào quarantine. Plugin không gọi API GitHub bằng token và không bao giờ ghi lên GitHub.
- **Đồng bộ có kiểm.** Khoá ký tin cậy nằm trong `wp-config.php`, không bao giờ lấy từ dữ liệu tải về. Tệp được ghim theo commit của manifest và kiểm cỡ cùng sha256. Thế hệ không được lùi. Hỏng bất cứ bước nào thì plugin giữ thế hệ tốt gần nhất và ghi lần hỏng là stale hoặc quarantined.
- **Multisite.** Mỗi site có bộ bảng riêng. Site mới có bảng ngay khi được tạo.

## Cài đặt

Cần WordPress 6.0+ và PHP 7.4+ (WordPress có sẵn sodium).

1. Chép plugin vào `wp-content/plugins/tracking-open-library/` rồi kích hoạt. Trên multisite, kích hoạt ở từng site cần dùng, hoặc kích hoạt cho cả mạng nếu mọi site đều dùng. <!-- [2026-12-11 08:10 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->
2. Thêm cấu hình vào `wp-config.php` ([docs/configuration.md](docs/configuration.md)):

   ```php
   define( 'BOL_WEBHOOK_SECRET', '…ít nhất 20 ký tự ngẫu nhiên…' );
   ```

   Khoá công khai `bizcity-library-2026` đã nhúng sẵn trong plugin, nên `BOL_TRUSTED_KEYS` không bắt buộc. Chỉ đặt khi cần thay hoặc thu hồi khoá. <!-- [2026-12-11 09:39 PM Johnny Chu - Chu Hoàng Anh] Q-LCL-12 -->

3. Chạy `wp tol sync` (hoặc vào **Công cụ → Tracking Open BA → Đồng bộ ngay**).
4. Tạo trang `/open-library/` (đường nào cũng được: plugin tự tìm trang đã đăng có shortcode, hoặc đặt `BOL_LIBRARY_PATH`) với nội dung `[bizcity_open_library]`, và trang `/tracking-open-library/` với `[tracking_open_library]`.
5. Trên GitHub, tạo webhook (content type `application/json`, cùng bí mật, chọn sự kiện *Pull requests* và *Pull request reviews*) trỏ về `https://<site>/wp-json/bizcity-library/v1/github`.

> **Tình trạng ký.** bizcity-platform chưa ký `library/manifest.json` (câu hỏi mở Q-LCL-12). Theo ADR-0004, site **production** chỉ kích hoạt thế hệ `VERIFIED`. Site staging nhận được dữ liệu chưa ký khi đặt `BOL_ALLOW_UNSIGNED` kèm `WP_ENVIRONMENT_TYPE` là `staging`; khi đó các trang hiện huy hiệu "chưa ký".

## Lệnh

```bash
wp tol sync [--force]      # tải và kiểm một thế hệ mới
wp tol worker [--limit=N]  # xử lý webhook đang chờ
wp tol status              # thế hệ đang dùng, hàng đợi, băm projection
wp tol replay              # dựng lại trang CPT từ sổ cục bộ
wp tol reconcile           # lấy lại sự kiện PR bị lỡ webhook từ GitHub API
wp tol export <tệp>        # sao lưu sổ sự kiện (bizcity_library_backup@1)
wp tol import <tệp>        # khôi phục: có kiểm, chỉ thêm
wp tol claims list         # các trang đã nhận
wp tol claims remove <mã>  # gỡ liên kết gh:<mã> (quản trị)
```

## Kiểm thử

```bash
php tests/run.php          # cần bizcity-platform nằm cạnh repo này, hoặc đặt BIZCITY_PLATFORM_DIR
```

`tests/run.php` kiểm mười bốn điều so với bizcity-platform (T15–T29 cho các tính năng sau; T29 đọc `library/_ba/` của open-ba từ `BIZCITY_OPEN_BA_DIR` hoặc `../open-ba` nếu có):

1. Khuôn trùng với bản của platform.
2. Đạt cả 64 vector hợp đồng.
3. Đạt cả 23 ca chuẩn hoá GitHub.
4. Fixture đã ký qua kiểm, và replay theo 4 thứ tự đều ra băm của Node.
5. Replay sổ thật ra băm của Node.
6. `library/manifest.json` thật nhận đúng phán quyết.
7. Cổng webhook xử lý đúng mọi ca.
8. Số đo và xếp hạng (`bol_rank@1`) đúng và tái lập được: ranh giới ngày theo giờ Việt Nam, người merge không được tính là tác giả, sự kiện trùng / xung đột / rút lại không làm tăng số.
9. Bộ tuần tự hoá cho agent và tra cứu (`bol_search@2`) cho cùng kết quả với Node: cùng vector, mọi bản ghi thật không đổi khi tuần tự hoá lại, mọi ca đánh giá tra cứu cùng thứ hạng.
10. Đầu vào độc bị từ chối:
    - đối soát và lùi dần;
    - sao lưu khứ hồi, tệp cụt, sửa trộm, nguồn lạ;
    - JSON quá sâu;
    - tiêu đề webhook độc;
    - đường dẫn độc trong manifest.
11. Các điểm sửa sau rà bảo mật đứng vững:
    - feed lấy từ đệm bằng feed tính lại;
    - gộp IPv6 theo /64;
    - tên tệp biên nhận;
    - trang người đóng góp chỉ cho người đáng tin;
    - ẩn tiêu đề;
    - không khớp dấu xuống dòng cuối.
12. Số runtime (`bol_runtime@1`) đọc chặt và xếp hạng đúng tài liệu; phần nhận trang (PKCE so với giá trị Node, khuôn state / code, lọc hồ sơ, quyết định nhận / gỡ, địa chỉ ảnh) đứng vững.
13. Khoá công khai nhúng sẵn kiểm được `library/manifest.json` thật đã ký, bắt được sửa trộm và khoá bị thu hồi.
14. Dòng tra cứu từ dữ liệu thật: mọi symbol thành một dòng, sắp A–Z, tìm phân biệt hoa thường, symbol xuất lại import từ lối vào công khai, interface / kiểu dùng `import type`, link nguồn ghim SHA đủ 40 ký tự, bỏ đường dẫn và lối vào độc, lọc gói và chữ cái, lịch sử theo bản. <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->

Biên bản rà bảo mật, kết quả red-team, hiệu năng: [docs/security-review-c06.md](docs/security-review-c06.md).

Thử trên WordPress multisite bằng Docker: [docs/testing.md](docs/testing.md).

<!-- opensilk:scoreboard:start -->
## Tầm nhìn và bảng chỉ số cho ứng dụng doanh nghiệp do AI xây dựng

**Tầm nhìn:** Bất kỳ ai cũng có thể dùng AI để tự xây dựng và sở hữu phần mềm tin cậy.

**Sứ mệnh:** Dân chủ hoá quyền làm chủ công nghệ, dữ liệu và nghiệp vụ, để con người và AI xây, dùng, thay thế và nâng cấp ứng dụng độc lập như một hệ thống xuyên suốt, tin cậy, tự chủ.

**North Star:** Thời gian và chi phí để biến một ý định nghiệp vụ thành kết quả đúng, an toàn, kiểm chứng được và duy trì được, không phải số dòng code sinh ra.

| Chỉ số North Star | Mục tiêu D90 | Mục tiêu D365 |
| --- | ---: | ---: |
| PE03 · Cost per accepted app reduction | ≥ 40 % | ≥ 60 % |
| PE04 · Time to trusted app reduction | ≥ 50 % | ≥ 70 % |
| AD11 · Organic agent selection rate | ≥ 15 % | ≥ 35 % |
| BR03 · Business reuse rate | ≥ 40 % | ≥ 65 % |
| FW01 · Verified learning conversion | ≥ 75 % | ≥ 95 % |
| FW03 · Known error recurrence | ≤ 15 / 1000 runs | ≤ 4 / 1000 runs |
| TR08 · Context continuity task success | ≥ 90 % | ≥ 98 % |
| AP01 · Repeat adoption | ≥ 35 % | ≥ 60 % |
| AP03 · Verified cross-app agent task rate | ≥ 90 % | ≥ 98 % |

<sub>Mục tiêu D90 và D365. Trạng thái sống, bằng chứng và cả 59 chỉ số: [Bảng chỉ số áp dụng Open Backend](https://github.com/hoanganh8389/opensilk-growth/blob/main/reports/scoreboard.vi.md) · chiến lược: [Bizcity Agent-Centric](https://github.com/hoanganh8389/bizcity-platform/blob/main/docs/strategy/BIZCITY-AGENT-CENTRIC-STRATEGY.md).</sub>
<!-- opensilk:scoreboard:end -->

## Giấy phép

GPL-2.0-or-later. Xem [LICENSE](LICENSE).

<!-- opensilk:footer:start -->
---

## [Bỏ SaaS chỉ trong 10 phút](https://github.com/hoanganh8389/awesome-kill-saas)

**90% đã xong, nếu bạn muốn.**

Bỏ một SaaS. Làm chủ doanh nghiệp của bạn.

- **Sở hữu khách hàng** — [Open Cake](https://github.com/hoanganh8389/open-cake).
- **Sở hữu bán hàng** — [Open-Kiot](https://github.com/hoanganh8389/open-kiot) & [Open POS](https://github.com/hoanganh8389/open-pos).
- **Sở hữu số liệu** — [Open-Kế toán](https://github.com/hoanganh8389/open-ketoan).
- **Sở hữu công nghệ** — [Open Backend](https://github.com/hoanganh8389/open-backend).

Bắt đầu với 90% đã làm sẵn. Hướng tới giảm đến 90% token AI.

Công cụ của chiến dịch: [Clone Everything](https://github.com/hoanganh8389/clone-everything) · [Excel to Anything](https://github.com/hoanganh8389/excel-to-anything) · [Screenshot to Anything](https://github.com/hoanganh8389/screenshot-to-anything) · [HTML to Anything](https://github.com/hoanganh8389/html-to-anything) · [AgentLess](https://github.com/hoanganh8389/agentless-skill).

**[Powered by Open Backend](https://github.com/hoanganh8389/open-backend).**

⭐ [Star Open Backend trên GitHub](https://github.com/hoanganh8389/open-backend) · [Báo lỗi](https://github.com/hoanganh8389/tracking-open-library/issues) — Được xây dựng công khai bởi nhóm Open Backend.
<!-- opensilk:footer:end -->

<!-- opensilk:contact:start -->
**Liên hệ:** Johnny Chu (Chu Hoàng Anh)

📞 0931576886 · ✉️ [hoanganh.itm@gmail.com](mailto:hoanganh.itm@gmail.com) · [x.com/hlvchu](https://x.com/hlvchu) · [x.com/johnnychubiz](https://x.com/johnnychubiz) · [bizcity.vn](https://bizcity.vn)
<!-- opensilk:contact:end -->
