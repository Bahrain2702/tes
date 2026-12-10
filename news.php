<?php
$path = __DIR__ . '/data/news.json';
$news = [];
if (is_file($path)) {
    $decoded = json_decode(file_get_contents($path) ?: '[]', true);
    if (is_array($decoded)) $news = $decoded;
}
usort($news, fn($a,$b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function niceDate($date): string {
    $time = strtotime($date ?: '');
    return $time ? date('Y.m.d', $time) : '';
}
?>
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="RE:INK latest news, painting projects, announcements and staff blog.">
<title>News & Information | RE:INK</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--ink:#29251f;--gold:#b08d57;--paper:#f6f5f1;--muted:#82796e;--line:#e5dfd5}
*{box-sizing:border-box}body{margin:0;background:var(--paper);color:var(--ink);font-family:'Noto Sans JP',sans-serif}
a{color:inherit;text-decoration:none}.top{background:#24211d;color:#fff}.nav{max-width:1180px;margin:auto;padding:20px 24px;display:flex;align-items:center;justify-content:space-between}.brand{font-weight:800;letter-spacing:4px;font-size:23px}.brand small{display:block;font-size:10px;letter-spacing:2px;color:#c7ad83}.navlinks{display:flex;gap:25px;font-size:13px}.navlinks a:hover{color:#d0ad78}
.hero{background:#302b25;color:#fff;padding:76px 24px 68px}.inner{max-width:1120px;margin:auto}.eyebrow{color:#c4a16d;letter-spacing:3px;font-size:11px;font-weight:700}.hero h1{font-size:clamp(35px,6vw,62px);margin:12px 0 8px;letter-spacing:1px}.hero p{color:#d2cbc1;margin:0}.crumb{margin-top:25px;font-size:12px;color:#c2b8aa}.section{max-width:1120px;margin:0 auto;padding:65px 24px 90px}.heading{display:flex;justify-content:space-between;align-items:end;margin-bottom:27px}.heading h2{font-size:30px;margin:5px 0}.heading p{color:var(--muted);font-size:13px;margin:0}.filters{display:flex;gap:9px;flex-wrap:wrap;margin-bottom:28px}.filters button{background:transparent;border:1px solid #cfc5b7;padding:9px 19px;color:#5d554b;cursor:pointer;font:inherit;font-size:12px}.filters button.active,.filters button:hover{background:var(--gold);border-color:var(--gold);color:white}
.list{border-top:1px solid var(--line)}.item{display:grid;grid-template-columns:130px 115px 1fr 20px;gap:18px;align-items:center;padding:23px 10px;border-bottom:1px solid var(--line);transition:.2s}.item:hover{background:#efede7}.date{font-size:13px;color:var(--muted);font-variant-numeric:tabular-nums}.tag{font-size:10px;letter-spacing:1px;color:#8b6a3e;border:1px solid #d8c7ad;padding:5px 9px;text-align:center}.item strong{font-size:15px;font-weight:600}.arrow{color:var(--gold);font-size:19px}.empty{padding:45px 0;text-align:center;color:var(--muted)}.footer{background:#24211d;color:#cfc6b9;padding:30px 24px;text-align:center;font-size:11px;letter-spacing:1px}
@media(max-width:700px){.nav{padding:16px 20px}.navlinks{gap:12px;font-size:11px}.hero{padding:58px 20px}.section{padding:45px 20px 65px}.heading{display:block}.heading h2{font-size:25px}.item{grid-template-columns:1fr 1fr 20px;gap:9px;padding:18px 5px}.item .title{grid-column:1/3;grid-row:2}.item .arrow{grid-column:3;grid-row:1/3}.date{font-size:12px}.tag{justify-self:start}.item strong{font-size:14px}}
</style>
</head>
<body>
<header class="top"><div class="nav"><a class="brand" href="index.html">RE:INK<small>PAINTING & RENOVATION</small></a><nav class="navlinks"><a href="index.html">HOME</a><a href="index.html#works">SERVICES</a><a href="contact.html">CONTACT</a></nav></div></header>
<section class="hero"><div class="inner"><div class="eyebrow">INFORMATION / お知らせ</div><h1>News & Updates</h1><p>RE:INKの最新情報、施工実績、塗装に関するお知らせをご紹介します。</p><div class="crumb"><a href="index.html">HOME</a>　/　NEWS</div></div></section>
<main class="section"><div class="heading"><div><div class="eyebrow">LATEST INFORMATION</div><h2>Latest News <span style="color:var(--gold)">NEWS</span></h2><p>Updates, projects and insights from RE:INK.</p></div></div>
<div class="filters"><button class="active" data-filter="all">ALL</button><button data-filter="Projects">PROJECTS</button><button data-filter="Blog">BLOG</button><button data-filter="Announcements">NEWS</button></div>
<div class="list" id="newsList">
<?php foreach($news as $item): ?>
<a class="item" data-category="<?=h($item['category'] ?? 'Announcements')?>" href="<?=!empty($item['url']) ? h($item['url']) : '#news'?>">
<span class="date"><?=h(niceDate($item['date'] ?? ''))?></span><span class="tag"><?=h($item['category'] ?? 'News')?></span><strong class="title"><?=h($item['title'] ?? '')?></strong><span class="arrow">↗</span>
</a>
<?php endforeach; ?>
<?php if(!$news): ?><div class="empty">ニュースはまだありません。新しいお知らせをお待ちください。</div><?php endif; ?>
</div></main>
<footer class="footer">© RE:INK. ALL RIGHTS RESERVED.</footer>
<script>
document.querySelectorAll('.filters button').forEach(button=>{
 button.addEventListener('click',()=>{
  document.querySelectorAll('.filters button').forEach(b=>b.classList.remove('active'));
  button.classList.add('active');
  const filter=button.dataset.filter;
  document.querySelectorAll('.item').forEach(item=>{
   item.style.display=(filter==='all'||item.dataset.category===filter)?'grid':'none';
  });
 });
});
</script>
</body></html>
