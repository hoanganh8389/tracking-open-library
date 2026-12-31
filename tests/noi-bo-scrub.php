<?php
require __DIR__ . '/../includes/core/class-tol-scrub.php';
$fail = 0;
function eq( $in, $out ) { global $fail; $got = TOL_Scrub::html( $in ); if ( $got !== $out ) { $fail++; echo "HỎNG: $in\n  ra: $got\n"; } }
eq( '<p>Route ghi (ADR-0011 mức 2: app chỉ ghi sổ).</p>', '<p>Route ghi (app chỉ ghi sổ).</p>' );
eq( '<p>Võ Hoàng (NT-BH-125: bán bỏ lô).</p>', '<p>Võ Hoàng (bán bỏ lô).</p>' );
eq( '<p>Giữ mã (NT-DM-024).</p>', '<p>Giữ mã.</p>' );
eq( '<td><code><a href="https://g/x/docs/phases/PHASE-032-A/30.md" rel="ugc">docs/phases/PHASE-032-A/30.md</a></code><br><code><a href="https://g/x/lot.ts">lot.ts</a></code></td>', '<td><code><a href="https://g/x/lot.ts">lot.ts</a></code></td>' );
eq( '<pre>ADR-0011</pre><a href="/x/ADR-0011">đọc</a>', '<pre>ADR-0011</pre><a href="/x/ADR-0011">đọc</a>' );
eq( '<p>todo, PHASE cuối</p>', '<p>todo, PHASE cuối</p>' );
echo $fail ? "$fail lỗi\n" : "OK 6/6\n";
exit( $fail ? 1 : 0 );
