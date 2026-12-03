<?php
require_once __DIR__ . '/includes/init.php';
if (!is_logged_in()) { redirect('index.php'); }
$next = (string)($_GET['next'] ?? 'index.php');
$allowed = ['index.php', 'admin/dashboard.php'];
if (!in_array($next, $allowed, true)) $next = 'index.php';
$homeUrl = url($next);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#081a42"><meta name="description" content="Welcome to ARK Form Center - a colourful place for learning, stationery and creativity.">
<title>Welcome to ARK Form Center</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800;900&family=Fredoka:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<style>
*{box-sizing:border-box}html,body{margin:0;min-height:100%;font-family:'Nunito Sans',sans-serif}body{min-height:100vh;overflow:hidden;color:#fff;background:radial-gradient(ellipse at 18% 18%,rgba(48,100,190,.42),transparent 36%),radial-gradient(ellipse at 85% 82%,rgba(16,174,190,.22),transparent 32%),linear-gradient(135deg,#06132f 0%,#0b2456 52%,#07152f 100%);display:grid;place-items:center}.welcome{position:relative;width:min(100%,900px);min-height:100vh;padding:40px 22px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;isolation:isolate}.welcome:before,.welcome:after{content:'';position:absolute;border:1px solid rgba(255,255,255,.12);border-radius:50%;z-index:-1;animation:orbit 18s linear infinite}.welcome:before{width:560px;height:560px}.welcome:after{width:720px;height:720px;animation-direction:reverse;animation-duration:26s}.glow{position:absolute;width:280px;height:280px;border-radius:50%;background:#1b74c9;filter:blur(100px);opacity:.26;z-index:-1}.logo-wrap{width:116px;height:116px;border-radius:30px;background:#fff;display:grid;place-items:center;padding:13px;box-shadow:0 18px 60px rgba(0,0,0,.28);animation:float 3s ease-in-out infinite}.logo-wrap img{width:100%;height:100%;object-fit:contain}.ark-mark{width:100%;height:100%;overflow:visible}.ark-mark text{font-family:Fredoka,sans-serif;font-size:58px;font-weight:700;letter-spacing:1px;fill:transparent;stroke:#0b2456;stroke-width:1.8;stroke-linejoin:round;stroke-dasharray:330;stroke-dashoffset:330;animation:drawArk 1.65s cubic-bezier(.65,0,.35,1) forwards,fillArk .55s ease 1.35s forwards}.ark-mark .spark{fill:#ffc857;stroke:none;transform-origin:center;animation:sparkIn .7s ease 1.55s both}.logo-wrap{animation:float 3s ease-in-out infinite,logoPop .7s cubic-bezier(.2,.8,.2,1) both}.eyebrow{margin:30px 0 10px;color:#8fe6ef;text-transform:uppercase;letter-spacing:.24em;font-size:.76rem;font-weight:900}.headline{font-family:Fredoka,sans-serif;font-size:clamp(2.35rem,7vw,5.2rem);line-height:1.04;margin:0;font-weight:600;letter-spacing:-.035em}.headline span{display:block;color:#ffc857}.subtitle{max-width:560px;margin:18px auto 0;color:rgba(255,255,255,.78);font-size:clamp(.98rem,2vw,1.12rem);line-height:1.7}.loader{display:flex;align-items:center;gap:9px;margin-top:42px}.loader span{width:8px;height:8px;border-radius:50%;background:#ffc857;animation:pulse .9s ease-in-out infinite}.loader span:nth-child(2){animation-delay:.15s}.loader span:nth-child(3){animation-delay:.3s}.loading-text{margin-top:12px;color:rgba(255,255,255,.62);font-size:.78rem;letter-spacing:.14em;text-transform:uppercase}.floating{position:absolute;color:rgba(255,255,255,.2);font-size:clamp(1.5rem,4vw,2.6rem);animation:float 4s ease-in-out infinite}.f1{top:19%;left:13%}.f2{top:27%;right:13%;animation-delay:.7s}.f3{bottom:19%;left:17%;animation-delay:1.2s}.f4{bottom:23%;right:16%;animation-delay:.4s}.skip{position:absolute;bottom:26px;color:rgba(255,255,255,.7);font-size:.85rem;text-decoration:none;border:1px solid rgba(255,255,255,.25);border-radius:30px;padding:9px 17px;transition:.2s}.skip:hover{color:#081a42;background:#fff}@keyframes drawArk{to{stroke-dashoffset:0}}@keyframes fillArk{to{fill:#0b2456;stroke:#0b2456}}@keyframes sparkIn{from{opacity:0;transform:scale(0) rotate(-35deg)}to{opacity:1;transform:scale(1) rotate(0)}}@keyframes logoPop{from{opacity:0;transform:translateY(18px) scale(.82)}to{opacity:1;transform:translateY(0) scale(1)}}@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}@keyframes pulse{0%,80%,100%{transform:scale(.65);opacity:.45}40%{transform:scale(1.25);opacity:1}}@keyframes orbit{to{transform:rotate(360deg)}}@media(max-width:600px){.welcome:before{width:330px;height:330px}.welcome:after{width:430px;height:430px}.f1{left:5%}.f2{right:5%}.f3{left:7%}.f4{right:7%}.logo-wrap{width:96px;height:96px;border-radius:25px}}
.mascot{display:flex;align-items:center;gap:10px;margin:14px auto 0;padding:7px 16px 7px 8px;border:1px solid rgba(255,255,255,.2);border-radius:22px;background:rgba(255,255,255,.09);box-shadow:0 10px 35px rgba(0,0,0,.12);animation:mascotIn .8s ease .7s both}.mascot svg{width:112px;height:58px;overflow:visible}.mascot span{font-family:Fredoka,sans-serif;font-size:1.02rem;color:#ffe29a;letter-spacing:.02em}.pencil-buddy{transform-origin:70px 52px;animation:buddyWave 1.8s ease-in-out infinite}@keyframes buddyWave{0%,100%{transform:rotate(-3deg) translateY(0)}50%{transform:rotate(5deg) translateY(-5px)}}@keyframes mascotIn{from{opacity:0;transform:translateY(15px) scale(.92)}to{opacity:1;transform:translateY(0) scale(1)}}.headline span{text-shadow:0 5px 25px rgba(255,200,87,.18)}.floating{filter:drop-shadow(0 5px 12px rgba(0,0,0,.12))}.f1{color:rgba(255,209,102,.62)}.f2{color:rgba(143,230,239,.58)}.f3{color:rgba(255,143,171,.62)}.f4{color:rgba(255,255,255,.42)}@media(max-width:600px){.mascot{margin-top:12px}.mascot svg{width:90px}.mascot span{font-size:.9rem}.subtitle{max-width:330px}}
@media(prefers-reduced-motion:reduce){*,*:before,*:after{animation:none!important;scroll-behavior:auto!important}}
body{animation:pageIn .55s ease both}.leaving .welcome{opacity:0;transform:translateY(-10px) scale(.99);transition:opacity .35s ease,transform .35s ease}@keyframes pageIn{from{opacity:0}to{opacity:1}}
/* v26: brighter, child-friendly welcome experience */
body{background:radial-gradient(ellipse at 14% 14%,rgba(255,193,75,.25),transparent 28%),radial-gradient(ellipse at 86% 20%,rgba(255,105,160,.22),transparent 26%),radial-gradient(ellipse at 78% 86%,rgba(17,218,207,.28),transparent 32%),linear-gradient(135deg,#06112e 0%,#102f68 48%,#071b3c 100%)}
body:before{content:"";position:fixed;inset:0;pointer-events:none;opacity:.22;background-image:radial-gradient(#fff 1px,transparent 1px);background-size:34px 34px;mask-image:linear-gradient(135deg,#000,transparent 78%)}
.welcome{width:min(100%,1020px)}
.logo-wrap{width:130px;height:130px;border:5px solid rgba(255,255,255,.82);box-shadow:0 0 0 10px rgba(255,255,255,.07),0 22px 70px rgba(0,0,0,.32),0 0 45px rgba(86,225,235,.25)}
.eyebrow{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:30px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);box-shadow:0 8px 30px rgba(0,0,0,.12)}
.headline{font-size:clamp(2.45rem,7.5vw,5.7rem);text-shadow:0 7px 24px rgba(0,0,0,.2)}
.headline .welcome-line{display:block;color:#fff;font-size:.76em;letter-spacing:-.02em}
.headline .brand-line{display:block;color:#ffd166;background:none;-webkit-text-fill-color:#ffd166;text-shadow:0 5px 22px rgba(255,190,90,.28);filter:drop-shadow(0 6px 18px rgba(255,190,90,.18))}
.headline .brand-line .char{color:#ffd166;-webkit-text-fill-color:#ffd166}.headline .welcome-line .char{color:#fff;-webkit-text-fill-color:#fff}.headline .char{display:inline-block;opacity:0;transform:translateY(28px) rotate(7deg) scale(.85);animation:letterPop .55s cubic-bezier(.2,.8,.2,1) forwards;white-space:pre}
@keyframes letterPop{to{opacity:1;transform:translateY(0) rotate(0) scale(1)}}
.mascot{background:linear-gradient(110deg,rgba(255,255,255,.14),rgba(255,255,255,.055));border-color:rgba(255,255,255,.28);box-shadow:0 14px 40px rgba(0,0,0,.2),inset 0 1px rgba(255,255,255,.18)}
.mascot span{color:#fff0bd}
.loader span{width:10px;height:10px;box-shadow:0 0 16px rgba(255,209,102,.65)}
.loading-text{letter-spacing:.17em}
.skip{background:rgba(255,255,255,.08);backdrop-filter:blur(10px);border-color:rgba(255,255,255,.35)}
.skip:hover{box-shadow:0 8px 30px rgba(255,209,102,.25)}
.floating{opacity:.9}
@media(max-width:600px){.logo-wrap{width:104px;height:104px}.headline{font-size:clamp(2.3rem,10vw,3.7rem)}.eyebrow{font-size:.65rem;letter-spacing:.15em}.welcome{padding:24px 18px}.mascot{max-width:95%;gap:4px}.loading-text{font-size:.66rem}}

</style>
</head>
<body><main class="welcome"><div class="glow"></div>
<i class="bi bi-pencil-fill floating f1" aria-hidden="true"></i><i class="bi bi-book-half floating f2" aria-hidden="true"></i><i class="bi bi-palette-fill floating f3" aria-hidden="true"></i><i class="bi bi-backpack-fill floating f4" aria-hidden="true"></i>
<div class="logo-wrap" role="img" aria-label="ARK Form Center animated logo"><svg class="ark-mark" viewBox="0 0 160 100" xmlns="http://www.w3.org/2000/svg"><text x="80" y="69" text-anchor="middle">ARK</text><path class="spark" d="M126 15l4 9 9 4-9 4-4 9-4-9-9-4 9-4z"/></svg></div>
<div class="eyebrow">A LITTLE PLACE FOR BIG IDEAS</div>
<h1 class="headline" aria-label="Welcome to the ARK Form Center"><span class="welcome-line" id="welcomeLine">Welcome to the</span><span class="brand-line" id="brandLine">ARK Form Center</span></h1>
<p class="subtitle">Big ideas start with little things! Find your favourite school supplies, colourful stationery and creative essentials at ARK.</p>
<div class="mascot" aria-hidden="true"><svg viewBox="0 0 190 92" xmlns="http://www.w3.org/2000/svg"><g class="pencil-buddy"><path d="M42 64 93 13q8-8 16 0l9 9q8 8 0 16L67 89 34 96z" fill="#ffd166" stroke="#fff" stroke-width="4" stroke-linejoin="round"/><path d="m93 13 25 25-13 13-25-25z" fill="#ff8fab"/><path d="m34 96 8-32 25 25z" fill="#f4c7a1" stroke="#fff" stroke-width="3"/><path d="m34 96 17-5-12-12z" fill="#25345d"/><ellipse cx="75" cy="48" rx="4" ry="6" fill="#17305c"/><ellipse cx="91" cy="34" rx="4" ry="6" fill="#17305c"/><path d="M76 62q10 10 20-1" fill="none" stroke="#17305c" stroke-width="3" stroke-linecap="round"/><path d="M58 34q-8-12-17-2M100 68q13 8 21-3" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round"/></g><path d="M145 23l4 10 10 4-10 4-4 10-4-10-10-4 10-4z" fill="#ffd166"/><circle cx="155" cy="72" r="5" fill="#8fe6ef"/><circle cx="23" cy="25" r="5" fill="#ff8fab"/></svg><span>Let's learn & create!</span></div>
<div class="loader" aria-label="Loading"><span></span><span></span><span></span></div><div class="loading-text">Getting your colourful world ready...</div>

</main><script>
(function(){
  function animateWords(id){var el=document.getElementById(id);if(!el)return;var value=el.textContent;el.textContent='';Array.from(value).forEach(function(ch,i){var span=document.createElement('span');span.className='char';span.textContent=ch===' '?'\u00a0':ch;span.style.animationDelay=(0.045*i)+'s';el.appendChild(span);});}
  animateWords('welcomeLine');setTimeout(function(){animateWords('brandLine');},380);
  // This welcome animation runs only when a successful login sends the visitor here.
  setTimeout(function(){document.body.classList.add('leaving');setTimeout(function(){window.location.replace(<?= json_encode($homeUrl) ?>)},360);},5200);
})();
</script></body></html>
