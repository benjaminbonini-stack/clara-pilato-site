<?php if ( ! defined( 'ABSPATH' ) ) { exit; } if ( is_page() && function_exists( 'clara_page' ) ) { clara_page(); return; } ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&display=swap">
<style>
/* Mise en page : fil des cours à gauche (2/3), panneau d'informations fixe à droite (1/3), barre fine en haut, mention fixe en bas. */
:root{
  --bg:#FBF9F6;        /* blanc cassé très clair (éclairci à la demande de Benjamin) */
  --fg:#24201D;        /* encre profonde, chaude */
  --muted:var(--fg);   /* même couleur de texte partout */
  --rule:#E4DED6;      /* filets fins */
  --frame:#2E2723;
  --peche:#F8CAA7; --rose:#E9B5B3; --lilas:#C2B7DA; --bleu:#8AAABD; --brume:#E1DDD8;
  --soleil:#F27636;
  --gap:6px;           /* écart entre deux photos : sert de référence pour les marges du fil */
  --serif:"Cormorant Garamond", "Garamond", "Times New Roman", serif;
  --sans:var(--serif); /* Cormorant Garamond partout */
}
/* thème unique : fond blanc cassé quel que soit le réglage clair/sombre de l'appareil */
:root{color-scheme:light}

*{box-sizing:border-box}
i,em{font-style:normal}
body{background:var(--bg);color:var(--fg);font-family:var(--serif);font-size:16px;line-height:1.35;margin:0}
body::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);z-index:10;background:var(--bg)}
a{color:inherit;text-decoration:underline;text-decoration-thickness:1px;text-underline-offset:3px}
a:hover{text-decoration-color:var(--soleil)}
:focus-visible{outline:2px solid var(--soleil);outline-offset:2px}
.wrap{padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}

/* barre du haut */
.top{position:sticky;top:env(safe-area-inset-top,0px);z-index:5;background:var(--bg);display:flex;justify-content:space-between;align-items:center;gap:16px;padding-block:5px}
.brand{font-size:16px;font-weight:400;letter-spacing:.01em;text-decoration:none}
.book-link{text-decoration:underline;text-decoration-thickness:1px;text-underline-offset:3px}
.brand-line{min-width:0}
.brand{display:inline-block;white-space:nowrap}
.brand-glyphs{display:inline-block;margin-left:10px;vertical-align:-.3125em;line-height:0}
.brand-glyphs{--gh:1.0625em}
.brand-glyphs svg{display:block;height:var(--gh);overflow:visible}
@media (max-width:420px){.brand-glyphs{margin-left:6px}}
.brand .dot{display:inline-block;width:.32em;height:.32em;border-radius:50%;background:var(--soleil);margin-left:.06em;vertical-align:.05em}
.brand small{font-family:var(--sans);font-weight:400;font-size:16px;letter-spacing:.18em;text-transform:lowercase;color:var(--muted);margin-left:12px}
.toggle{font-family:var(--sans);font-size:16px;letter-spacing:.06em;background:none;border:0;color:var(--fg);cursor:pointer;padding:4px 0;display:inline-flex;align-items:center;gap:6px}
.toggle svg{width:14px;height:14px}

.layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2fr);gap:0;align-items:start;padding-bottom:56px}

/* fil des cours */
.feed{min-width:0;padding-left:var(--gap)}
@media (min-width:861px){.layout.wrap,.top.wrap{padding-right:max(var(--gap),env(safe-area-inset-right,0px))}}
.entry{padding-block:4px 40px;border-bottom:1px solid var(--rule);margin-bottom:12px}
.pics{display:grid;grid-template-columns:1fr 1fr;gap:var(--gap)}
.pic{position:relative;aspect-ratio:4/5;overflow:hidden;max-width:100%}
.pic.wide{aspect-ratio:auto;grid-column:span 2;height:clamp(220px,34vw,420px)}
.pic::after{content:"";position:absolute;inset:0;opacity:.22;mix-blend-mode:multiply;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix values='0 0 0 0 0.2 0 0 0 0 0.18 0 0 0 0 0.16 0 0 0 .55 0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E")}
.pic .cap{position:absolute;left:10px;bottom:8px;z-index:1;font-family:var(--sans);font-size:16px;letter-spacing:.14em;text-transform:lowercase;color:#2E2723;background:rgba(248,243,235,.78);padding:2px 7px;border-radius:3px}
.pic .sun{position:absolute;z-index:1;width:46px;height:46px;border-radius:50%;background:var(--soleil);right:18%;top:22%}
/* fonds « photo » provisoires, à remplacer par les vraies images */
.sky{background:linear-gradient(180deg,#C2B7DA 0%,#E9B5B3 45%,#F8CAA7 70%,#8AAABD 71%,#6f8fa3 100%)}
.dusk{background:linear-gradient(170deg,#F8CAA7,#E9B5B3 55%,#C2B7DA)}
.sea{background:linear-gradient(180deg,#dfe7ec 0%,#8AAABD 55%,#5f7f92 100%)}
.bw{background:radial-gradient(ellipse at 40% 35%,#f1eeea 0%,#c9c4be 45%,#77716c 100%);filter:grayscale(1)}
.bw2{background:linear-gradient(200deg,#e8e4df,#9d9893 60%,#4f4a46);filter:grayscale(1)}
.sand{background:linear-gradient(180deg,#F8F3EB 0%,#E1DDD8 50%,#cbbfae 100%)}
.rosy{background:linear-gradient(135deg,#E9B5B3,#F8CAA7)}

.meta{display:grid;grid-template-columns:1fr 1fr 2fr;gap:16px;padding-top:12px}
.meta > div{min-width:0}
.glyph{display:block;height:16px;margin-bottom:10px;color:var(--fg)}
.glyph svg{height:16px;width:16px}
.title{font-size:19px;font-weight:500;line-height:1.25}
.title em{display:block;font-weight:400;font-size:16px;color:var(--muted)}
.cats{list-style:none;margin:0;padding:0;font-family:var(--sans);font-size:16px;font-weight:400;line-height:1.35}

.desc p{margin:0 0 .7em;max-width:58ch}
.desc .small{font-family:var(--sans);font-size:16px;font-weight:400;color:var(--muted);line-height:1.35}

/* galerie : 3 zones au survol */
.pic::after{pointer-events:none;z-index:2}
.pic.has-photo::after{display:none}
.pic.has-photo{background:var(--rule)}
.slide{position:absolute;inset:0;visibility:hidden}
.slide.on{visibility:visible}
.slide img,.slide video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block}
.zones{position:absolute;inset:0;z-index:3;display:grid;grid-template-columns:1fr 1fr 1fr}
.zone{border:0;background:none;padding:0;margin:0;display:flex;align-items:center;justify-content:center;color:#F8F3EB}
/* curseurs discrets : un trait fin, sans pastille */
.zone.prev{cursor:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16'%3E%3Cpath d='M10 3L5 8l5 5' fill='none' stroke='%23F8F3EB' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3Cpath d='M10 3L5 8l5 5' fill='none' stroke='%232E2723' stroke-width='1.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") 8 8, w-resize}
.zone.next{cursor:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16'%3E%3Cpath d='M6 3l5 5-5 5' fill='none' stroke='%23F8F3EB' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3Cpath d='M6 3l5 5-5 5' fill='none' stroke='%232E2723' stroke-width='1.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") 8 8, e-resize}
.zone.open{cursor:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16'%3E%3Cpath d='M8 3v10M3 8h10' stroke='%23F8F3EB' stroke-width='3' stroke-linecap='round'/%3E%3Cpath d='M8 3v10M3 8h10' stroke='%232E2723' stroke-width='1.2' stroke-linecap='round'/%3E%3C/svg%3E") 8 8, zoom-in}
.cap,.count,.lb-count{display:none}
.zones{grid-template-columns:1fr}.zone.prev,.zone.next{display:none}
.feed .zones{display:none} /* images fixes et non cliquables (Benjamin, 27/11) */
.zone:focus-visible{outline:2px solid var(--soleil);outline-offset:-4px}
.count{position:absolute;right:10px;bottom:8px;z-index:4;font-family:var(--sans);font-size:16px;letter-spacing:.1em;color:#2E2723;background:rgba(248,243,235,.78);padding:2px 7px;border-radius:3px;font-variant-numeric:tabular-nums;pointer-events:none}
.feed.grid .zones,.feed.grid .count{display:none}

/* affichage en grand */
.lb{position:fixed;inset:0;z-index:20;background:rgba(36,32,29,.15);display:flex;align-items:center;justify-content:center;padding:max(48px,env(safe-area-inset-top,0px)) max(16px,env(safe-area-inset-right,0px)) max(48px,env(safe-area-inset-bottom,0px)) max(16px,env(safe-area-inset-left,0px))}
.lb-stage{position:relative;width:min(92vw,1100px);height:min(82vh,820px);overflow:hidden}
.lb-stage .slide{visibility:visible}
.lb-stage .sun{width:90px !important;height:90px !important}
.lb-stage .zones .zone.open{cursor:zoom-out}
.lb-close{position:absolute;top:calc(env(safe-area-inset-top,0px) + 12px);right:max(16px,env(safe-area-inset-right,0px));z-index:21;font-family:var(--sans);font-size:16px;letter-spacing:.12em;text-transform:lowercase;background:none;border:1px solid #F8F3EB;color:#F8F3EB;border-radius:20px;padding:5px 12px;cursor:pointer}
.lb-count{position:absolute;bottom:calc(env(safe-area-inset-bottom,0px) + 14px);left:0;right:0;text-align:center;font-family:var(--sans);font-size:16px;letter-spacing:.1em;color:#F8F3EB;font-variant-numeric:tabular-nums}

.tag{font-family:var(--sans);font-size:16px;letter-spacing:.16em;text-transform:lowercase;border:1px solid var(--fg);border-radius:20px;padding:1px 8px;margin-left:6px;vertical-align:3px}

/* vue mosaïque */
.feed.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 8px;align-content:start}
.feed.grid .entry{border:0;padding:0;margin:0;cursor:pointer}
.feed.grid .pics{grid-template-columns:1fr}
.feed.grid .pics .pic:not(:first-child){display:none}
.feed.grid .pic,.feed.grid .pic.wide{aspect-ratio:1/1;height:auto;grid-column:auto}
.feed.grid .meta{grid-template-columns:1fr;padding-top:6px}
.feed.grid .meta > div:not(:first-child),.feed.grid .glyph{display:none}
.feed.grid .title{font-size:16px}
.feed.grid .title em{font-size:16px}

/* panneau d'informations */
.info{order:-1;position:sticky;top:calc(env(safe-area-inset-top,0px) + 35px);border-right:1px solid var(--rule);padding-right:16px;max-height:calc(100vh - 35px - 49px - env(safe-area-inset-top,0px) - env(safe-area-inset-bottom,0px));overflow:auto;min-width:0}
.info h2{font-family:var(--serif);font-style:normal;font-weight:400;font-size:16px;margin:0 0 6px;padding-bottom:6px;border-bottom:1px solid var(--rule)}
.row{display:grid;grid-template-columns:minmax(88px,1fr) 2fr;gap:12px;padding-block:10px 22px;border-bottom:1px solid var(--rule)}
.row > *{min-width:0}
.row .k{font-family:var(--sans);font-size:16px;font-weight:400;letter-spacing:.04em;display:flex;gap:6px;align-items:baseline}
.row .k svg{width:13px;height:13px;flex:none;transform:translateY(2px)}
.row .v{font-size:16px;line-height:1.35}
.row .v ul{list-style:none;margin:0;padding:0}
.row .v li{margin-bottom:2px}

.info-cta{position:sticky;bottom:0;background:var(--bg);border-top:1px solid var(--rule);margin-top:0;padding-block:10px 0;display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap}
.info-cta a{font-size:16px;font-weight:400;text-decoration:underline;text-underline-offset:3px;text-decoration-thickness:1px}
.info-cta a:hover{text-decoration:underline}
.cta-arrow{display:inline-block;transition:transform .6s cubic-bezier(.65,0,.25,1)}
.info-cta > span{font-size:16px}
.row:has(+ .info-cta){border-bottom:0}
.contact{font-family:var(--sans);font-size:16px;font-weight:400;line-height:1.35}
.ph{color:var(--muted)}
.price{display:flex;justify-content:space-between;gap:10px;font-variant-numeric:tabular-nums}
.price span:last-child{white-space:nowrap}
.lead{font-size:16px}
.lead i{color:var(--muted)}

.foot{position:fixed;left:0;right:0;bottom:0;background:var(--bg);font-family:var(--sans);font-size:16px;letter-spacing:.04em;color:var(--muted);padding-block:6px calc(6px + env(safe-area-inset-bottom,0px));display:flex;justify-content:space-between;gap:12px;z-index:4}

/* réservation : la partie droite glisse vers la droite, le module arrive à sa place */
.stage{position:relative;overflow:clip;min-width:0;display:grid}
.stage > .feed,.stage > .book{grid-area:1/1;min-width:0}
.feed,.book{transition:transform .6s cubic-bezier(.65,0,.25,1)}
.book{transform:translateX(-102%);visibility:hidden;padding-left:var(--gap);align-self:start}
/* ordinateur : le module est fixé sur la zone de droite, la page ne bouge pas */
.book-clip{display:contents}
@media (min-width:861px){
  .book-clip{display:block;position:fixed;z-index:3;overflow:hidden;pointer-events:none}
  body.book-open .book-clip{pointer-events:auto}
  .book{position:absolute;inset:0;overflow:auto;overscroll-behavior:contain;background:var(--bg);padding-bottom:24px}
}
body.book-open .feed{transform:translateX(102%)}
body.book-open .book{transform:none;visibility:visible}
body.book-leaving .book{visibility:visible}
@media (prefers-reduced-motion:reduce){.feed,.book{transition:none}}
/* ordinateur : fil des cours à gauche, panneau d'informations à droite (choix de benjamin) */
@media (min-width:861px){
  .layout{grid-template-columns:minmax(0,2fr) minmax(0,1fr)}
  .info{order:0;border-right:0;padding-right:0;border-left:1px solid var(--rule);padding-left:16px}
  .feed{padding-left:0;padding-right:var(--gap)}
  .book{transform:translateX(102%);padding-left:0;padding-right:var(--gap)}
  body.book-open .feed{transform:translateX(-102%)}
  body.book-open .book{transform:none}
}
.book-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:48px;padding-top:18px;max-width:880px}
.book-grid > *{min-width:0}
.bk-label{display:block;font-size:16px;margin-bottom:10px}
.cal-head{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:10px}
.cal-head span{font-size:16px}
.cal-nav{background:none;border:0;color:var(--fg);font-family:var(--serif);font-size:16px;cursor:pointer;padding:0 6px}
.cal-nav:disabled{opacity:.2;cursor:default}
.cal{display:grid;grid-template-columns:repeat(7,1fr);gap:2px;text-align:center;font-variant-numeric:tabular-nums}
.cal .dow{font-size:16px;padding-bottom:6px;border-bottom:1px solid var(--rule);margin-bottom:4px}
.cal button{font-family:var(--serif);font-size:16px;color:var(--fg);background:none;border:0;aspect-ratio:1/1;cursor:pointer;padding:0}
.cal button:disabled{opacity:.22;cursor:default}
.cal button.sel{background:var(--fg);color:var(--bg)}
.slots{margin-top:18px;display:grid;gap:2px}
.slots button{display:flex;justify-content:space-between;gap:12px;font-family:var(--serif);font-size:16px;color:var(--fg);background:none;border:0;border-bottom:1px solid var(--rule);padding:8px 0;cursor:pointer;text-align:left}
.slots button.sel{text-decoration:underline;text-underline-offset:4px}
.slots .tempo{display:flex;justify-content:space-between;gap:12px;color:var(--fg);text-decoration:none;border-bottom:1px solid var(--rule);padding:8px 0}
.slots .tempo small{display:block;font-size:16px;text-decoration:underline;text-underline-offset:3px;text-decoration-thickness:1px}
.hp{position:absolute;left:-9999px;width:1px;height:1px;opacity:0}
.slots button:disabled{cursor:default;color:var(--fg)}
.slots .none{font-size:16px;padding:8px 0}
.field{display:block;margin-bottom:18px}
.field span{display:block;font-size:16px}
.field input{width:100%;font-family:var(--serif);font-size:16px;color:var(--fg);background:transparent;border:0;border-bottom:1px solid var(--fg);padding:6px 0;border-radius:0}
.field input:focus{outline:none;border-bottom-width:2px}
.recap{font-size:16px;margin:4px 0 22px;min-height:1.35em}
#bookFields > .recap{margin:14px 0 0;min-height:0}
#bookFields > .send{margin-top:10px}
.send{font-family:var(--serif);font-size:16px;color:var(--fg);background:none;border:1px solid var(--fg);padding:8px 22px;cursor:pointer}
.send:hover{background:var(--fg);color:var(--bg)}
.done{font-size:16px;max-width:38ch}
.done small{display:block;font-size:16px;margin-top:10px;opacity:.6}
.done.agenda{margin-top:14px}
.done.pay-first{margin:0 0 28px}
.done.pay-first .send{display:inline-block;text-decoration:none;margin-bottom:10px}
.done.pay-first span{display:block}
.pay-note{position:fixed;left:0;right:0;top:calc(env(safe-area-inset-top,0px) + var(--hh,35px));z-index:45;background:var(--bg);border-bottom:1px solid var(--rule);margin:0;padding:10px max(16px,env(safe-area-inset-right,0px)) 10px max(16px,env(safe-area-inset-left,0px));display:flex;justify-content:space-between;gap:16px;font-size:16px}
.pay-note button{font-family:var(--serif);font-size:16px;color:var(--fg);background:none;border:0;padding:0;cursor:pointer}
.done a{color:inherit;text-decoration:underline;text-underline-offset:3px}
.chosen{font-size:16px;margin:0 0 8px;max-width:38ch}
.bk-change{font-family:var(--serif);font-size:16px;color:var(--fg);background:none;border:0;padding:0;cursor:pointer}
.bk-row{display:flex;justify-content:space-between;align-items:baseline;gap:12px;margin-bottom:10px}
.bk-row .bk-label{margin-bottom:0}
.bk-row .bk-change{flex-shrink:0;white-space:nowrap}
/* tous supports : traits des champs et bouton au trait fin, comme les autres filets ; le formulaire coupe le glissement entre étapes */
#bookForm{overflow-x:hidden}
#bookForm .field input{border-bottom-color:var(--rule)}
#bookForm .field input:focus{border-bottom-width:1px;border-bottom-color:var(--fg)}
#bookForm .send{border-color:var(--rule)}
#bkPay{margin-top:30px}
.pay-opts{display:grid;gap:2px}
.pay-opts button{display:flex;justify-content:space-between;gap:12px;font-family:var(--serif);font-size:16px;color:var(--fg);background:none;border:0;border-bottom:1px solid var(--rule);padding:8px 0;cursor:pointer;text-align:left}
.pay-opts button.sel{text-decoration:underline;text-underline-offset:4px}
.pay-hint{font-size:16px;margin:12px 0 0;max-width:38ch}
.book-grid{grid-template-columns:minmax(0,1fr);max-width:440px}
#bkSum{margin-bottom:30px}
#bkSum .chosen{margin-bottom:4px}
#bkSum .pay-hint{margin:8px 0 12px}
.linkbtn{font-family:var(--serif);font-size:inherit;color:var(--fg);background:none;border:0;padding:0;cursor:pointer;text-decoration:underline;text-underline-offset:3px;text-decoration-thickness:1px}

/* ---- Module « film » : traitement argentique appliqué automatiquement à toute photo ou vidéo ----
   Réglages : modifier uniquement ces variables pour changer le rendu de toutes les images. */
:root{
  --film-filter: saturate(1.11) sepia(.12) contrast(.99) brightness(1.04);   /* calé sur les 6 photos de référence : tons neutres, contraste doux, couleurs conservées mais passées */
  --film-fade: rgba(246,246,244,.08);   /* noirs légèrement relevés */
  --film-grain: .69;                    /* grain fin */
  --film-vignette: rgba(0,0,0,.32);     /* bords à peine assombris */
}
.film img,.film video{filter:var(--film-filter)}
.film::before,.film::after{content:"";position:absolute;inset:0;pointer-events:none;z-index:1}
.film::before{background:var(--film-fade);mix-blend-mode:screen}
.film::after{background:radial-gradient(ellipse at 50% 45%,transparent 52%,var(--film-vignette) 100%),url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cfilter id='g'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='3' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23g)'/%3E%3C/svg%3E");background-size:100% 100%,180px 180px;mix-blend-mode:soft-light;opacity:var(--film-grain)}
.film.film-video::after{animation:film-grain .9s steps(6) infinite}
@keyframes film-grain{0%{background-position:0 0,0 0}20%{background-position:0 0,-40px 30px}40%{background-position:0 0,60px -20px}60%{background-position:0 0,-25px -55px}80%{background-position:0 0,35px 45px}100%{background-position:0 0,0 0}}
@media (prefers-reduced-motion:reduce){.film.film-video::after{animation:none}}
/* navigation et panneaux mobiles (cachés sur ordinateur) */
.mnav,.m-close,.mgrid{display:none}
.mnav{gap:28px;align-items:baseline}
.mnav button,.m-close{font-family:var(--serif);font-size:16px;color:var(--fg);background:none;border:0;padding:4px 0;cursor:pointer}
.info-head{display:flex;justify-content:space-between;align-items:baseline;border-bottom:1px solid var(--rule);margin:0 0 6px;padding-bottom:6px}
.info-head h2{border:0;margin:0;padding:0}
.mgrid h2{font-family:var(--serif);font-weight:400;font-size:16px}
.book .info-head h2{font-family:var(--serif);font-style:normal;font-weight:400;font-size:16px}
body.book-open .toggle{visibility:hidden}
/* desktop : « réserver un cours » + prochain cours en haut à droite du header ; « vue mosaïque » en bas à gauche du footer */
.h-cta{display:flex;align-items:baseline;gap:12px;font-size:16px;white-space:nowrap}
.h-cta a{text-decoration:underline;text-underline-offset:3px;text-decoration-thickness:1px}
/* « vue mosaïque » : en bas à gauche, par-dessus les images du fil, sur un voile clair transparent (sans flou) */
@media (min-width:861px){#viewToggle{position:fixed;left:max(16px,env(safe-area-inset-left,0px));bottom:calc(var(--fh,34px) + 12px);z-index:6;background:rgba(251,249,246,.72);padding:4px 10px}.foot{justify-content:flex-end}}
@media (min-width:861px){.info > .info-cta{display:none}.info > .info-head{display:none}.info{border-left:0}.progress{display:none}.top{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);column-gap:0}.h-cta{padding-left:17px}}
@media (max-width:860px){.h-cta{display:none}}
@media (max-width:1200px){.h-cta .nc-l{display:none}}
.h-cta{overflow:hidden}.h-cta .next-class{min-width:0;overflow:hidden;text-overflow:ellipsis}

@media (max-width:860px){
  .top{border-bottom:1px solid var(--rule);margin-bottom:12px}
  .toggle{display:none}
  .mnav{display:flex;gap:16px;flex:none}
  .top{flex-wrap:nowrap}
  .brand-line{line-height:1.25}
  .brand{font-size:16px}
  .layout{grid-template-columns:1fr}
  .feed{padding-left:0}
  .entry{padding-block:0 28px;margin-bottom:16px}
  .pics{grid-template-columns:1fr;gap:12px}
  .pic,.pic.wide{aspect-ratio:4/5;height:auto;grid-column:auto}
  .meta{grid-template-columns:1fr 1fr}
  .meta .desc{grid-column:span 2}

  /* panneau infos : plein écran, voile blanc cassé */
  .info{display:none}
  body.info-open .info{display:block;position:fixed;inset:0;z-index:30;max-height:none;overflow:auto;border:0;
    background:var(--bg);
    padding:calc(env(safe-area-inset-top,0px) + 8px) max(16px,env(safe-area-inset-right,0px)) calc(env(safe-area-inset-bottom,0px) + 40px) max(16px,env(safe-area-inset-left,0px))}
  .info-head h2{font-style:normal;font-size:16px}
  .m-close{display:inline}
  .info .lead{font-size:16px}
  .row{grid-template-columns:minmax(0,1fr) minmax(0,1.3fr)}
  .info-head + .row{grid-template-columns:1fr;gap:20px}
  .info-head + .row .contact{order:2}

  /* mosaïque : plein écran, 3 colonnes */
  body.grid-open .mgrid{display:block;position:fixed;inset:0;z-index:30;overflow:auto;background:var(--bg);
    padding:calc(env(safe-area-inset-top,0px) + 8px) max(16px,env(safe-area-inset-right,0px)) calc(env(safe-area-inset-bottom,0px) + 40px) max(16px,env(safe-area-inset-left,0px))}
  .mgrid-tiles{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;padding-top:6px}
  .mgrid-tiles button{position:relative;aspect-ratio:4/5;border:0;padding:0;overflow:hidden;cursor:pointer;background:none}
  .mgrid-tiles .slide{visibility:visible}
  body.info-open,body.grid-open{overflow:hidden}
  /* réservation sur mobile : panneau plein écran */
  .stage{display:block;overflow:visible}
  .book{display:none;transform:none;visibility:visible}
  body.book-open .feed{transform:none}
  body.book-open .book{display:block;position:fixed;inset:0;height:100vh;height:100dvh;align-self:auto;z-index:30;overflow:auto;background:var(--bg);
    padding:calc(env(safe-area-inset-top,0px) + 8px) max(16px,env(safe-area-inset-right,0px)) calc(env(safe-area-inset-bottom,0px) + 40px) max(16px,env(safe-area-inset-left,0px))}
  .book-grid{grid-template-columns:1fr;gap:32px}
  .book .info-head h2{font-style:normal;font-size:16px}
  body.book-open{overflow:hidden}
}
@media (max-width:480px){.brand small{display:none}}
/* mobile : header toujours visible, panneaux ouverts dessous */
@media (max-width:860px){
  body.info-open .top,body.grid-open .top,body.book-open .top{z-index:35}
  body.info-open .info,body.grid-open .mgrid,body.book-open .book{padding-top:calc(env(safe-area-inset-top,0px) + var(--hh,44px) + 4px)}
}
/* mobile : « réserver un cours » toujours visible, en bas de l'écran */
.ind{display:none}
@media (max-width:860px){.ind{display:flex;gap:4px;position:absolute;left:0;right:0;bottom:0;z-index:5;pointer-events:none}.ind i{flex:1;height:1px;background:rgba(251,249,246,.7)}.ind i.on{background:var(--fg)}.feed.grid .ind{display:none}}
.m-cta{display:none}
@media (max-width:860px){.m-cta{flex-wrap:nowrap;white-space:nowrap}.m-cta .nc-l{display:none}}
@media (max-width:860px){
  .m-cta{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:20;padding:10px max(16px,env(safe-area-inset-right,0px)) calc(env(safe-area-inset-bottom,0px) + 10px) max(16px,env(safe-area-inset-left,0px))}
  body{padding-bottom:calc(env(safe-area-inset-bottom,0px) + 48px)}
  body.info-open .m-cta,body.grid-open .m-cta,body.book-open .m-cta{display:none}
}
/* mobile : une seule barre « réserver », fixée en bas, aussi au-dessus du panneau infos (iOS décalait la barre collante du panneau) */
@media (max-width:860px){
  .info > .info-cta{display:none}
  body.info-open .m-cta{display:flex;z-index:40}
  body.info-open .info{padding-bottom:calc(env(safe-area-inset-bottom,0px) + 72px)}
  .m-cta{transform:translateZ(0);box-shadow:0 40px 0 var(--bg)}
}



/* mobile : la réservation monte du bas (même mouvement que sur ordinateur), la barre « réserver » reste en bas avec « (fermer) » à droite */
@media (max-width:860px){
  .book{display:block;position:fixed;left:0;right:0;top:calc(env(safe-area-inset-top,0px) + var(--hh,44px));bottom:0;height:auto;z-index:30;overflow:auto;overscroll-behavior:contain;background:var(--bg);
    padding:8px max(16px,env(safe-area-inset-right,0px)) calc(env(safe-area-inset-bottom,0px) + 72px) max(16px,env(safe-area-inset-left,0px));
    transform:translateY(102%);visibility:hidden;transition:transform .6s cubic-bezier(.65,0,.25,1),visibility 0s linear .6s}
  body.book-open .book{top:calc(env(safe-area-inset-top,0px) + var(--hh,44px));bottom:0;height:auto;padding-top:8px;padding-bottom:calc(env(safe-area-inset-bottom,0px) + 72px);transform:none;visibility:visible;transition:transform .6s cubic-bezier(.65,0,.25,1),visibility 0s}
  #bookBack{display:none !important}
  body.book-open .m-cta{display:flex;z-index:40}
  .m-cta .m-fermer{display:none}
  body.book-open .m-cta .next-class{display:none}
  body.book-open .m-cta .m-fermer{display:inline}
}
@media (prefers-reduced-motion:reduce){.book{transition:none !important}}
/* repère de défilement : un filet sous le header, au-dessus de la colonne des cours, qui se remplit jusqu'au bord à la fin */
.progress{position:absolute;bottom:-1px;left:0;width:0;height:1px;background:var(--rule);pointer-events:none}
.progress i{display:block;height:1px;width:0;background:var(--fg)}
body.book-open .progress{visibility:hidden}

/* photos avec une personne : cadrage centré sur le visage (les autres images : recadrage plein cadre, centré) */
.slide img[src$="photo-1.jpg"]{object-position:50% 38%}
.slide img[src$="photo-3.jpg"]{object-position:50% 80%}
.slide img[src$="photo-6.jpg"]{object-position:50% 6%}
.slide img[src$="photo-galets.jpg"]{object-position:50% 42%}
.slide img[src$="photo-coccinelle.jpg"]{object-position:62% 42%}
.slide img[src$="photo-groupe.jpg"]{object-position:50% 72%}
.slide img[src$="photo-plage.jpg"]{object-position:50% 48%}
.slide img[src$="photo-montagne-1.jpg"]{object-position:50% 68%}
.slide img[src$="photo-montagne-2.jpg"]{object-position:80% 78%}

/* cadre « contrepied » (3e type, validé 2026-11-27) : bande paysage, fond blanc cassé du site, petite photo 4/5 centrée sur le tiers gauche, marge haute et basse 20 % */
.pic.contre,.pic.contre .slide{background:var(--bg)}
.pic.contre[data-bg] .slide{background:transparent}
.contre-bg{position:absolute;inset:0;z-index:0;overflow:hidden}
.contre-bg img,.contre-bg video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:50% 45%;display:block;filter:var(--film-filter)}
@media (max-width:860px){.contre-bg img,.contre-bg video{object-position:50% 100%}}
.pic.contre .slide img,.pic.contre .slide video{inset:20% auto 20% 16.667%;width:auto;height:60%;aspect-ratio:4/5;transform:translateX(-50%)}
@media (max-width:860px){.pic.contre .slide img,.pic.contre .slide video{left:50%}}

/* site entièrement en minuscules (demande de Benjamin) */
html,body,button,select,option,label{text-transform:lowercase}
::placeholder{text-transform:lowercase}
/* liens légaux : dans le pied de page sur ordinateur, en bas du panneau infos sur mobile (le pied de page y est caché par la barre « réserver ») */
.foot a,.legal-m a{color:inherit;text-decoration:underline;text-underline-offset:3px;text-decoration-thickness:1px}
.legal-m{display:none;margin:24px 0 0}
@media (max-width:860px){.foot .legal{display:none}.legal-m{display:block}}
@media (min-width:861px){.foot{justify-content:space-between}}
/* ordinateur : deux parties séparées, chacune son en-tête (clara pilato à gauche, réserver à droite), pied de page commun */
@media (min-width:861px){
  .top{padding-bottom:0;align-items:stretch}
  .top .brand-line{grid-column:1;grid-row:1;margin-right:var(--gap);padding-bottom:5px;border-bottom:1px solid var(--rule)}
  .top .h-cta{grid-column:2;grid-row:1;padding-left:0;margin-left:17px;padding-bottom:5px;border-bottom:1px solid var(--rule)}
  .foot::before{content:"";position:absolute;top:0;left:max(16px,env(safe-area-inset-left,0px));right:max(var(--gap),env(safe-area-inset-right,0px));height:1px;background:var(--rule)}
  .top .h-cta a{margin-left:auto;flex-shrink:0}
  .book{display:flex;flex-direction:column;align-self:stretch}
  .book > .info-head{flex:none}
  .book-grid#bookForm{overflow-x:hidden !important;flex:none;margin:auto;box-sizing:border-box;width:min(544px,100%);height:min(624px,calc(100% - 40px));max-width:none;padding:32px;border:1px solid var(--rule);overflow:auto;align-content:start}
  #bookForm > *{grid-column:1}
  #bookForm .field input{border-bottom-color:var(--rule)}
  #bookForm .field input:focus{border-bottom-width:1px;border-bottom-color:var(--fg)}
  #bookForm .send{border-color:var(--rule)}
  body::after{content:"";position:fixed;z-index:6;left:var(--split,66.6%);width:1px;top:calc(env(safe-area-inset-top,0px) + 8px);bottom:var(--fh,34px);background:var(--rule);pointer-events:none}
}
</style>

</head>
<body>
<?php wp_body_open(); ?>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <defs>
    <symbol id="g-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5" fill="currentColor"/><g stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M12 1.5v3M12 19.5v3M1.5 12h3M19.5 12h3M4.6 4.6l2.1 2.1M17.3 17.3l2.1 2.1M4.6 19.4l2.1-2.1M17.3 6.7l2.1-2.1"/></g></symbol>
    <symbol id="g-wave" viewBox="0 0 32 12"><path d="M1 6c3.5-5 6.5-5 10 0s6.5 5 10 0 6.5-5 10 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></symbol>
    <symbol id="g-daisy" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.4"><ellipse cx="12" cy="5.5" rx="2.6" ry="4.2"/><ellipse cx="12" cy="18.5" rx="2.6" ry="4.2"/><ellipse cx="5.5" cy="12" rx="4.2" ry="2.6"/><ellipse cx="18.5" cy="12" rx="4.2" ry="2.6"/></g><circle cx="12" cy="12" r="2.4" fill="currentColor"/></symbol>
    <symbol id="g-bird" viewBox="0 0 28 12"><path d="M1 8c4-6 8-6 13 0 5-6 9-6 13 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></symbol>
    <symbol id="g-pebble" viewBox="0 0 24 16"><ellipse cx="12" cy="9" rx="10" ry="6" fill="currentColor"/></symbol>
    <symbol id="g-plus" viewBox="0 0 16 16"><circle cx="8" cy="8" r="7" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M8 4.5v7M4.5 8h7" stroke="currentColor" stroke-width="1.2"/></symbol>
    <symbol id="g-list" viewBox="0 0 16 16"><circle cx="8" cy="8" r="7" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M4.5 8h7" stroke="currentColor" stroke-width="1.2"/></symbol>

  <!-- A · symboles -->
      <symbol id="om" viewBox="0 0 389 400"><path fill="currentColor" d="M117.9 399.5C116.8 398.9 111.4 397.7 109.7 397.7C106.7 397.7 96.3 394.7 88.9 391.7C85 390.1 79.6 387.3 74.3 384.1C71.6 382.6 68.7 380.8 67.7 380.2C66.7 379.6 64.5 378.2 62.8 377.1C61.1 376.1 58.8 374.6 57.7 373.9C55.8 372.7 54.8 371.8 47.9 365.6C41.2 359.5 25.8 337.3 19.4 324.6C15.9 317.7 14.5 313.7 10.3 299.6C5.9 284.7 5.5 283.4 4.3 275.7C3.8 272.1 3.2 268.3 3 267.2C2.8 266.1 2.5 263.2 2.3 260.7C2.1 258.3 1.9 256.1 1.8 255.9C1.7 255.7 1.5 254.1 1.4 252.4C1.2 250.3 0.9 249.1 0.5 248.7C-0.1 248-0.3 222.6 0.3 222.2C0.5 222.1 1 221.1 1.4 220C3.1 215.2 5.7 219 8 229.7C11.1 244 12.3 247.4 26 278C29.6 286 37.7 299.9 41.3 304.2C42.2 305.3 43.8 307.1 44.8 308.3C46.9 310.9 53.1 316.9 56.8 320.1C72.1 333 80.9 337.4 97.5 340.5C106.3 342.1 107.5 342.3 108.9 342.3C109.7 342.3 111.4 342.5 112.7 342.7C114.5 343 115.8 342.9 118.8 342.5C120.8 342.3 124.2 341.9 126.3 341.7C148.2 339.6 164.7 329.6 175.1 312.1C178.6 306.3 181.7 292.9 181 286.8C179.6 274.7 178.1 270.9 172.1 264.6C163.5 255.6 153.6 251.9 132.7 249.7C130.7 249.5 128 249.1 126.7 248.9C125.3 248.7 120.4 248.5 115.8 248.5C111.2 248.4 107.3 248.4 107.1 248.3C105.1 248.3 103.4 244 101.8 234.8C101.6 233.1 100.9 230.3 100.4 228.6C99.8 226.9 98.8 223.5 98.1 221.2C96.1 215 93.1 204.1 90.1 192.8C88.8 188 89.4 187.2 93.5 188.6C96.1 189.5 101.6 190.5 105.8 191C107.7 191.2 110.3 191.5 111.7 191.7C113.6 192 114.8 191.9 116.8 191.5C133.5 188.5 135.2 188.1 144.7 184.7C156.7 180.5 161 177.6 165.3 171.3C169.4 165.3 170.6 161.5 170 156.8C169.3 151.7 169 150.8 167.4 148.3C166.5 146.9 165.4 145.2 165.1 144.5C161.8 138 157.3 135.5 142.3 131.8C138.9 130.9 131.2 130.7 127.6 131.3C126.6 131.5 124.6 131.8 123.1 132C116.5 132.9 99 138.8 93.5 142.1C92.2 142.8 89.3 144.5 87 145.8C84.7 147.1 79.1 150.6 74.5 153.7C63.1 161.2 64 161.3 59.2 152.8C57.9 150.6 55.3 146.1 53.3 142.7C51.3 139.3 48.6 134.6 47.3 132.2C46 129.8 44.4 127 43.8 126C41.8 122.6 37.3 113.3 37.3 112.6C37.3 108.4 72.1 88.9 86.8 84.9C92.7 83.3 96.6 82.5 102.2 81.8C108.2 81.1 116.9 80 119.7 79.6C125.7 78.7 141.2 78.9 148.7 80C156.6 81.2 173.3 89.1 178.1 94C183.7 99.6 188.6 108 191.2 116.1C192 118.7 193.2 122 193.7 123.5C194.2 125 195 127.6 195.4 129.3C195.8 131.1 196.5 134 197 135.9C200.5 148.5 200.5 155.5 197 165.5C194.7 172.1 188.3 182.7 182.9 189.2C181.5 190.8 178.6 194.3 176.5 196.8C174.4 199.4 172.3 201.8 171.8 202.2C171.3 202.6 169.5 204 167.9 205.4C166.3 206.8 163.6 208.9 161.8 210.2C156.7 213.8 156.6 214.8 161.3 216.9C162.7 217.5 165 218.6 166.5 219.3C180.1 225.9 187.5 228 192.2 226.4C204.8 222.1 213 215.3 219.5 203.3C220.6 201.4 222.2 198.6 223.2 197C225.8 192.7 228.8 186.9 230.2 183.5C232.1 178.7 238 168.5 242.2 162.7C244.6 159.3 258.6 145.5 262.8 142.3C272.8 134.7 285.8 128.4 293.6 127.3C302 126.2 309.9 126 314.3 126.9C322.5 128.5 335.8 134.9 341.5 140C352 149.2 358.8 155.9 361.5 159.7C362.6 161.2 364 163.2 364.7 164C365.4 164.8 366.5 166.5 367.3 167.8C368.1 169.1 369.4 171.1 370.2 172.2C371 173.3 372 175.1 372.4 176.2C372.8 177.3 374.2 180.5 375.5 183.3C380.5 193.8 383.5 204.5 385 216.2C385.7 221.6 386 224.5 386.3 226.5C386.5 227.6 386.8 230.6 387 233.2C387.2 235.7 387.5 238.4 387.7 239.1C387.9 239.8 388.1 242.1 388.2 244.1C388.3 246.1 388.5 248.1 388.7 248.4C389.2 249.4 389.1 258.8 388.5 259.9C388.2 260.4 388 261.4 388 262.2C388 262.9 387.8 264 387.7 264.7C387.5 265.3 387.2 268 387 270.7C385.9 287.5 381 307.4 375.2 318.6C373.8 321.3 372.9 322.6 368 329.5C358.3 343.2 338.3 357 321.3 361.8C319 362.5 316.3 363.3 315.3 363.7C309 366.1 297.1 366.9 291.5 365.2C275.7 360.4 273.4 358.8 257.7 341.8C250.3 333.6 247.2 328.4 242.2 315.2C238 304.1 237.3 300 237.3 285C237.3 268 238.2 263.7 242 262.3C243 261.9 243.9 262.9 244.4 264.9C245.8 271.8 247.9 277 251.2 281.7C252.1 283 253.6 285.6 254.5 287.3C261.3 301 285.3 307.6 309.8 302.6C320.1 300.6 326.8 296.1 340.3 282.7C351.1 271.9 359.2 255.9 361 241.7C361.2 239.9 361.7 236.7 362.1 234.5C364.6 221 362.2 197.8 357.2 187.5C348.8 169.9 341.6 165.1 324 165.3C313.7 165.4 309.5 167.5 299.4 177.5C291.5 185.3 291.4 185.5 284 197.8C283.2 199.2 281.4 202.1 280 204.3C278.6 206.4 276.9 209.3 276.2 210.5C270.5 221.4 256 237.4 248 241.5C240 245.6 235.5 246.3 217.7 246.4C202.5 246.5 203 246.3 204.8 250.8C205.3 252 206 255.3 206.5 258.8C207.2 263.3 208 267 209.8 273C211.1 277.5 212.5 283 213.1 285.2C213.6 287.4 214.5 290.6 215 292.4C219.6 307.7 218.1 322.9 210.2 341.2C209.1 343.6 207.5 347.4 206.5 349.7C205.6 352 204 355.2 202.9 356.8C197.9 365.1 195.3 368.9 193.2 371.5C185.5 380.7 184.6 381.6 177.7 385.4C163.9 393.1 160.6 394.5 152.7 395.8C150.9 396.1 148 396.7 146.2 397.1C142.4 397.9 137.2 398.6 132.9 399C131.3 399.1 129.8 399.4 129.6 399.6C129 400.2 119.1 400.1 117.9 399.5ZM252.5 116.3C251.2 116.1 248.8 115.8 247.2 115.6C234.7 114.1 214.9 105.8 199.9 95.6C197.7 94.1 187.6 84 185.1 80.8C175.6 68.6 168.1 50.6 166.3 35.7C166.1 33.9 165.8 31.6 165.7 30.5C164.8 24.3 166.5 24.8 175.5 33.6C181.3 39.4 184.5 42.9 191.8 51.3C203.4 64.8 217.7 73.5 233.5 76.5C236.6 77.1 249.1 77.2 252.5 76.7C253.6 76.5 255.6 76.2 257 76C273.1 73.7 292.8 62.9 314.6 44.3C320.7 39.2 322.7 40.1 330.2 51.8C331.5 53.9 333.7 56.5 337 59.8C349.1 72.3 348.9 76.9 336 86.5C312.6 103.9 292.9 112.5 267.4 116.3C264.6 116.7 255.9 116.7 252.5 116.3ZM239.6 65.6C239.2 65.2 238.2 63.9 237.4 62.8C236.6 61.7 234.7 59.8 232.9 58.3C227.7 54.2 224.2 50.3 215.3 39.2C214.9 38.6 213.9 37.4 213.1 36.6C208 30.8 207.9 29.3 212.7 26.1C214.7 24.7 219.5 20.3 221.5 18C225.5 13.4 228.5 10.2 233.5 5.2C238.8 0 238.8 0 242.9 0C246.1 0 247 0.1 247 0.4C247 0.7 247.4 1.2 247.9 1.7C248.4 2.1 249.9 4 251.4 5.7C252.8 7.5 255.3 10 256.8 11.3C263.1 16.8 264.4 17.9 266.1 20C267 21.1 269 22.9 270.5 23.9C279.3 30.1 279.7 32.4 273 37.6C265.4 43.5 257.9 50.3 248 60.4C241.7 66.8 241.3 67.1 239.6 65.6Z"/></symbol>
      <symbol id="lotus" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" stroke-linecap="round"><path d="M12 4.5c2.3 3 2.3 7.5 0 11.5-2.3-4-2.3-8.5 0-11.5z"/><path d="M12 16c-1-4.2-3.4-6.6-6.6-7.4.1 3.8 2.6 6.6 6.6 7.4z"/><path d="M12 16c1-4.2 3.4-6.6 6.6-7.4-.1 3.8-2.6 6.6-6.6 7.4z"/><path d="M4 16.5c2.6 1.9 13.4 1.9 16 0"/><path d="M6.5 19.5h11"/></g></symbol>
      <symbol id="soleil" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"><path d="M3 17.5h18"/><path d="M7 17.5a5 5 0 0 1 10 0"/><path d="M12 7.5v2M5.6 10.6l1.4 1.4M18.4 10.6 17 12M3.5 14.5h1.8M18.7 14.5h1.8"/><path d="M7 20.5h10"/></g></symbol>
      <symbol id="souffle" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"><path d="M3 8.5c3-2.2 5.5 2.2 8.5 0s5.5-2.2 9.5 0"/><path d="M3 12.5c3-2.2 5.5 2.2 8.5 0s5.5-2.2 9.5 0"/><path d="M3 16.5c3-2.2 5.5 2.2 8.5 0s5.5-2.2 9.5 0"/></g></symbol>
      <symbol id="galets" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3"><ellipse cx="12" cy="18" rx="7" ry="2.6"/><ellipse cx="12" cy="12.6" rx="5" ry="2.2"/><ellipse cx="12" cy="8" rx="3.2" ry="1.8"/><ellipse cx="12" cy="4.3" rx="1.6" ry="1.1"/></g></symbol>
      <symbol id="mudra" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="14" r="3"/><path d="M12 14V5.5M14.5 14.5V6.5M17 15V8.5"/><path d="M6.5 16.5c.5 2.6 2.6 4 5.5 4h2c2.2 0 3.5-1.5 3.5-3.5V15"/></g></symbol>
      <symbol id="lune" viewBox="0 0 24 24"><path d="M15.5 4.2a8 8 0 1 0 4.3 12.6A6.6 6.6 0 0 1 15.5 4.2z" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/></symbol>
  <!-- B · postures -->
      <symbol id="montagne" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="6.5" r="1.7"/><path d="M12 8.7v6.5M12 15.2l-1.2 6M12 15.2l1.2 6M12 9.6 9.4 5.6 12 2.2M12 9.6l2.6-4L12 2.2"/></g></symbol>
      <symbol id="arbre" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="6.5" r="1.7"/><path d="M12 8.7v6.5M12 15.2v6M12 15.2l3.8 2.6-3.8 1.2M12 9.6 9.4 5.6 12 2.2M12 9.6l2.6-4L12 2.2"/></g></symbol>
      <symbol id="guerrier" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5.5" r="1.7"/><path d="M12 7.7v6.3M12 14l-4.5 2.6v4.4M12 14l6 7M3.5 10h17"/></g></symbol>
      <symbol id="assis" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5.2" r="1.7"/><path d="M12 7.4v7.4M12 9.5l-3.6 5.6 2 .8M12 9.5l3.6 5.6-2 .8M5 18.5c3-2.3 11-2.3 14 0M7 18.5c2 1.4 8 1.4 10 0"/></g></symbol>
      <symbol id="chien" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l7.5-12.5L20 20"/><circle cx="7.4" cy="15.2" r="1.6"/><path d="M2.5 20h19"/></g></symbol>
      <symbol id="repos" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="4.6" cy="14.4" r="1.7"/><path d="M6.8 15h13.7M10 15l1 2.2M2.5 18.5h19"/></g></symbol>

    <symbol id="flamme" viewBox="0 0 24 24"><path d="M12 3c3.2 4 5 6.6 5 10.2a5 5 0 0 1-10 0c0-2.1 1-3.7 2.3-4.8.2 1.8 1 2.9 2.2 3.2C11 9.2 11.2 6.2 12 3z" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/></symbol>
    <symbol id="feuille" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 19C5 10.5 10.5 5 19 5c0 8.5-5.5 14-14 14z"/><path d="M5 19 14.5 9.5"/></g></symbol>
    <symbol id="spirale" viewBox="0 0 24 24"><path d="M12 12a1.5 1.5 0 0 1 1.5 1.5A3 3 0 0 1 10.5 16.5 4.5 4.5 0 0 1 6 12a6 6 0 0 1 6-6 7.5 7.5 0 0 1 7.5 7.5" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></symbol>
    <symbol id="mandala" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"><circle cx="12" cy="12" r="2.4"/><circle cx="12" cy="12" r="6"/><path d="M12 3v2.4M12 18.6V21M3 12h2.4M18.6 12H21M5.6 5.6l1.7 1.7M16.7 16.7l1.7 1.7M5.6 18.4l1.7-1.7M16.7 7.3l1.7-1.7"/></g></symbol>
  </defs>
</svg>

<header class="top wrap"><div class="progress" id="progress" aria-hidden="true"><i></i></div>
  <span class="brand-line"><a class="brand" href="#cours" aria-label="clara pilato, accueil">clara pilato<span class="brand-glyphs" aria-hidden="true"><svg viewBox="0 0 389 400" style="width:calc(var(--gh) * 0.9725)"><use href="#om" width="389" height="400"/></svg></span></a></span>
  <div class="h-cta"><span class="next-class"></span><a href="#reserver" data-book>réserver un cours</a></div>
  <nav class="mnav" aria-label="Menu"><button type="button" id="mGrid">mosaïque</button><button type="button" id="mInfo">infos</button></nav>
</header>
<div class="mgrid" id="mgrid" role="dialog" aria-modal="true" aria-label="Mosaïque">
  <div class="info-head"><h2>mosaïque</h2><button type="button" class="m-close" data-close>(fermer)</button></div>
  <div class="mgrid-tiles" id="mgridTiles"></div>
</div>

<main class="layout wrap" id="cours">
  <div class="stage">
  <section class="feed" id="feed" aria-label="Les cours">

    <article class="entry" id="soir">
      <div class="pics">
        <div class="pic wide contre sky has-photo" data-only data-pick="photo-plage.jpg" data-pick-bg="video-coucher-soleil.mp4"><span class="cap">photo · groupe, salle lumineuse</span></div>
      </div>
      <div class="meta">
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#lune"/></svg></span><div class="title">hatha du soir<em>Hyères, 18 h 30</em></div></div>
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#souffle"/></svg></span><ul class="cats"><li>tous niveaux</li><li>anti-stress</li><li>1 h 15</li></ul></div>
        <div class="desc"><span class="glyph"><svg viewBox="0 0 24 24"><use href="#lotus"/></svg></span>
          <p>Le cours pour poser la journée. On commence par respirer, on délie le dos et les épaules, on tient les postures sans forcer, et on finit allongé, le temps d'une vraie relaxation.</p>
          <p class="small">Petit groupe · tapis et briques sur place</p>
        </div>
      </div>
    </article>

    <article class="entry" id="midi">
      <div class="pics">
        <div class="pic wide sand has-photo" data-only data-pick="photo-groupe.jpg"><span class="cap">photo · mains, tapis, lumière</span></div>
      </div>
      <div class="meta">
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#souffle"/></svg></span><div class="title">pause du midi<em>12 h 15, 45 min</em></div></div>
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#souffle"/></svg></span><ul class="cats"><li>actifs</li><li>dos et nuque</li><li>sans transpirer</li></ul></div>
        <div class="desc"><span class="glyph"><svg viewBox="0 0 24 24"><use href="#lotus"/></svg></span>
          <p>Trois quarts d'heure pour relâcher ce que le bureau a serré. Des postures simples, de la respiration, et vous repartez au travail plus léger.</p>
          <p class="small">Chez un lieu partenaire ou directement dans votre entreprise</p>
        </div>
      </div>
    </article>

    <article class="entry" id="plein-air">
      <div class="pics">
        <div class="pic sea has-photo" data-only data-pick="photo-galets.jpg"><span class="cap">photo · l'Almanarre, le matin</span></div>
        <div class="pic dusk has-photo" data-only data-pick="photo-2.jpg"><span class="sun" aria-hidden="true"></span><span class="cap">photo · Giens, coucher de soleil</span></div>
      </div>
      <div class="meta">
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#soleil"/></svg></span><div class="title">yoga en plein air<em>Almanarre et Giens, de mai à septembre</em></div></div>
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#souffle"/></svg></span><ul class="cats"><li>matin ou coucher de soleil</li><li>en semaine</li><li>résidents et vacanciers</li></ul></div>
        <div class="desc"><span class="glyph"><svg viewBox="0 0 24 24"><use href="#lotus"/></svg></span>
          <p>Le sable sous le tapis, le bruit de l'eau et le ciel qui change de couleur. Une séance lente face à la mer, en petit groupe.</p>
          <p class="small">Lieu de rendez-vous précisé à l'inscription · repli en salle s'il y a du mistral</p>
        </div>
      </div>
    </article>

    <article class="entry" id="particulier">
      <div class="pics">
        <div class="pic bw2 has-photo" data-only data-pick="photo-4.jpg"><span class="cap">photo · posture n&amp;b</span></div>
        <div class="pic rosy has-photo" data-only data-pick="photo-encens.jpg"><span class="cap">photo · pieds nus</span></div>
      </div>
      <div class="meta">
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#mudra"/></svg></span><div class="title">cours particulier<em>chez vous, à Hyères et alentours</em></div></div>
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#souffle"/></svg></span><ul class="cats"><li>débutants</li><li>récupération</li><li>1 h</li></ul></div>
        <div class="desc"><span class="glyph"><svg viewBox="0 0 24 24"><use href="#lotus"/></svg></span>
          <p>Une séance construite pour vous, à votre rythme : reprendre après une pause, soulager un dos, apprendre les bases avant de rejoindre un groupe.</p>
          <p class="small">Seul·e, en couple ou entre amies</p>
        </div>
      </div>
    </article>

    <article class="entry" id="entreprises">
      <div class="pics">
        <div class="pic sky has-photo" data-only data-pick="photo-1.jpg"><span class="sun" aria-hidden="true"></span><span class="cap">photo · ciel du soir</span></div>
        <div class="pic bw has-photo" data-only data-pick="photo-5.jpg"><span class="cap">photo · posture n&amp;b</span></div>
      </div>
      <div class="meta">
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#galets"/></svg></span><div class="title">entreprises<em>sur site, à Hyères et alentours</em></div></div>
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#souffle"/></svg></span><ul class="cats"><li>séance hebdomadaire</li><li>atelier ponctuel</li><li>gestion du stress</li></ul></div>
        <div class="desc"><span class="glyph"><svg viewBox="0 0 24 24"><use href="#lotus"/></svg></span>
          <p>Une salle de réunion suffit. Clara apporte le matériel et propose une séance adaptée aux équipes : pas de tenue spéciale, pas de niveau requis.</p>
          <p class="small">Devis sur demande</p>
        </div>
      </div>
    </article>

    <article class="entry soon" id="enfants">
      <div class="pics">
        <div class="pic rosy has-photo" data-only data-pick="photo-montagne-1.jpg"><span class="sun" aria-hidden="true"></span><span class="cap">photo · enfants</span></div>
        <div class="pic sea has-photo" data-only data-pick="photo-coquillages.jpg"><span class="cap">photo · oiseaux, mer</span></div>
      </div>
      <div class="meta">
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#lotus"/></svg></span><div class="title">enfants <span class="tag">bientôt</span><em>ateliers parents-enfants</em></div></div>
        <div><span class="glyph"><svg viewBox="0 0 24 24"><use href="#souffle"/></svg></span><ul class="cats"><li>jeux et postures</li><li>respiration</li><li>associations, écoles</li></ul></div>
        <div class="desc"><span class="glyph"><svg viewBox="0 0 24 24"><use href="#lotus"/></svg></span>
          <p>Des ateliers pour bouger, respirer et se poser ensemble. Ils ouvriront après le lancement des cours adultes.</p>
          <p class="small">Laissez votre contact pour être prévenu·e</p>
        </div>
      </div>
    </article>

  </section>
  <div class="book-clip" id="bookClip">
  <section class="book" id="book" aria-label="Réservation">
    <div class="info-head"><h2>réservation</h2><button type="button" class="m-close" style="display:inline" id="bookBack">(retour)</button></div>
    <form class="book-grid" id="bookForm" novalidate>
      <div id="bkStep1">
        <span class="bk-label">choisir une date</span>
        <div class="cal-head"><button type="button" class="cal-nav" id="calPrev" aria-label="Mois précédent">‹</button><span id="calMonth"></span><button type="button" class="cal-nav" id="calNext" aria-label="Mois suivant">›</button></div>
        <div class="cal" id="cal"></div>
        <div class="slots" id="slots"><div class="none">Choisissez un jour pour voir les cours.</div></div>
      </div>
      <div id="bkStep2" hidden>
        <div class="bk-row"><span class="bk-label">votre cours</span><button type="button" class="bk-change" id="bkChange">(changer de date)</button></div>
        <p class="chosen" id="bkChosen"></p>
        <div id="bkPay" hidden><span class="bk-label">règlement</span><div class="pay-opts" id="payOpts"></div><p class="pay-hint" id="payHint" hidden></p></div>
      </div>
      <div id="bookFields" hidden>
        <div id="bkSum"><div class="bk-row"><span class="bk-label">votre cours</span><button type="button" class="bk-change" id="bkBack">(modifier le règlement)</button></div><p class="chosen" id="bkSum1"></p><p class="chosen" id="bkSum2"></p><p class="pay-hint" id="bkHint3" hidden></p></div>
        <span class="bk-label">vos coordonnées</span>
        <label class="field"><span>nom</span><input id="bkNom" name="nom" autocomplete="family-name" required></label>
        <label class="field"><span>prénom</span><input id="bkPrenom" name="prenom" autocomplete="given-name" required></label>
        <label class="field"><span>téléphone</span><input id="bkTel" name="tel" type="tel" autocomplete="tel" required></label>
        <label class="field"><span>e-mail</span><input id="bkMail" name="mail" type="email" autocomplete="email" required></label>
        <input class="hp" name="zx_cr" tabindex="-1" autocomplete="off" aria-hidden="true">
        <p class="pay-hint">vos coordonnées servent à gérer votre réservation. clara peut aussi vous écrire de temps en temps pour vous inviter à revenir aux cours ; chaque e-mail permet de ne plus en recevoir. <a href="<?php echo esc_url( home_url( '/confidentialite/' ) ); ?>">confidentialité</a></p>
        <button type="submit" class="send">réserver</button>
        <p class="recap" id="recap" aria-live="polite"></p>
      </div>
    </form>
  </section>
  </div>
  </div>

  <aside class="info" aria-label="Informations">
    <div class="info-head"><h2>informations</h2><button type="button" class="m-close" data-close>(fermer)</button></div>
    <div class="row">
      <div class="contact">06 32 58 34 25<br><a href="https://www.instagram.com/clarapilato.yoga/" target="_blank" rel="noopener">instagram</a><br><a href="mailto:contact@clarapilato-yoga.fr">e-mail</a></div>
      <div class="v lead">Clara Pilato enseigne le <i>hatha yoga</i> à Hyères : respirer, relâcher, faire confiance à son corps. Pas de posture parfaite à atteindre, juste un moment pour soi.</div>
    </div>
    <div class="row">
      <div class="k"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#lotus"/></svg>Pratique</div>
      <div class="v"><ul><li>Lente : on prend le temps d'entrer dans chaque posture et d'y rester</li><li>Précise : un placement juste, guidé pas à pas</li><li>Guidée par le souffle : la respiration donne le rythme de la séance</li></ul></div>
    </div>
    <div class="row">
      <div class="k"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#soleil"/></svg>À venir</div>
      <div class="v"><ul><li>Premiers cours en janvier 2027</li><li>Plein air à partir de mai</li></ul></div>
    </div>
    <div class="row">
      <div class="k"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#souffle"/></svg>Lieux</div>
      <div class="v"><ul><li>Studio Tempo, Hyères</li><li>Hyères</li><li>Carqueiranne</li><li>À domicile</li><li>En entreprise</li></ul></div>
    </div>
    <div class="row">
      <div class="k"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#galets"/></svg>Tarifs</div>
      <div class="v">
        <div class="price"><span>Cours collectif</span><span>22 €</span></div>
        <div class="price"><span>Carte 10 cours, valable 1 an</span><span>170 €</span></div>
        <div class="price"><span>Cours particulier</span><span>52 € / h</span></div>
        <div class="price"><span>Entreprise</span><span>sur devis</span></div>
      </div>
    </div>
    <div class="row">
      <div class="k"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#mudra"/></svg>Parcours</div>
      <div class="v">18 ans de pratique. Formée au hatha yoga avec Purnata Yoga (300 h).</div>
    </div>
    <p class="legal-m"><?php echo function_exists( 'clara_legal_links' ) ? clara_legal_links() : ''; ?></p>
    <div class="info-cta"><a href="#reserver" data-book>réserver un cours</a><span class="next-class"></span></div>
  </aside>
</main>

<div class="m-cta info-cta"><a href="#reserver" data-book>réserver un cours</a><span class="next-class"></span><button type="button" class="m-close m-fermer">(fermer)</button></div>
<button class="toggle" id="viewToggle" type="button" aria-pressed="false"><span id="viewLabel">vue mosaïque</span><svg aria-hidden="true"><use href="#g-plus"/></svg></button>
<footer class="foot wrap"><span class="legal"><?php echo function_exists( 'clara_legal_links' ) ? clara_legal_links() : ''; ?></span><span>© 2027 clara pilato. hatha yoga. hyères</span></footer>

<script>
/* Images fixes choisies par Benjamin (29/11) : une seule photo par cadre, sans tirage au hasard.
   data-pick = la photo du cadre, data-pick-bg = le fond du cadre en contrepied. */
(function(){
  var M=window.CLARA_MEDIA||'media/';
  document.querySelectorAll('.pic[data-pick]').forEach(function(p){
    p.setAttribute('data-media',M+p.getAttribute('data-pick'));
    var b=p.getAttribute('data-pick-bg'); if(b) p.setAttribute('data-bg',M+b);
  });
})();
</script>
<script>
(function(){
  var feed=document.getElementById('feed'), btn=document.getElementById('viewToggle'), lbl=document.getElementById('viewLabel'), use=btn.querySelector('use');
  function set(grid){
    feed.classList.toggle('grid',grid);
    btn.setAttribute('aria-pressed',grid);
    lbl.textContent=grid?'vue liste':'vue mosaïque';
    use.setAttribute('href',grid?'#g-list':'#g-plus');
    try{localStorage.setItem('cp-view',grid?'grid':'list')}catch(e){}
  }
  btn.addEventListener('click',function(){set(!feed.classList.contains('grid'))});
  feed.addEventListener('click',function(e){
    if(!feed.classList.contains('grid'))return;
    var art=e.target.closest('.entry'); if(!art)return;
    set(false); art.scrollIntoView({block:'start'}); window.scrollBy(0,-48);
  });
  try{ if(localStorage.getItem('cp-view')==='grid') set(true);}catch(e){}

  /* Galerie : chaque image reçoit 3 vues (provisoires, à remplacer par les photos de Clara) */
  var looks=['sky','dusk','sea','bw','bw2','sand','rosy'];
  var extraCaps={sky:'ciel du soir',dusk:'lumière dorée',sea:'mer',bw:'posture n&b',bw2:'posture n&b',sand:'sable, tapis',rosy:'détail, couleur'};
  var galleries=[];
  var IMAGES_FIXES=true; /* images fixes (Benjamin, 27/11) : false pour rétablir le défilement */
  document.querySelectorAll('.feed .pic').forEach(function(pic){
    var first=looks.filter(function(l){return pic.classList.contains(l)})[0]||'sand';
    pic.classList.remove(first);
    var s0=document.createElement('div'); s0.className='slide on '+first;
    while(pic.firstChild) s0.appendChild(pic.firstChild);
    pic.appendChild(s0);
    var i0=looks.indexOf(first);
    /* data-media="photo.jpg, video.mp4, ..." : une vue par fichier (.mp4/.webm = vidéo muette en boucle), "-" = vue provisoire */
    var media=(pic.getAttribute('data-media')||'-, -').split(',').map(function(x){return x.trim()}).filter(Boolean);
    media.forEach(function(src,k){
      var s=document.createElement('div');
      if(src==='-'){
        var l=looks[(i0+3+2*k)%looks.length];
        s.className='slide '+l; s.innerHTML='<span class="cap">photo · '+extraCaps[l]+'</span>';
      }else if(/\.(mp4|webm|mov)$/i.test(src)){
        s.className='slide';
        var v=document.createElement('video');
        v.src=src; v.muted=true; v.setAttribute('muted',''); v.loop=true; v.playsInline=true; v.setAttribute('playsinline',''); v.preload='metadata';
        s.appendChild(v);
      }else{
        s.className='slide';
        var im=document.createElement('img'); im.src=src; im.alt=''; im.loading='lazy'; s.appendChild(im);
      }
      pic.appendChild(s);
    });
    if(pic.hasAttribute('data-only')) s0.remove();
    var g={pic:pic,slides:[].slice.call(pic.querySelectorAll('.slide')),i:0};
    var count=document.createElement('span'); count.className='count'; pic.appendChild(count); g.count=count;
    var z=document.createElement('div'); z.className='zones';
    z.innerHTML='<button type="button" class="zone prev" aria-label="Image précédente"></button><button type="button" class="zone open" aria-label="Afficher la photo en grand"></button><button type="button" class="zone next" aria-label="Image suivante"></button>';
    pic.appendChild(z);
    z.querySelector('.prev').addEventListener('click',function(e){e.stopPropagation();go(g,-1)});
    z.querySelector('.next').addEventListener('click',function(e){e.stopPropagation();go(g,1)});
    z.querySelector('.open').addEventListener('click',function(e){e.stopPropagation();openLb(g)});
    /* images fixes (Benjamin, 27/11) : plus d'indice de défilement ni de glissement au doigt ; mettre IMAGES_FIXES à false pour les rétablir */
    if(!IMAGES_FIXES&&g.slides.length>1){
      var ind=document.createElement('div'); ind.className='ind'; ind.setAttribute('aria-hidden','true');
      g.slides.forEach(function(){ind.appendChild(document.createElement('i'))});
      pic.appendChild(ind); g.ind=ind;
      var tx=null,ty=0;
      pic.addEventListener('touchstart',function(e){tx=e.touches[0].clientX;ty=e.touches[0].clientY},{passive:true});
      pic.addEventListener('touchend',function(e){if(tx===null)return;var dx=e.changedTouches[0].clientX-tx,dy=e.changedTouches[0].clientY-ty;tx=null;
        if(Math.abs(dx)>40&&Math.abs(dx)>Math.abs(dy)*1.5){go(g,dx<0?1:-1);g.swiped=Date.now()}},{passive:true});
      pic.addEventListener('click',function(e){if(g.swiped&&Date.now()-g.swiped<400){e.stopPropagation();e.preventDefault()}},true);
    }
    galleries.push(g); show(g);
  });
  /* Module film : marque automatiquement chaque vue qui contient une photo ou une vidéo */
  function filmify(root){
    (root||document).querySelectorAll('.slide').forEach(function(sl){
      if(sl.querySelector('img,video')){sl.classList.add('film'); if(sl.querySelector('video'))sl.classList.add('film-video');}
    });
  }
  filmify();
  /* contrepied : arrière-plan fixe (vidéo ou photo) sous la petite image */
  document.querySelectorAll('.pic.contre[data-bg]').forEach(function(pic){
    var src=pic.getAttribute('data-bg'), bg=document.createElement('div'); bg.className='contre-bg'; bg.setAttribute('aria-hidden','true');
    var m;
    if(/\.(mp4|webm|mov)$/i.test(src)){m=document.createElement('video');m.muted=true;m.setAttribute('muted','');m.loop=true;m.autoplay=true;m.playsInline=true;m.setAttribute('playsinline','');m.preload='auto';m.src=src;}
    else{m=document.createElement('img');m.alt='';m.src=src;}
    bg.appendChild(m); pic.insertBefore(bg,pic.firstChild);
    if(m.play){var pp=m.play(); if(pp&&pp.catch)pp.catch(function(){});}
  });
  function show(g){
    g.slides.forEach(function(s,k){
      s.classList.toggle('on',k===g.i);
      var v=s.querySelector('video'); if(!v)return;
      if(k===g.i){var p=v.play(); if(p&&p.catch)p.catch(function(){});} else v.pause();
    });
    g.count.textContent=(g.i+1)+' / '+g.slides.length;
    if(g.ind)[].forEach.call(g.ind.children,function(t,k){t.classList.toggle('on',k===g.i)});
  }
  function go(g,d){if(IMAGES_FIXES)return; g.i=(g.i+d+g.slides.length)%g.slides.length; show(g); if(lb.g===g) renderLb();}

  /* Affichage en grand */
  var lb={el:null,g:null,last:null};
  function openLb(g){
    lb.g=g; lb.last=document.activeElement;
    var el=document.createElement('div'); el.className='lb'; el.setAttribute('role','dialog'); el.setAttribute('aria-modal','true'); el.setAttribute('aria-label','Photo en grand');
    el.innerHTML='<div class="lb-stage pic"></div>';
    el.addEventListener('click',function(e){if(e.target===el)closeLb()});
    document.body.appendChild(el); lb.el=el; document.body.style.overflow='hidden';
    renderLb(); el.querySelector('.zone.open').focus();
  }
  function renderLb(){
    if(!lb.el)return;
    var g=lb.g, stage=lb.el.querySelector('.lb-stage');
    stage.innerHTML=''; var clone=g.slides[g.i].cloneNode(true); stage.appendChild(clone);
    var cv=clone.querySelector('video'); if(cv){cv.muted=true; var pp=cv.play(); if(pp&&pp.catch)pp.catch(function(){});}
    var z=document.createElement('div'); z.className='zones';
    z.innerHTML='<button type="button" class="zone prev" aria-label="Image précédente"></button><button type="button" class="zone open" aria-label="Fermer"></button><button type="button" class="zone next" aria-label="Image suivante"></button>';
    z.querySelector('.prev').addEventListener('click',function(){go(g,-1)});
    z.querySelector('.next').addEventListener('click',function(){go(g,1)});
    z.querySelector('.open').addEventListener('click',closeLb);
    stage.appendChild(z);
  }
  function closeLb(){
    if(!lb.el)return; lb.el.remove(); lb.el=null; lb.g=null; document.body.style.overflow='';
    if(lb.last&&lb.last.focus) lb.last.focus();
  }
  document.addEventListener('keydown',function(e){
    if(!lb.el)return;
    if(e.key==='Escape')closeLb();
    else if(e.key==='ArrowLeft')go(lb.g,-1);
    else if(e.key==='ArrowRight')go(lb.g,1);
  });

  /* Mobile : panneaux infos et mosaïque en plein écran */
  var body=document.body, tiles=document.getElementById('mgridTiles');
  function closeAll(){body.classList.remove('info-open','grid-open')}
  document.getElementById('mInfo').addEventListener('click',function(){closeAll();body.classList.add('info-open')});
  document.getElementById('mGrid').addEventListener('click',function(){closeAll();body.classList.add('grid-open')});
  document.querySelectorAll('[data-close]').forEach(function(b){b.addEventListener('click',closeAll)});
  (function(){var t=document.querySelector('.top');function hh(){document.documentElement.style.setProperty('--hh',t.offsetHeight+'px')}hh();window.addEventListener('resize',hh);if(document.fonts&&document.fonts.ready)document.fonts.ready.then(hh)})();
  (function(){var i=document.querySelector('.info');var ft=document.querySelector('.foot');function sp(){var r=document.documentElement.style;if(i)r.setProperty('--split',Math.round(i.getBoundingClientRect().left)+'px');if(ft)r.setProperty('--fh',ft.offsetHeight+'px')}sp();window.addEventListener('resize',sp);window.addEventListener('load',sp);if(document.fonts&&document.fonts.ready)document.fonts.ready.then(sp)})();
  /* ordinateur : les deux moitiés défilent séparément (Benjamin, 29/11). La molette ou le trackpad fait défiler le fil des cours
     quand la souris est à gauche, et seulement le panneau d'informations quand elle est à droite (jamais la page entière). */
  (function(){var i=document.querySelector('.info'),mq=window.matchMedia('(min-width:861px)');if(!i)return;
    document.addEventListener('wheel',function(e){
      if(!mq.matches||e.ctrlKey||Math.abs(e.deltaX)>Math.abs(e.deltaY))return;
      var t=e.target;if(!t.closest||!t.closest('.layout,.top')||t.closest('.book-clip'))return;
      if(e.clientX<i.getBoundingClientRect().left)return;
      e.preventDefault();var d=e.deltaY*(e.deltaMode===1?16:e.deltaMode===2?i.clientHeight:1);i.scrollTop+=d;
    },{passive:false});
    i.style.overscrollBehavior='contain';
  })();
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!lb.el)closeAll()});
  galleries.forEach(function(g){
    g.slides.forEach(function(s,k){
      if(k>0||s.querySelector('video'))return;
      var t=document.createElement('button'); t.type='button'; t.setAttribute('aria-label','Voir ce cours');
      var c=s.cloneNode(true); c.classList.add('on'); t.appendChild(c);
      t.addEventListener('click',function(){
        closeAll(); g.i=k; show(g);
        var art=g.pic.closest('.entry'); var y=g.pic.getBoundingClientRect().top+window.scrollY-60; window.scrollTo(0,y);
      });
      tiles.appendChild(t);
    });
  });

  /* Réservation */
  var MOIS=['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
  var JOURS=['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
  /* Créneaux : lus dans l'agenda via l'extension WordPress (window.CLARA_RESA.api) ;
     sans extension (maquette), planning d'exemple ci-dessous. Lieu 'tempo' = cours au studio tempo, affiché sans réservation. */
  var API=(window.CLARA_RESA&&window.CLARA_RESA.api)||null, TEMPO_URL='#';
  var PLANNING={1:[['19 h','hatha','','tempo']],2:[['18 h 30','hatha du soir']],3:[['12 h 15','pause du midi']],4:[['18 h 30','hatha du soir']],5:[['9 h 30','hatha','','tempo']],6:[['9 h 30','plein air','mai']]};
  var BYDAY={}, START, cur, selDay=null, selSlot=null, loaded=false, REG=null, mode='';
  var calEl=document.getElementById('cal'), slotsEl=document.getElementById('slots'), recap=document.getElementById('recap');
  function key(d){return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2)}
  function demo(){
    var d=new Date(2027,0,4), end=new Date(2027,11,31);
    for(;d<=end;d=new Date(d.getFullYear(),d.getMonth(),d.getDate()+1)){
      (PLANNING[d.getDay()]||[]).forEach(function(s){
        if(s[2]&&!(d.getMonth()>=4&&d.getMonth()<=8))return;
        (BYDAY[key(d)]=BYDAY[key(d)]||[]).push({id:'demo-'+key(d)+s[0],heure:s[0],titre:s[1],tempo:s[3]==='tempo',restantes:s[3]==='tempo'?null:8,ferme:false});
      });
    }
    REG={unite:'22 €',carte:{prix:'170 €',nb:10,duree:'1 an'},ma_carte:true}; START=new Date(2027,0,4); cur=new Date(2027,0,1); loaded=true;
  }
  function load(cb){
    if(loaded)return cb();
    if(!API){demo();return cb()}
    slotsEl.innerHTML='<div class="none">Chargement du planning…</div>';
    fetch(API+'/creneaux',{headers:{'Accept':'application/json'}}).then(function(r){return r.json()}).then(function(j){
      if(!j.creneaux)throw 0;
      TEMPO_URL=j.tempo_url||'#'; REG=j.reglement||null;
      j.creneaux.forEach(function(c){(BYDAY[c.date]=BYDAY[c.date]||[]).push(c)});
      var t=new Date(); START=new Date(t.getFullYear(),t.getMonth(),t.getDate());
      var first=j.creneaux[0]?new Date(j.creneaux[0].date+'T00:00'):START;
      cur=new Date(first.getFullYear(),first.getMonth(),1); loaded=true; cb();
    }).catch(function(){slotsEl.innerHTML='<div class="none">Le planning est momentanément indisponible. Appelez clara au 06 32 58 34 25.</div>'});
  }
  function slotsFor(d){return BYDAY[key(d)]||[]}
  function bookable(s){return !s.tempo&&!s.ferme&&s.restantes!==0}
  function ownIdx(d){return slotsFor(d).map(function(s,k){return bookable(s)?k:-1}).filter(function(k){return k>-1})}
  function renderCal(){
    document.getElementById('calMonth').textContent=MOIS[cur.getMonth()]+' '+cur.getFullYear();
    document.getElementById('calPrev').disabled=cur<=new Date(START.getFullYear(),START.getMonth(),1);
    var h=''; ['lu','ma','me','je','ve','sa','di'].forEach(function(x){h+='<div class="dow">'+x+'</div>'});
    var first=(new Date(cur.getFullYear(),cur.getMonth(),1).getDay()+6)%7, n=new Date(cur.getFullYear(),cur.getMonth()+1,0).getDate();
    for(var i=0;i<first;i++)h+='<div></div>';
    for(var d=1;d<=n;d++){
      var dt=new Date(cur.getFullYear(),cur.getMonth(),d), ok=dt>=START&&slotsFor(dt).length;
      var sel=selDay&&dt.getTime()===selDay.getTime();
      h+='<button type="button" data-d="'+d+'"'+(ok?'':' disabled')+(sel?' class="sel" aria-pressed="true"':'')+' aria-label="'+JOURS[dt.getDay()]+' '+d+' '+MOIS[dt.getMonth()]+'">'+d+'</button>';
    }
    calEl.innerHTML=h;
  }
  function esc(t){return String(t).replace(/[<>&"]/g,function(c){return {'<':'&lt;','>':'&gt;','&':'&amp;','"':'&quot;'}[c]})}
  function renderSlots(){
    if(!selDay){slotsEl.innerHTML='<div class="none">Choisissez un jour pour voir les cours.</div>';return}
    slotsEl.innerHTML=slotsFor(selDay).map(function(s,k){
      if(s.tempo)return '<a class="tempo" href="'+esc(TEMPO_URL)+'" target="_blank" rel="noopener"><span>'+esc(s.titre)+' · studio tempo<small>réservation sur le site du studio ›</small></span><span>'+esc(s.heure)+'</span></a>';
      var note=s.ferme?' · réservations fermées':s.restantes===0?' · complet':(s.restantes!=null&&s.restantes<=3?' · '+s.restantes+(s.restantes>1?' places':' place'):'');
      return '<button type="button" data-k="'+k+'"'+(bookable(s)?'':' disabled')+(selSlot===k?' class="sel"':'')+'><span>'+esc(s.titre)+note+'</span><span>'+esc(s.heure)+'</span></button>'}).join('');
  }
  function renderRecap(){
    if(!selDay||selSlot===null){recap.textContent='';return}
    var s=slotsFor(selDay)[selSlot];
    recap.textContent=s.titre+', '+JOURS[selDay.getDay()]+' '+selDay.getDate()+' '+MOIS[selDay.getMonth()]+' à '+s.heure+'.';
  }
  /* étape 2 : une fois le cours choisi, le calendrier s'efface et on choisit le règlement */
  var step1=document.getElementById('bkStep1'), step2=document.getElementById('bkStep2'), payOpts=document.getElementById('payOpts'), payHint=document.getElementById('payHint'), sendBtn=document.querySelector('#bookForm .send');
  function online(){return mode==='unite'||mode==='carte'}
  function opts(){var o=[]; if(!REG)return o;
    if(REG.unite)o.push(['unite','ce cours, payé en ligne',REG.unite]);
    if(REG.carte)o.push(['carte','carte '+REG.carte.nb+' cours, valable '+REG.carte.duree,REG.carte.prix]);
    if(REG.ma_carte)o.push(['ma_carte','j\'ai déjà une carte','']);
    if(o.length)o.push(['place','sur place, le jour du cours',REG.unite||'']);
    return o}
  function renderPay(){
    var o=opts(); document.getElementById('bkPay').hidden=!o.length;
    if(!o.length)mode='place';
    payOpts.innerHTML=o.map(function(x){var on=x[0]===mode;return '<button type="button" data-m="'+x[0]+'" aria-pressed="'+on+'"'+(on?' class="sel"':'')+'><span>'+esc(x[1])+'</span><span>'+esc(x[2])+'</span></button>'}).join('');
    payHint.textContent=mode==='carte'?'la carte est liée à votre adresse e-mail : pour les cours suivants, choisissez «\u00a0j\'ai déjà une carte\u00a0».':mode==='ma_carte'?'indiquez l\'adresse e-mail utilisée pour la carte : un cours y sera décompté.':'';
    payHint.hidden=true;
    sendBtn.textContent=online()?'réserver et payer':'réserver';
  }
  /* une seule étape visible à la fois : 1 la date, 2 le règlement, 3 les coordonnées */
  var fields=document.getElementById('bookFields'), stepNow=1;
  function chosenTxt(){var s=slotsFor(selDay)[selSlot]; return s.titre+', '+JOURS[selDay.getDay()]+' '+selDay.getDate()+' '+MOIS[selDay.getMonth()]+' à '+s.heure+'.'}
  function showStep(n){
    if(n===true)n=2; if(n===false)n=1;
    if(n===2&&!opts().length){mode='place';n=3}
    var was=stepNow, els=[null,step1,step2,fields], prevEl=els[was];
    stepNow=n; step1.hidden=n!==1; step2.hidden=n!==2; fields.hidden=n!==3; recap.textContent='';
    if(prevEl&&was!==n)slideStep(prevEl,els[n],n>was);
    if(n===2){document.getElementById('bkChosen').textContent=chosenTxt(); renderPay();}
    if(n===3){
      var o=opts().filter(function(x){return x[0]===mode})[0];
      document.getElementById('bkSum1').textContent=chosenTxt();
      document.getElementById('bkSum2').textContent=o?'règlement : '+o[1]+(o[2]?' ('+o[2]+')':'')+'.':'';
      var h3=document.getElementById('bkHint3'); h3.textContent=payHint.textContent; h3.hidden=!h3.textContent;
      sendBtn.textContent=online()?'réserver et payer':'réserver';
      document.getElementById('bkBack').textContent=opts().length?'(modifier le règlement)':'(changer de date)';
    }
    var bk=document.getElementById('book'); if(bk&&bk.scrollTop)bk.scrollTop=0;
  }
  // passage d'une étape à l'autre : même glissement horizontal que l'ouverture de la réservation sur ordinateur (tous supports)
  var SLIDE_EASE='cubic-bezier(.65,0,.25,1)', SLIDE_MS=600;
  function slideOk(){return !window.matchMedia('(prefers-reduced-motion:reduce)').matches&&document.body.animate}
  function slideIn(el,fwd){if(!slideOk()||!el)return;el.animate([{transform:'translateX('+(fwd?'calc(100% + 40px)':'calc(-100% - 40px)')+')'},{transform:'none'}],{duration:SLIDE_MS,easing:SLIDE_EASE})}
  function slideStep(out,inn,fwd){
    if(!slideOk()||!out||!inn)return;
    var f=document.getElementById('bookForm');
    [].forEach.call(f.querySelectorAll('.sliding-out'),function(x){x.getAnimations().forEach(function(a){a.finish()})});
    out.hidden=false; out.classList.add('sliding-out'); out.style.gridArea=inn.style.gridArea='1/1';
    var a=out.animate([{transform:'none'},{transform:'translateX('+(fwd?'calc(-100% - 40px)':'calc(100% + 40px)')+')'}],{duration:SLIDE_MS,easing:SLIDE_EASE});
    slideIn(inn,fwd);
    a.onfinish=a.oncancel=function(){out.classList.remove('sliding-out'); out.style.gridArea=inn.style.gridArea=''; if(stepNow!==[0,1,2,3][[null,step1,step2,fields].indexOf(out)])out.hidden=true;};
  }
  payOpts.addEventListener('click',function(e){var b=e.target.closest('button'); if(!b)return; mode=b.dataset.m; renderPay(); showStep(3);});
  document.getElementById('bkChange').addEventListener('click',function(){selSlot=null; renderSlots(); renderRecap(); showStep(1);});
  document.getElementById('bkBack').addEventListener('click',function(){showStep(opts().length?2:1); if(stepNow===1){selSlot=null; renderSlots();}});
  calEl.addEventListener('click',function(e){
    var b=e.target.closest('button'); if(!b||b.disabled)return;
    selDay=new Date(cur.getFullYear(),cur.getMonth(),+b.dataset.d); var o=ownIdx(selDay); selSlot=o.length===1?o[0]:null;
    renderCal(); renderSlots(); renderRecap(); if(selSlot!==null)showStep(true);
  });
  slotsEl.addEventListener('click',function(e){var b=e.target.closest('button'); if(!b||b.disabled)return; selSlot=+b.dataset.k; renderSlots(); renderRecap(); showStep(true);});
  document.getElementById('calPrev').addEventListener('click',function(){cur=new Date(cur.getFullYear(),cur.getMonth()-1,1);renderCal()});
  document.getElementById('calNext').addEventListener('click',function(){cur=new Date(cur.getFullYear(),cur.getMonth()+1,1);renderCal()});
  var sending=false;
  document.getElementById('bookForm').addEventListener('submit',function(e){
    e.preventDefault(); if(sending)return;
    var form=e.target, miss=[].slice.call(form.querySelectorAll('.field input')).filter(function(i){return !i.checkValidity()});
    if(!selDay||selSlot===null){recap.textContent='Choisissez d\'abord une date et un cours.';return}
    if(miss.length){recap.textContent='Il manque : '+miss.map(function(i){return i.closest('.field').querySelector('span').textContent}).join(', ')+'.';miss[0].focus();return}
    var s=slotsFor(selDay)[selSlot];
    function done(msg,ag,pay){var h='';if(pay&&/^https:\/\//.test(pay.url||''))h+='<p class="done pay-first"><a class="send" href="'+esc(pay.url)+'">payer le cours en ligne · '+esc(pay.prix||'')+'</a><span>ou régler sur place, le jour du cours.</span></p>';h+='<p class="done">'+esc(msg)+'</p>';var l=[];if(ag&&/^https:\/\//.test(ag.ics||''))l.push('<a href="'+esc(ag.ics)+'">iphone, mac, outlook</a>');if(ag&&/^https:\/\//.test(ag.google||''))l.push('<a href="'+esc(ag.google)+'" target="_blank" rel="noopener">google agenda</a>');if(l.length)h+='<p class="done agenda">ajouter à mon agenda : '+l.join(' · ')+'</p>';document.getElementById('bookForm').innerHTML='<div>'+h+'</div>';slideIn(document.getElementById('bookForm').firstChild,true)}
    if(!API){if(online()){done('votre place est gardée. sur le site, on passe ici sur la page de paiement sécurisée stripe ('+(mode==='carte'?REG.carte.prix:REG.unite)+').');return} if(mode==='ma_carte'){done('merci pour votre réservation, réglée avec votre carte (il vous reste 7 cours). un mail de confirmation vous a été envoyé.',{ics:'https://www.clarapilato-yoga.fr/',google:'https://calendar.google.com/calendar/'});return} done('merci pour votre réservation, un mail de confirmation vous a été envoyé.',{ics:'https://www.clarapilato-yoga.fr/',google:'https://calendar.google.com/calendar/'},{url:'https://checkout.stripe.com/',prix:'22 €'});return}
    sending=true; recap.textContent='Envoi…';
    fetch(API+'/reserver',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({creneau:s.id,nom:form.nom.value,prenom:form.prenom.value,telephone:form.tel.value,email:form.mail.value,zx_ok:'1',reglement:mode||'place'})})
      .then(function(r){return r.json()}).then(function(j){sending=false; if(j.ok){if(online()&&j.paiement&&j.paiement.maintenant&&/^https?:\/\//.test(j.paiement.url||'')){sending=true; recap.textContent='Votre place est gardée. Ouverture de la page de paiement…'; location.href=j.paiement.url; return} done(j.message,j.agenda,j.paiement); loaded=false; BYDAY={};} else recap.textContent=j.message||'La réservation n\'a pas abouti.'})
      .catch(function(){sending=false; recap.textContent='La réservation n\'a pas abouti. Réessayez ou appelez clara au 06 32 58 34 25.'});
  });
  load(function(){renderCal(); renderSlots();});

  var bookTimer;
  function placeBook(){
    var b=document.getElementById('bookClip');
    if(!window.matchMedia('(min-width:861px)').matches){b.style.left=b.style.top=b.style.width=b.style.bottom='';return}
    var st=document.querySelector('.stage').getBoundingClientRect();
    b.style.left=st.left+'px'; b.style.width=st.width+'px';
    b.style.top=document.querySelector('.top').getBoundingClientRect().height+'px';
    b.style.bottom=document.querySelector('.foot').getBoundingClientRect().height+'px';
  }
  window.addEventListener('resize',placeBook);
  function openBook(){
    if(body.classList.contains('book-open'))return;
    closeAll(); clearTimeout(bookTimer); placeBook();
    body.classList.add('book-open');
    if(location.hash!=='#reserver')history.replaceState(null,'','#reserver');
  }
  function closeBook(){
    if(!body.classList.contains('book-open'))return;
    clearTimeout(bookTimer);
    var feedEl=document.getElementById('feed'), bookEl=document.getElementById('book');
    var mobile=window.matchMedia('(max-width:860px)').matches;
    body.classList.remove('book-done');
    if(!mobile){
      /* même sens qu'à l'ouverture : le module part à droite, les photos arrivent par la gauche */
      feedEl.style.transition='none'; feedEl.style.transform='translateX(-102%)'; void feedEl.offsetWidth; feedEl.style.transition='';
      body.classList.add('book-leaving'); bookEl.style.transform='translateX(102%)';
    }
    body.classList.remove('book-open');
    requestAnimationFrame(function(){ feedEl.style.transform=''; });
    bookTimer=setTimeout(function(){
      bookEl.style.transition='none'; bookEl.style.transform=''; body.classList.remove('book-leaving'); void bookEl.offsetWidth; bookEl.style.transition='';
    },650);
    if(location.hash==='#reserver')history.replaceState(null,'',location.pathname+location.search);
  }
  document.querySelectorAll('[data-book]').forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();body.classList.contains('book-open')?closeBook():openBook()})});
  document.getElementById('bookBack').addEventListener('click',closeBook);
  document.querySelectorAll('.m-fermer').forEach(function(b){b.addEventListener('click',closeBook)});
  window.addEventListener('hashchange',function(){location.hash==='#reserver'?openBook():closeBook()});
  if(location.hash==='#reserver')openBook();

})();
</script>

<script>
/* repère de défilement : le filet se remplit à l'encre selon la progression de la page */
(function(){
  var bar=document.getElementById('progress'), fill=bar.firstChild, feed=document.getElementById('feed'), top=bar.parentNode;
  function update(){
    var max=document.documentElement.scrollHeight-window.innerHeight;
    var r=max>0?Math.min(1,Math.max(0,window.scrollY/max)):1;
    fill.style.width=(r*100)+'%';
  }
  function place(){
    var tr=top.getBoundingClientRect(), fr=feed.getBoundingClientRect();
    var mobile=window.matchMedia('(max-width: 860px)').matches;
    bar.style.left=(mobile?0:fr.left-tr.left+6)+'px';
    bar.style.width=(mobile?tr.width:fr.width-12)+'px';
    update();
  }
  window.addEventListener('scroll',update,{passive:true});
  window.addEventListener('resize',place);
  window.addEventListener('load',place); place();
})();
</script>

<script>
/* à côté de « réserver un cours » : le prochain cours réservable, lu dans le planning ; rien s'il n'y en a pas */
(function(){
  var J=['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'],M=['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
  function show(date,heure){var d=new Date(date+'T00:00');var t=J[d.getDay()]+' '+d.getDate()+' '+M[d.getMonth()]+', '+heure;
    document.querySelectorAll('.next-class').forEach(function(e){e.innerHTML='<span class="nc-l">prochain cours : </span>';e.appendChild(document.createTextNode(t))})}
  var API=window.CLARA_RESA&&window.CLARA_RESA.api;
  if(API){fetch(API+'/creneaux',{headers:{'Accept':'application/json'}}).then(function(r){return r.json()}).then(function(j){
    var c=(j.creneaux||[]).filter(function(c){return !c.tempo&&!c.ferme&&c.restantes!==0})[0]; if(c)show(c.date,c.heure)}).catch(function(){});return}
  show('2027-01-05','18 h 30'); /* maquette : premier cours d'exemple */
})();
</script>
<script>
/* retour de la page de paiement Stripe : petit message sous le header */
(function(){
  var m=/[?&]paiement=([a-z]+)/.exec(location.search); if(!m)return;
  var T={merci:'merci, votre paiement est bien reçu. à bientôt.',carte:'merci, votre carte de cours est active. un e-mail récapitulatif vous a été envoyé.',deja:'ce cours est déjà réglé, merci.',annule:'le paiement n\'a pas abouti. votre place reste gardée : vous pouvez réessayer depuis l\'e-mail de confirmation, ou régler sur place.',indisponible:'le paiement en ligne n\'est pas disponible pour le moment. vous pourrez régler sur place.',introuvable:'réservation introuvable. pour toute question, appelez le 06 32 58 34 25.'};
  if(!T[m[1]])return;
  var p=document.createElement('p'); p.className='pay-note'; p.setAttribute('role','status');
  var t=document.createElement('span'); t.textContent=T[m[1]]; var b=document.createElement('button'); b.type='button'; b.textContent='(fermer)';
  b.addEventListener('click',function(){p.remove()}); p.appendChild(t); p.appendChild(b); document.body.appendChild(p);
  try{history.replaceState(null,'',location.pathname+location.hash)}catch(e){}
})();
</script>

<?php wp_footer(); ?>
</body>
</html>
