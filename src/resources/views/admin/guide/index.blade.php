<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>প্রোডাকশন ট্রেস গাইড</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap">

<style>
  /* ============ Tokens ============ */
  :root {
    --ink: #17222c;
    --ink-soft: #46545f;
    --paper: #edf0e9;      /* greige — unbleached fabric */
    --surface: #ffffff;
    --surface-2: #f7f8f4;
    --line: #d7dccf;
    --line-soft: #e4e7dd;

    --indigo: #2a4b7c;     /* spool-thread blue */
    --indigo-ink: #1c355c;
    --indigo-tint: #e7ecf4;

    --amber: #c97a2b;      /* bobbin-thread amber */
    --amber-tint: #f7ead9;

    --ok: #2e7d5b;
    --ok-tint: #e2f0e8;
    --alert: #b3402f;
    --alert-tint: #f7e5e1;
    --hold: #b8842a;
    --hold-tint: #f6ecd8;

    --shadow: 0 1px 2px rgba(23,34,44,.06), 0 8px 24px -12px rgba(23,34,44,.18);
    --radius: 10px;
  }

  @media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]) {
      --ink: #e9ede8; --ink-soft: #aab4ab; --paper: #12181c; --surface: #1a2126; --surface-2: #1f2731;
      --line: #2c3841; --line-soft: #263038;
      --indigo: #7ea3dc; --indigo-ink: #cddcf3; --indigo-tint: #1e2c40;
      --amber: #e0a75e; --amber-tint: #3a2c18;
      --ok: #6fbf98; --ok-tint: #17301f; --alert: #e07b68; --alert-tint: #3a1c17; --hold: #e0b269; --hold-tint: #362b14;
      --shadow: 0 1px 2px rgba(0,0,0,.4), 0 8px 24px -12px rgba(0,0,0,.5);
    }
  }
  :root[data-theme="dark"] {
    --ink: #e9ede8; --ink-soft: #aab4ab; --paper: #12181c; --surface: #1a2126; --surface-2: #1f2731;
    --line: #2c3841; --line-soft: #263038;
    --indigo: #7ea3dc; --indigo-ink: #cddcf3; --indigo-tint: #1e2c40;
    --amber: #e0a75e; --amber-tint: #3a2c18;
    --ok: #6fbf98; --ok-tint: #17301f; --alert: #e07b68; --alert-tint: #3a1c17; --hold: #e0b269; --hold-tint: #362b14;
    --shadow: 0 1px 2px rgba(0,0,0,.4), 0 8px 24px -12px rgba(0,0,0,.5);
  }

  * { box-sizing: border-box; }
  html { -webkit-text-size-adjust: 100%; }
  body {
    margin: 0; background: var(--paper); color: var(--ink);
    font-family: "Hind Siliguri", "Noto Sans Bengali", system-ui, sans-serif;
    font-size: 16.5px; line-height: 1.75; -webkit-font-smoothing: antialiased;
  }
  h1, h2, h3, h4 { font-family: "Anek Bangla", "Hind Siliguri", sans-serif; text-wrap: balance; margin: 0; color: var(--ink); }
  code, .mono, .num { font-family: "IBM Plex Mono", ui-monospace, monospace; }
  a { color: var(--indigo); }
  ::selection { background: var(--amber-tint); }
  :focus-visible { outline: 2px solid var(--indigo); outline-offset: 2px; }

  .skip-link { position: absolute; left: -999px; top: 0; }
  .skip-link:focus { left: 8px; top: 8px; z-index: 999; background: var(--surface); padding: 8px 12px; border-radius: 6px; }

  .back-bar {
    display: flex; align-items: center; gap: 8px;
    padding: 10px 20px; border-bottom: 1px solid var(--line);
    background: var(--surface); font-size: 13.5px;
  }
  .back-bar a { color: var(--ink-soft); text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
  .back-bar a:hover { color: var(--indigo); }

  .shell { display: grid; grid-template-columns: 272px minmax(0,1fr); max-width: 1320px; margin: 0 auto; }
  @media (max-width: 980px) { .shell { grid-template-columns: 1fr; } }

  .rail {
    position: sticky; top: 41px; align-self: start; height: calc(100vh - 41px); overflow-y: auto;
    padding: 28px 18px 28px 28px; border-right: 1px solid var(--line); scrollbar-width: thin;
  }
  @media (max-width: 980px) {
    .rail { position: static; height: auto; border-right: none; border-bottom: 1px solid var(--line); padding: 20px; }
  }
  .rail-brand { display: flex; align-items: center; gap: 10px; margin-bottom: 22px; }
  .rail-mark {
    width: 34px; height: 34px; border-radius: 8px; background: var(--indigo); color: #fff;
    display: grid; place-items: center; font-family: "IBM Plex Mono"; font-weight: 600; font-size: 13px; flex: none;
  }
  .rail-brand strong { font-family: "Anek Bangla"; font-size: 15.5px; display: block; line-height: 1.25; }
  .rail-brand span { font-size: 11.5px; color: var(--ink-soft); font-family: "IBM Plex Mono"; letter-spacing: .03em; }

  .rail nav { display: flex; flex-direction: column; gap: 1px; }
  .rail-group { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: var(--ink-soft); margin: 16px 0 6px; font-family: "IBM Plex Mono"; }
  .rail nav a { display: flex; align-items: baseline; gap: 9px; padding: 6px 10px; border-radius: 7px; color: var(--ink-soft); text-decoration: none; font-size: 14px; }
  .rail nav a:hover { background: var(--surface-2); color: var(--ink); }
  .rail nav a .n { font-family: "IBM Plex Mono"; font-size: 11px; color: var(--amber); flex: none; width: 18px; }

  main { padding: 40px clamp(20px, 4vw, 56px) 100px; min-width: 0; }
  .intro { max-width: 780px; margin-bottom: 40px; }
  .eyebrow {
    display: inline-flex; align-items: center; gap: 8px; font-family: "IBM Plex Mono"; font-size: 12px; letter-spacing: .06em;
    color: var(--indigo); text-transform: uppercase; background: var(--indigo-tint); padding: 4px 10px; border-radius: 999px; margin-bottom: 14px;
  }
  .intro h1 { font-size: clamp(28px, 3.6vw, 40px); font-weight: 800; line-height: 1.2; }
  .intro p.lead { color: var(--ink-soft); font-size: 17.5px; margin-top: 14px; max-width: 62ch; }

  .spec-card { margin-top: 28px; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
  .spec-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; padding: 16px 20px; border-bottom: 1px solid var(--line-soft); background: var(--surface-2); }
  .spec-head h2 { font-size: 15px; font-weight: 700; }
  .spec-head .tag { font-family: "IBM Plex Mono"; font-size: 12px; color: var(--ink-soft); }
  .spec-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px,1fr)); gap: 0; }
  .spec-cell { padding: 16px 20px; border-right: 1px solid var(--line-soft); border-bottom: 1px solid var(--line-soft); }
  .spec-cell:last-child { border-right: none; }
  .spec-cell .k { font-size: 11.5px; text-transform: uppercase; letter-spacing: .06em; color: var(--ink-soft); font-family: "IBM Plex Mono"; margin-bottom: 5px; }
  .spec-cell .v { font-weight: 600; font-size: 15.5px; }
  .spec-cell .v small { display: block; font-weight: 400; color: var(--ink-soft); font-size: 12.5px; margin-top: 2px; }

  .po-table { width: 100%; border-collapse: collapse; font-size: 14px; }
  .po-table th, .po-table td { padding: 10px 20px; text-align: left; border-bottom: 1px solid var(--line-soft); }
  .po-table th { font-family: "IBM Plex Mono"; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--ink-soft); font-weight: 500; }
  .po-table td.num, .po-table th.num { font-family: "IBM Plex Mono"; font-variant-numeric: tabular-nums; }
  .swatch { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 7px; vertical-align: -1px; border: 1px solid rgba(0,0,0,.15); }

  .pipeline { margin: 44px 0 8px; }
  .pipeline h2 { font-size: 13px; }
  .pipeline-scroll { overflow-x: auto; padding-bottom: 6px; margin-top: 14px; }
  .pipeline-track { display: flex; gap: 0; min-width: max-content; }
  .pipe-node { display: flex; flex-direction: column; gap: 4px; padding: 10px 16px 10px 0; position: relative; min-width: 108px; }
  .pipe-node::after { content: ""; position: absolute; right: 0; top: 19px; width: 16px; height: 1px; background: var(--line); }
  .pipe-node:last-child::after { display: none; }
  .pipe-node .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--indigo); }
  .pipe-node .lbl { font-size: 12.5px; font-weight: 600; }
  .pipe-node .sub { font-size: 11px; color: var(--ink-soft); font-family: "IBM Plex Mono"; }

  section.mod { max-width: 820px; padding-top: 56px; margin-top: 8px; border-top: 1px solid var(--line-soft); scroll-margin-top: 20px; }
  section.mod:first-of-type { border-top: none; }
  .mod-eyebrow { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
  .mod-num { font-family: "IBM Plex Mono"; font-size: 12.5px; color: var(--amber); font-weight: 600; }
  .mod-tag { font-family: "IBM Plex Mono"; font-size: 11px; color: var(--ink-soft); background: var(--surface-2); border: 1px solid var(--line-soft); padding: 2px 8px; border-radius: 999px; }
  .mod h2 { font-size: 23px; font-weight: 700; }
  .mod .goal { color: var(--ink-soft); margin-top: 10px; font-size: 15.5px; max-width: 66ch; }

  .steps { list-style: none; margin: 22px 0 0; padding: 0; counter-reset: step; }
  .steps li { counter-increment: step; display: grid; grid-template-columns: 30px 1fr; gap: 12px; padding: 11px 0; border-bottom: 1px dashed var(--line); }
  .steps li:last-child { border-bottom: none; }
  .steps li::before {
    content: counter(step); font-family: "IBM Plex Mono"; font-size: 12.5px; font-weight: 600;
    color: var(--indigo-ink); background: var(--indigo-tint); width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center;
  }
  .steps li .step-body b { font-weight: 600; }
  .steps li .step-body .where { display: block; font-size: 12.5px; color: var(--ink-soft); font-family: "IBM Plex Mono"; margin-top: 3px; }

  .example {
    margin-top: 20px; background: var(--surface); border: 1px solid var(--line); border-left: 3px solid var(--amber);
    border-radius: 0 var(--radius) var(--radius) 0; padding: 14px 18px; box-shadow: var(--shadow);
  }
  .example .lbl { font-family: "IBM Plex Mono"; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: var(--amber); margin-bottom: 6px; }
  .example p { margin: 0; font-size: 14.5px; }
  .example p + p { margin-top: 8px; }

  .note { margin-top: 16px; padding: 12px 16px; border-radius: var(--radius); font-size: 14px; display: flex; gap: 10px; align-items: flex-start; }
  .note .ic { flex: none; width: 18px; height: 18px; border-radius: 5px; margin-top: 1px; }
  .note.gate { background: var(--alert-tint); }
  .note.gate .ic { background: var(--alert); }
  .note.info { background: var(--indigo-tint); }
  .note.info .ic { background: var(--indigo); }
  .note.tip { background: var(--ok-tint); }
  .note.tip .ic { background: var(--ok); }

  .pill { display: inline-flex; align-items: center; gap: 6px; font-family: "IBM Plex Mono"; font-size: 12px; padding: 3px 10px; border-radius: 999px; font-weight: 500; }
  .pill.ok { background: var(--ok-tint); color: var(--ok); }
  .pill.alert { background: var(--alert-tint); color: var(--alert); }
  .pill.hold { background: var(--hold-tint); color: var(--hold); }
  .pill.info { background: var(--indigo-tint); color: var(--indigo-ink); }

  .outcome-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(220px,1fr)); gap: 12px; margin-top: 20px; }
  .outcome-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 14px 16px; box-shadow: var(--shadow); }
  .outcome-card .po { font-family: "IBM Plex Mono"; font-size: 12px; color: var(--ink-soft); margin-bottom: 8px; }
  .outcome-card .desc { font-size: 13.5px; color: var(--ink-soft); margin-top: 8px; }

  .table-wrap { overflow-x: auto; }
  footer.end { max-width: 820px; margin-top: 70px; padding-top: 26px; border-top: 1px solid var(--line-soft); color: var(--ink-soft); font-size: 13.5px; }

  @media print { .rail, .back-bar { display: none; } .shell { grid-template-columns: 1fr; } }
</style>
</head>
<body>

<a class="skip-link" href="#m1">মূল কনটেন্টে যান</a>
<div class="back-bar">
  <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('tracing.scan.index') }}">← ড্যাশবোর্ডে ফিরুন</a>
</div>

<div class="shell">
  <aside class="rail" aria-label="মডিউল তালিকা">
    <div class="rail-brand">
      <div class="rail-mark">PT</div>
      <div><strong>প্রোডাকশন ট্রেস</strong><span>ইউজার গাইড</span></div>
    </div>
    <nav>
      <div class="rail-group">শুরু করার আগে</div>
      <a href="#order"><span class="n">—</span> উদাহরণ অর্ডার</a>
      <a href="#login"><span class="n">00</span> লগইন ও মেনু</a>

      <div class="rail-group">প্ল্যান ও ব্যারকোড</div>
      <a href="#m1"><span class="n">01</span> প্রোডাকশন প্ল্যান</a>
      <a href="#m2"><span class="n">02</span> কনফার্ম ও লেবেল</a>

      <div class="rail-group">ফেব্রিক ও কাটিং</div>
      <a href="#m3"><span class="n">03</span> ফেব্রিক রিসিভ ও QC</a>
      <a href="#m4"><span class="n">04</span> কাটিং ও বান্ডলিং</a>
      <a href="#m5"><span class="n">05</span> বান্ডল QC ও রিপ্লেসমেন্ট</a>

      <div class="rail-group">পার্ট প্রসেস</div>
      <a href="#m6"><span class="n">06</span> এমব্রয়ডারি ও প্রিন্ট</a>

      <div class="rail-group">সোয়িং</div>
      <a href="#m7"><span class="n">07</span> সোয়িং ইনপুট/আউটপুট</a>
      <a href="#m8"><span class="n">08</span> সোয়িং QC ও DHU</a>

      <div class="rail-group">ফিনিশিং ও QC</div>
      <a href="#m9"><span class="n">09</span> ফিনিশিং</a>
      <a href="#m10"><span class="n">10</span> ইন্টারনাল ফাইনাল QC</a>
      <a href="#m11"><span class="n">11</span> বায়ার ইন্সপেকশন</a>

      <div class="rail-group">প্যাকিং ও শিপমেন্ট</div>
      <a href="#m12"><span class="n">12</span> প্যাকিং ও কার্টন</a>
      <a href="#m13"><span class="n">13</span> FG রিসিভ ও শিপমেন্ট</a>

      <div class="rail-group">ট্র্যাকিং ও রিপোর্ট</div>
      <a href="#m14"><span class="n">14</span> ইউনিভার্সাল স্ক্যান</a>
      <a href="#m15"><span class="n">15</span> রিপোর্ট ও ড্যাশবোর্ড</a>
    </nav>
  </aside>

  <main>
    <div class="intro">
      <span class="eyebrow">গার্মেন্টস প্রোডাকশন ট্রেসেবিলিটি সিস্টেম</span>
      <h1>ফেব্রিক থেকে শিপমেন্ট — পুরো প্রোডাকশন ফ্লো এক জায়গায়</h1>
      <p class="lead">এই গাইডে সিস্টেমের প্রতিটা মডিউল একটা বাস্তব অর্ডারের উদাহরণ দিয়ে ধাপে ধাপে দেখানো হয়েছে — কোথায় ক্লিক করবেন, কী স্ক্যান করবেন, আর রিজেকশন/শর্টেজ হলে সিস্টেম কীভাবে সামলায়।</p>
    </div>

    <div class="spec-card" id="order">
      <div class="spec-head">
        <h2>উদাহরণ অর্ডার — এই গাইড জুড়ে এই একই অর্ডার ব্যবহার হয়েছে</h2>
        <span class="tag">PLAN PP-26-00009</span>
      </div>
      <div class="spec-grid">
        <div class="spec-cell"><div class="k">স্টাইল</div><div class="v">Executive Formal Shirt <small>স্টাইল নং FS-2026-EX1</small></div></div>
        <div class="spec-cell"><div class="k">মোট অর্ডার</div><div class="v">২,০০০ পিস <small>৩টা কালার × ৫টা সাইজ</small></div></div>
        <div class="spec-cell"><div class="k">সাইজ রেঞ্জ</div><div class="v">S · M · L · XL · XXL <small>Shirt Size Range গ্রুপ</small></div></div>
        <div class="spec-cell"><div class="k">পার্ট-লেভেল ওয়ার্ক</div><div class="v">এমব্রয়ডারি + প্রিন্ট <small>ফ্রন্টে এমব্রয়ডারি, ব্যাকে প্রিন্ট</small></div></div>
      </div>
      <div class="table-wrap">
        <table class="po-table">
          <thead><tr><th>PO নম্বর</th><th>কালার</th><th class="num">অর্ডার কোয়ান্টিটি</th><th>শেষ অবস্থা</th></tr></thead>
          <tbody>
            <tr><td class="mono">SHIRT-PO-500001</td><td><span class="swatch" style="background:#1b1b1b"></span>Black</td><td class="num">৭০০</td><td><span class="pill ok">শিপড হয়েছে</span></td></tr>
            <tr><td class="mono">SHIRT-PO-500002</td><td><span class="swatch" style="background:#f2f2f2"></span>White</td><td class="num">৬৫০</td><td><span class="pill hold">শর্ট-ক্লোজড</span></td></tr>
            <tr><td class="mono">SHIRT-PO-500003</td><td><span class="swatch" style="background:#1f3a63"></span>Navy Blue</td><td class="num">৬৫০</td><td><span class="pill info">প্যাকড, শিপমেন্টের অপেক্ষায়</span></td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="pipeline">
      <h2 class="eyebrow" style="background:none;padding:0;color:var(--ink-soft)">পুরো পাইপলাইন — এক নজরে</h2>
      <div class="pipeline-scroll">
        <div class="pipeline-track">
          <div class="pipe-node"><span class="dot"></span><span class="lbl">প্ল্যান</span><span class="sub">01</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">ফেব্রিক QC</span><span class="sub">03</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">কাটিং</span><span class="sub">04</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">বান্ডল QC</span><span class="sub">05</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">এমব্রয়ডারি/প্রিন্ট</span><span class="sub">06</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">সোয়িং</span><span class="sub">07</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">সোয়িং QC</span><span class="sub">08</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">ফিনিশিং</span><span class="sub">09</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">ইন্টারনাল QC</span><span class="sub">10</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">বায়ার QC</span><span class="sub">11</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">প্যাকিং</span><span class="sub">12</span></div>
          <div class="pipe-node"><span class="dot"></span><span class="lbl">শিপমেন্ট</span><span class="sub">13</span></div>
        </div>
      </div>
    </div>

    <section class="mod" id="login">
      <div class="mod-eyebrow"><span class="mod-num">00</span><span class="mod-tag">শুরু</span></div>
      <h2>লগইন ও মেনু চেনা</h2>
      <p class="goal">সিস্টেমে ঢোকার পর বাম পাশের মেনুতে <b>Production Trace</b> গ্রুপের নিচে সব মডিউল সাজানো আছে — মাস্টার ডেটা থেকে শুরু করে রিপোর্ট পর্যন্ত, ঠিক প্রোডাকশন ফ্লোর যে ক্রমে চলে সেই ক্রমেই।</p>
      <ol class="steps">
        <li><div class="step-body">আপনার ইউজারনেম/পাসওয়ার্ড দিয়ে লগইন করুন। <span class="where">লগইন পেজ</span></div></li>
        <li><div class="step-body">বাম সাইডবারে <b>Production Trace</b> গ্রুপ খুঁজুন — এর নিচে Masters, Production Plan, Fabric, Cutting, Sewing, Finishing, Packing, FG Store & Dispatch, Reports & Dashboards সাব-গ্রুপ আছে। <span class="where">সাইডবার</span></div></li>
        <li><div class="step-body">যে ধাপে কাজ করছেন সেই সাব-গ্রুপে ক্লিক করলে তার নিচের স্ক্রিনগুলো দেখা যাবে। এই গাইডও একই ক্রমে সাজানো।</div></li>
      </ol>
      <div class="note info"><span class="ic"></span><div>আপনার ইউজারের যদি কোনো মেনু আইটেম না দেখায়, সেটার জন্য আপনার রোলে পারমিশন দেওয়া নেই — অ্যাডমিনকে বলুন Roles Setup থেকে সেই পারমিশন চালু করে দিতে।</div></div>
    </section>

    <section class="mod" id="m1">
      <div class="mod-eyebrow"><span class="mod-num">01</span><span class="mod-tag">Production Plan</span></div>
      <h2>প্রোডাকশন প্ল্যান তৈরি</h2>
      <p class="goal">এখানেই অর্ডার শুরু হয় — বায়ার, স্টাইল, সাইজ গ্রুপ বেছে নিয়ে প্রতিটা PO/কালারের সাইজ-ওয়াইজ কোয়ান্টিটি লিখবেন। এই একটা স্ক্রিন থেকেই পরে ২,০০০টা আলাদা গার্মেন্ট পিস বারকোড তৈরি হবে।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Production Trace → Production Plan → New Plan</b>-এ যান।</div></li>
        <li><div class="step-body">উপরে Buyer, Product, Season, Size Group, Up Date সিলেক্ট করুন। <span class="where">প্ল্যান হেডার</span></div></li>
        <li><div class="step-body">একটা Style ব্লক যোগ করুন — স্টাইল নাম/নম্বর লিখুন।</div></li>
        <li><div class="step-body">সেই স্টাইলের নিচে প্রতিটা PO/কালারের জন্য একটা করে সারি (row) যোগ করুন — PO নম্বর, কালার, ফেব্রিক কোড, সাইজ-ওয়াইজ কোয়ান্টিটি বসান।</div></li>
        <li><div class="step-body">সেলাই/ফিনিশিং/শিপমেন্টের প্ল্যান তারিখগুলো (date chain) পূরণ করুন — এগুলো পরে ডিলে রিপোর্টে কাজে লাগবে।</div></li>
        <li><div class="step-body"><b>Save</b> করুন — প্ল্যান তখনো <span class="pill info">Draft</span> অবস্থায় থাকে, এখনো কোনো বারকোড তৈরি হয়নি।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>একটাই স্টাইল ব্লক — <b>Executive Formal Shirt</b> — যার নিচে ৩টা সারি: <span class="mono">SHIRT-PO-500001</span> (Black, ৭০০), <span class="mono">SHIRT-PO-500002</span> (White, ৬৫০), <span class="mono">SHIRT-PO-500003</span> (Navy Blue, ৬৫০)। প্রতিটা সারিতে S/M/L/XL/XXL — ৫টা সাইজ কলাম পূরণ হয়েছে।</p>
        <p>বড় অর্ডার হাতে না লিখে <b>Import Plan</b> স্ক্রিন থেকে Excel/CSV আপলোড করেও একই ডেটা এক ধাপে বসানো যায় — কলামের নাম গাইড হিসেবে সেই পেজেই দেখানো থাকে।</p>
      </div>
    </section>

    <section class="mod" id="m2">
      <div class="mod-eyebrow"><span class="mod-num">02</span><span class="mod-tag">Confirm & Barcode</span></div>
      <h2>প্ল্যান কনফার্ম ও পিস লেবেল প্রিন্ট</h2>
      <p class="goal">Confirm করার সাথে সাথেই সিস্টেম প্রতিটা সাইজের জন্য আলাদা আলাদা <b>গার্মেন্ট ইউনিট</b> রেকর্ড আর একটা করে ইউনিক বারকোড তৈরি করে দেয় — অর্ডারে যত পিস, ততগুলো বারকোড।</p>
      <ol class="steps">
        <li><div class="step-body">প্ল্যান খুলে <b>Confirm</b> বাটনে ক্লিক করুন।</div></li>
        <li><div class="step-body">স্ট্যাটাস <span class="pill info">Draft</span> থেকে <span class="pill ok">Confirmed</span> হয়ে যাবে; প্রতিটা PO-সাইজের জন্য প্রয়োজনীয় পিস কাউন্ট তৈরি হয়ে যাবে ব্যাকগ্রাউন্ডে।</div></li>
        <li><div class="step-body"><b>Labels</b> ট্যাব থেকে যেকোনো একটা সাইজ-লাইন বেছে গার্মেন্ট পিস লেবেল (Code128 বারকোড) PDF হিসেবে প্রিন্ট করা যায়।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>Confirm করার পর ৭০০ + ৬৫০ + ৬৫০ = <b>২,০০০টা</b> গার্মেন্ট ইউনিট রেকর্ড তৈরি হয়, প্রতিটার নিজস্ব বারকোড কোড।</p>
      </div>
      <div class="note gate"><span class="ic"></span><div>একবার Confirm হয়ে গেলে কোয়ান্টিটি কমালে সেই পিসগুলো শুধু তখনই মুছে যায় যদি সেগুলো এখনো কোনো ধাপে ব্যবহার না হয়ে থাকে — নাহলে সিস্টেম আটকে দেয়, যাতে কাজ চলা পিস হারিয়ে না যায়।</div></div>
    </section>

    <section class="mod" id="m3">
      <div class="mod-eyebrow"><span class="mod-num">03</span><span class="mod-tag">Fabric</span></div>
      <h2>ফেব্রিক রিসিভ, ৪-পয়েন্ট QC ও ইস্যু</h2>
      <p class="goal">ফেব্রিক গোডাউনে ঢোকার পর প্রতিটা রোল আলাদা বারকোড পায়, ৪-পয়েন্ট সিস্টেমে QC হয়, আর শুধু <b>পাস</b> করা রোলই কাটিং-এ ইস্যু করা যায়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Fabric → Fabric Receipts → New Receipt</b>-এ চালান নম্বর, সাপ্লায়ার, রোল-ওয়াইজ কোয়ান্টিটি বসান — প্রতিটা রোলের নিজস্ব বারকোড ইস্যু হবে।</div></li>
        <li><div class="step-body"><b>Fabric QC (4-Point)</b>-এ প্রতিটা রোলের জন্য ইন্সপেকশন খুলুন — ডিফেক্ট পয়েন্ট বসালে সিস্টেম নিজেই পয়েন্ট/১০০ বর্গ-গজ ক্যালকুলেট করে Pass/Hold/Reject বলে দেয়।</div></li>
        <li><div class="step-body"><b>Issue to Cutting</b>-এ শুধু Pass করা রোলগুলো দেখাবে — সেগুলো বেছে নির্দিষ্ট PO-তে ইস্যু করুন।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>প্রতিটা PO-এর জন্য ৪টা করে রোল রিসিভ হয়েছিল — ৩টা ইন্সপেকশনে <span class="pill ok">Pass</span>, একটা <span class="pill alert">Reject</span> (শেড ভ্যারিয়েশন + শ্রিংকেজ ফেল)। রিজেক্ট হওয়া রোলের বারকোড অটোমেটিক নিষ্ক্রিয় হয়ে যায়, তাই ভুলে সেটা স্ক্যান করে কাটিং-এ চলে যাওয়ার সুযোগ নেই।</p>
      </div>
    </section>

    <section class="mod" id="m4">
      <div class="mod-eyebrow"><span class="mod-num">04</span><span class="mod-tag">Cutting</span></div>
      <h2>কাটিং এন্ট্রি ও বান্ডল তৈরি</h2>
      <p class="goal">প্রতিটা PO-এর জন্য কাটিং এন্ট্রি করলে সিস্টেম নিজেই হিসেব করে দেখায় কোন পার্ট/সাইজে কতটুকু কাটা দরকার — আর "Generate Bundles" চাপলে বান্ডল ও তার লেবেল অটোমেটিক তৈরি হয়ে যায়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Cutting → New Cutting</b>-এ PO সিলেক্ট করুন, ইস্যু করা ফেব্রিক বেছে নিন।</div></li>
        <li><div class="step-body">প্রতিটা পার্ট + সাইজের জন্য কাট কোয়ান্টিটি বসান — সিস্টেম প্রয়োজনীয় কোয়ান্টিটির সাথে তুলনা করে দেখায়।</div></li>
        <li><div class="step-body">প্রয়োজনের চেয়ে বেশি কাটলে (ওভার-কাট), নির্দিষ্ট সহনসীমার (৩%) বেশি হলে অতিরিক্ত <b>Approve</b> পারমিশন লাগবে।</div></li>
        <li><div class="step-body">কাটিং সেভ হলে <b>Generate Bundles</b>-এ ক্লিক করুন — বান্ডল সাইজ (যেমন ৫০ পিস) দিলে সিস্টেম নিজেই বান্ডলে ভাগ করে প্রতিটার বারকোড লেবেল বানিয়ে দেয়।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>শার্টের বাস্তবসম্মত সবগুলো পার্ট কাটা হয়েছে — <b>Front, Back, Sleeve Left, Sleeve Right, Collar, Collar Band, Cuff (২ পিস/গার্মেন্ট), Pocket</b> — মোট ৮টা পার্ট, প্রতিটা ৫ সাইজে, ৩টা PO জুড়ে (মোট ১২০টা কাটিং আইটেম)। এর মধ্যে শুধু Front-এ এমব্রয়ডারি আর Back-এ প্রিন্ট হবে। ১০০-পিস বান্ডল সাইজে মোট <b>২৫৫টা বান্ডল</b> তৈরি হয়েছে। PO-1-এর Front/S সাইজে ইচ্ছাকৃতভাবে একটু ওভার-কাট করা হয়েছিল, যেটা Approve পারমিশন দিয়ে অনুমোদন করা হয়।</p>
      </div>
    </section>

    <section class="mod" id="m5">
      <div class="mod-eyebrow"><span class="mod-num">05</span><span class="mod-tag">Bundle QC</span></div>
      <h2>বান্ডল QC স্ক্যান ও রিপ্লেসমেন্ট কাটিং</h2>
      <p class="goal">প্রতিটা বান্ডল স্ক্যান করে পাস/রিজেক্ট কোয়ান্টিটি বসাতে হয়। বান্ডল পুরোপুরি সম্পূর্ণ না হলে সেটা পরের ধাপে যেতে পারে না — শর্টেজ হলে সিস্টেম নিজেই রিপ্লেসমেন্ট কাটিং রিকোয়েস্ট তুলে দেয়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Cutting → Bundle QC (Scan)</b>-এ বান্ডলের বারকোড স্ক্যান করুন।</div></li>
        <li><div class="step-body">পাস কোয়ান্টিটি ও রিজেক্ট কোয়ান্টিটি (ডিফেক্ট টাইপসহ) বসিয়ে সেভ করুন।</div></li>
        <li><div class="step-body">পুরো বান্ডল কভার হয়ে গেলে স্ট্যাটাস <span class="pill ok">Complete</span> হয়ে যায়। কম হলে <span class="pill alert">Incomplete</span> দেখাবে আর শর্টেজ কোয়ান্টিটি লাল ব্যানারে দেখাবে।</div></li>
        <li><div class="step-body">শর্টেজ হলে <b>Replacement Cutting</b> স্ক্রিনে সেই রিকোয়েস্ট অটোমেটিক চলে আসে — কাটিং বিভাগ শর্টেজ যতটুকু, ততটুকু নতুন করে কেটে "Record Cut" করলে সেটা আবার বান্ডল QC-তে ফিরিয়ে স্ক্যান করে বান্ডল কমপ্লিট করা যায়।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>প্রতি ৮টা বান্ডলের একটাতে ইচ্ছাকৃতভাবে শর্টেজ রাখা হয়েছিল — মোট <b>৫১টা রিপ্লেসমেন্ট কাটিং রিকোয়েস্ট</b> উঠেছিল (কিছু পরে এমব্রয়ডারি/প্রিন্ট রিজেক্ট থেকেও তৈরি হয়েছে), সবগুলোই কাটিং সম্পন্ন করে বান্ডল আবার কমপ্লিট করা হয়েছে।</p>
      </div>
      <div class="note gate"><span class="ic"></span><div>ইনকমপ্লিট বান্ডল স্ক্যান করে এমব্রয়ডারি/প্রিন্ট/সোয়িং-এ ইস্যু করার চেষ্টা করলে সিস্টেম সরাসরি আটকে দেবে, ঠিক কতটুকু শর্টেজ আছে সেটা দেখিয়ে।</div></div>
    </section>

    <section class="mod" id="m6">
      <div class="mod-eyebrow"><span class="mod-num">06</span><span class="mod-tag">Embroidery & Print</span></div>
      <h2>এমব্রয়ডারি (ফ্রন্ট) ও প্রিন্ট (ব্যাক)</h2>
      <p class="goal">স্টাইল সেটআপের সময় যেই পার্টে এমব্রয়ডারি/প্রিন্ট দরকার সেটা ফ্ল্যাগ করা থাকে — শুধু সেই পার্টের বান্ডলই এই ধাপে স্ক্যান করা যায়, বাকিগুলো সরাসরি সোয়িং-এ চলে যায়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Embroidery & Print → Process Jobs → New Job</b>-এ প্রসেস টাইপ (Embroidery/Print), ভেন্ডর, PO সিলেক্ট করে জব খুলুন।</div></li>
        <li><div class="step-body">জব-এর ভেতরে বান্ডল বারকোড স্ক্যান করে ইস্যু করুন — যে পার্ট ফ্ল্যাগড না, সেটা স্ক্যান করলে "এই পার্টে এই প্রসেস দরকার নেই" বলে সিস্টেম আটকে দেবে।</div></li>
        <li><div class="step-body">কাজ শেষে ভেন্ডর থেকে ফেরত এলে প্রতিটা বান্ডল <b>Receive</b> করুন (loss/reject-সহ)।</div></li>
        <li><div class="step-body">রিসিভড বান্ডলের QC করুন — রিজেক্ট হলে বান্ডল আবার শর্টেজে পড়ে যায় ও রিপ্লেসমেন্ট কাটিং রিকোয়েস্ট ওঠে (ধাপ ০৫-এর মতোই)।</div></li>
        <li><div class="step-body">সব বান্ডল হিসাব মিললে জব <b>Close</b> করুন।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>প্রতিটা PO-এর জন্য ২টা করে জব — একটা <b>Front</b> বান্ডলগুলোর এমব্রয়ডারি (বাম বুকের লোগো), একটা <b>Back</b> বান্ডলগুলোর প্রিন্ট। প্রতিটা জবের প্রথম বান্ডলে একটা করে QC রিজেক্ট রাখা হয়েছিল, যেটা রিপ্লেসমেন্ট কাটিং দিয়ে পূরণ করা হয়েছে।</p>
      </div>
    </section>

    <section class="mod" id="m7">
      <div class="mod-eyebrow"><span class="mod-num">07</span><span class="mod-tag">Sewing</span></div>
      <h2>সোয়িং ইনপুট ও আউটপুট স্ক্যান</h2>
      <p class="goal">প্রতিটা সোয়িং স্টেশন একটা নির্দিষ্ট লাইনে বসানো থাকে। অপারেটর কার্ড স্ক্যান করলে সিস্টেম নিজেই বুঝে নেয় কোন অপারেটর কোন লাইনে কাজ করছে, আর পিস স্ক্যান হলে সেই তথ্য পিসের সাথে সেভ হয়ে যায়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Sewing → Bundle Input Scan</b>-এ লাইন বেছে নিয়ে, যে বান্ডলগুলো লাইনে দেওয়া হচ্ছে সেগুলো স্ক্যান করুন — শুধু কমপ্লিট বান্ডলই (এমব্রয়ডারি/প্রিন্ট শেষ হওয়া) নেওয়া যাবে।</div></li>
        <li><div class="step-body"><b>Piece Output Scan</b>-এ অপারেটর কার্ড স্ক্যান করুন — অপারেটর সেই দিনের জন্য লাইনে অটো-অ্যাসাইন হয়ে যায়।</div></li>
        <li><div class="step-body">সেলাই শেষ হওয়া প্রতিটা গার্মেন্ট পিসের বারকোড স্ক্যান করুন — লাইন, অপারেটর, সময় পিসের সাথে রেকর্ড হয়ে যায় আর একই পিস দ্বিতীয়বার স্ক্যান করলে আটকে দেয়।</div></li>
        <li><div class="step-body"><b>Target vs Output Board</b>-এ ঘণ্টা-ওয়ারি টার্গেট বনাম প্রকৃত আউটপুট লাইভ দেখা যায়।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>৪টা ডেমো লাইনে ২০০০ পিসের মধ্যে প্রায় ৯০০ পিস সোয়িং-এ ছাড়া হয়েছে, আর প্রতিটা পরের ধাপ আগের ধাপের প্রায় ৮০-৮৫% নিয়ে এগিয়েছে — ফলে এই মুহূর্তে পিসগুলো Created, Sewing, Sewing QC, Finishing, Finishing QC আর Packed — সবক'টা ধাপেই কিছু কিছু আটকে আছে, ঠিক যেমন একটা বড় অর্ডার সত্যিকারের ফ্লোরে যেকোনো মুহূর্তে দেখতে হয়।</p>
      </div>
    </section>

    <section class="mod" id="m8">
      <div class="mod-eyebrow"><span class="mod-num">08</span><span class="mod-tag">Sewing QC</span></div>
      <h2>সোয়িং QC (ইনলাইন + এন্ডলাইন) ও DHU</h2>
      <p class="goal">প্রতিটা সেলাই-করা পিস QC পাস না করলে ফিনিশিং-এ যেতে পারে না। রিওয়ার্কে পাঠানো পিস ফেরত না আসা পর্যন্ত সিস্টেম সেটাকে সামনে এগোতে দেয় না।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Sewing QC → Endline Scan</b>-এ পিস স্ক্যান করে Pass/Rework/Reject বেছে ডিফেক্ট (থাকলে) বসান।</div></li>
        <li><div class="step-body">Rework দেওয়া পিস ফেরত এলে আবার স্ক্যান করে <b>Pass (returning from rework)</b> বেছে সম্পন্ন করুন।</div></li>
        <li><div class="step-body">লাইন-ওয়ারি বাল্ক চেকের জন্য <b>Inline Batch</b> স্ক্রিনে কোয়ান্টিটি-ভিত্তিক এন্ট্রিও দেওয়া যায় (ট্রাফিক-লাইট পদ্ধতি)।</div></li>
        <li><div class="step-body"><b>DHU / Pareto Report</b>-এ লাইন-ওয়ারি DHU% আর সবচেয়ে বেশি হওয়া ডিফেক্টের তালিকা দেখা যায়।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>প্রতি ১৫টা পিসে একটা রিওয়ার্কে যায় (পরে ফেরত এসে পাস হয়) আর একটা রিজেক্ট হয় — বাকিগুলো সরাসরি পাস। DHU% রিপোর্টে এই সংখ্যাগুলো থেকেই হিসেব বের হয়।</p>
      </div>
      <div class="note gate"><span class="ic"></span><div>Rework-এ থাকা পিস ফিনিশিং স্টেশনে স্ক্যান করলে সিস্টেম সরাসরি আটকে দেবে — আগে সোয়িং QC-তে ফিরিয়ে "Pass" করাতে হবে।</div></div>
    </section>

    <section class="mod" id="m9">
      <div class="mod-eyebrow"><span class="mod-num">09</span><span class="mod-tag">Finishing</span></div>
      <h2>ফিনিশিং — চেকলিস্ট ও মেটাল ডিটেকশন</h2>
      <p class="goal">প্রতিটা পিস ইনপুট স্ক্যানের পর থ্রেড ট্রিম, মেজারমেন্ট, প্রেস, মেটাল ডিটেকশন, পলি — এই ৫টা ধাপ চেক না হলে আউটপুট স্ক্যান করা যায় না। মেটাল ডিটেকশনে ফেল করলে পিস পুরোপুরি লক হয়ে যায়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Finishing → Finishing Scan</b>-এ পিস স্ক্যান করুন — একটা রেকর্ড খুলবে।</div></li>
        <li><div class="step-body">চেকলিস্টের ৫টা বক্স টিক দিন; মেটাল ডিটেকশনে Fail দিলে পিস <span class="pill alert">ব্লকড</span> হয়ে যাবে।</div></li>
        <li><div class="step-body">ব্লকড পিস শুধু আলাদা পারমিশনধারী ("Clear Metal Block") ইউজারই ছাড়াতে পারবেন।</div></li>
        <li><div class="step-body">চেকলিস্ট সম্পূর্ণ হলে আউটপুট স্ক্যানে Pass/Rework/Reject বেছে সম্পন্ন করুন।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>প্রতি ২০টা পিসের একটায় মেটাল ডিটেকশন ফেল দেখিয়ে অথরাইজড ইউজার দিয়ে ক্লিয়ার করানো হয়েছে, একটা রিওয়ার্কে গেছে, একটা রিজেক্ট হয়েছে — মোট ১৪টা পিসে মেটাল-ব্লক ঘটনা রেকর্ড আছে।</p>
      </div>
    </section>

    <section class="mod" id="m10">
      <div class="mod-eyebrow"><span class="mod-num">10</span><span class="mod-tag">Internal Final QC</span></div>
      <h2>ইন্টারনাল ফাইনাল QC (AQL)</h2>
      <p class="goal">অফার করা কোয়ান্টিটি আর AQL লেভেল (২.৫ বা ৪.০) দিলেই সিস্টেম সিড করা ANSI/ASQ Z1.4 টেবিল থেকে স্যাম্পল সাইজ আর Accept/Reject সংখ্যা নিজেই বের করে দেয়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Finishing & Final QC → Internal Final QC → New Inspection</b>-এ PO আর অফার্ড কোয়ান্টিটি বসান।</div></li>
        <li><div class="step-body">AQL লেভেল বেছে দিলেই পাশে স্যাম্পল সাইজ ও Accept/Reject সংখ্যা অটো দেখাবে।</div></li>
        <li><div class="step-body">Critical/Major/Minor ডিফেক্ট কাউন্ট বসান — সিস্টেম নিজেই Pass/Fail ঠিক করে দেয়।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>প্রতিটা PO-এর ফিনিশিং-পাস হওয়া লট নিয়ে একটা করে ইন্টারনাল ইন্সপেকশন, AQL ২.৫-এ পাস।</p>
      </div>
    </section>

    <section class="mod" id="m11">
      <div class="mod-eyebrow"><span class="mod-num">11</span><span class="mod-tag">Buyer QC & Approval</span></div>
      <h2>বায়ার ইন্সপেকশন ও অ্যাপ্রুভাল/রিলিজ</h2>
      <p class="goal">এখানেই আসল প্যাকিং গেট — বায়ার যতটুকু <b>Release</b> করবে, প্যাকিং শুধু ততটুকুই নিতে পারবে। রিলিজ ছাড়া প্যাকিং একদমই শুরু করা যায় না।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Buyer Inspection & Approval → New Inspection</b>-এ ইন্সপেকশন টাইপ (Inline/Midline/Final/FRI), অফার্ড/ইন্সপেক্টেড কোয়ান্টিটি, ডিফেক্ট বসান, Approved/Hold/Rejected রেজাল্ট দিন।</div></li>
        <li><div class="step-body">Hold/Reject হলে করেক্টিভ অ্যাকশন নোট লিখে <b>Create Re-inspection</b> দিয়ে নতুন ইন্সপেকশন খুলুন — আগেরটার সাথে লিংক থেকে যায়।</div></li>
        <li><div class="step-body">প্রতিটা ইন্সপেকশনের নিচে Approved/Hold/Rejected/Released কোয়ান্টিটি বসিয়ে <b>Save Approval</b> করুন।</div></li>
        <li><div class="step-body">পেজের উপরে "Released for packing: X pcs" ব্যানারে সবসময় বর্তমান রিলিজড ব্যালেন্স দেখা যাবে।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>Black (PO-1) প্রথমবারই AQL-এ <span class="pill ok">Approved</span> হয়ে পুরোটা রিলিজ হয়ে গেছে — প্রতিটা PO-কে করেক্টিভ অ্যাকশন লাগে না। White (PO-2) আর Navy Blue (PO-3) প্রথমবার <span class="pill hold">Hold</span> হয়েছিল (কলার প্রেস + এমব্রয়ডারি/প্রিন্ট অ্যালাইনমেন্ট ঠিক করার জন্য), করেক্টিভ অ্যাকশনের পর Re-inspection-এ <span class="pill ok">Approved</span> হয়ে বাকি কোয়ান্টিটি রিলিজ হয়েছে — Navy Blue-তে মেজর ডিফেক্ট বেশি পাওয়ায় রিলিজের সময় বেশি পিস রিজেক্ট হয়েছে।</p>
      </div>
      <div class="note gate"><span class="ic"></span><div>বায়ার অ্যাপ্রুভাল রেকর্ড ছাড়া কোনো কার্টনে পিস প্যাক করার চেষ্টা করলে সিস্টেম সরাসরি রিফিউজ করবে — এটা বাইপাস করার কোনো উপায় নেই।</div></div>
    </section>

    <section class="mod" id="m12">
      <div class="mod-eyebrow"><span class="mod-num">12</span><span class="mod-tag">Packing</span></div>
      <h2>প্যাকিং লিস্ট ও কার্টন স্ক্যান</h2>
      <p class="goal">প্যাক টাইপ (Solid Size/Color, Ratio, Assorted) আর সাইজ-রেশিও ঠিক করে কার্টন খুলুন, তারপর একটা একটা করে পিস স্ক্যান করে ভরুন — কার্টনের একটা সাইজ পূর্ণ হয়ে গেলে সিস্টেম আর সেই সাইজ নিতে দেবে না।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Packing → Packing Lists → New Packing List</b>-এ PO ও প্যাক টাইপ বেছে তৈরি করুন।</div></li>
        <li><div class="step-body">Ratio/Assorted টাইপ হলে প্রতিটা সাইজের জন্য এক কার্টনে কতটা যাবে সেটা বসান।</div></li>
        <li><div class="step-body"><b>Open New Carton</b> চাপুন — কার্টনের নিজস্ব বারকোড তৈরি হয়ে যাবে।</div></li>
        <li><div class="step-body">পিস বারকোড একটার পর একটা স্ক্যান করুন — লাইভ কাউন্টার দেখাবে কার্টনে এখন কী আছে।</div></li>
        <li><div class="step-body">কার্টন ভরে গেলে ওজন/মাপ বসিয়ে <b>Close Carton</b> করুন — CBM অটো ক্যালকুলেট হবে, লেবেল প্রিন্ট করা যাবে।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>প্রতিটা PO-এর জন্য Ratio প্যাকিং (প্রতি সাইজ ১০ পিস/কার্টন) — বায়ার-রিলিজড কোয়ান্টিটি অনুযায়ী কার্টন খুলে বন্ধ হয়েছে; একটা কার্টন ভুলবশত রিওপেন করে (লগড) আবার ক্লোজ করার উদাহরণও রাখা হয়েছে।</p>
      </div>
    </section>

    <section class="mod" id="m13">
      <div class="mod-eyebrow"><span class="mod-num">13</span><span class="mod-tag">FG Store & Dispatch</span></div>
      <h2>FG রিসিভ, শিপমেন্ট ও অর্ডার ক্লোজার</h2>
      <p class="goal">শুধু ক্লোজড কার্টনই FG গোডাউনে রিসিভ করা যায়। শিপমেন্টে কার্টন যোগ করে ডিসপ্যাচ করলে অর্ডারের শিপড কোয়ান্টিটি বাড়ে — পুরো অর্ডার শিপ হয়ে গেলে বা ম্যানুয়ালি কারণ লিখে শর্ট-ক্লোজ করলে PO বন্ধ হয়ে যায়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>FG Store & Dispatch → FG Receipts → New Receipt Session</b> খুলুন, লোকেশন বেছে কার্টন বারকোড স্ক্যান করুন।</div></li>
        <li><div class="step-body"><b>FG Stock Report</b>-এ প্ল্যান/সাইজ/লোকেশন অনুযায়ী কার্টন ও পিস স্টক দেখা যাবে।</div></li>
        <li><div class="step-body"><b>Shipments → New Shipment</b>-এ ইনভয়েস/LC/BL নম্বর, ডেস্টিনেশন বসিয়ে শিপমেন্ট খুলুন।</div></li>
        <li><div class="step-body">FG-তে থাকা কার্টন স্ক্যান করে শিপমেন্টে যোগ করুন — অর্ডার কোয়ান্টিটির বিপরীতে ব্যালেন্স লাইভ দেখাবে।</div></li>
        <li><div class="step-body"><b>Dispatch Shipment</b> চাপলে কার্টনগুলো Shipped হয়ে যায়; শিপড কোয়ান্টিটি অর্ডার কোয়ান্টিটির সমান বা বেশি হলে PO নিজে থেকেই <span class="pill ok">Closed</span> হয়ে যায়।</div></li>
        <li><div class="step-body">বাকি অংশ আর শিপ করা হবে না জানলে কারণ লিখে <b>Short-Close Order</b> করুন।</div></li>
      </ol>
      <div class="outcome-grid">
        <div class="outcome-card">
          <div class="po mono">SHIRT-PO-500001 · Black</div>
          <span class="pill ok">শিপড</span>
          <div class="desc">কার্টন FG-তে রিসিভ করে শিপমেন্ট তৈরি, ডিসপ্যাচ করা হয়েছে — বাকি কোয়ান্টিটি এখনো প্রোডাকশনে চলছে।</div>
        </div>
        <div class="outcome-card">
          <div class="po mono">SHIRT-PO-500002 · White</div>
          <span class="pill hold">শর্ট-ক্লোজড</span>
          <div class="desc">বায়ার বাকি কোয়ান্টিটি ছাড়াই শিপমেন্ট মেনে নিয়েছে — কারণ লিখে ম্যানুয়ালি অর্ডার ক্লোজ করা হয়েছে।</div>
        </div>
        <div class="outcome-card">
          <div class="po mono">SHIRT-PO-500003 · Navy Blue</div>
          <span class="pill info">প্যাকড</span>
          <div class="desc">কার্টন প্যাক ও FG-তে রিসিভ, কিন্তু এখনো কোনো শিপমেন্টে যোগ হয়নি — ড্যাশবোর্ডে "শিপমেন্টের অপেক্ষায়" হিসেবে দেখাবে।</div>
        </div>
      </div>
    </section>

    <section class="mod" id="m14">
      <div class="mod-eyebrow"><span class="mod-num">14</span><span class="mod-tag">Traceability</span></div>
      <h2>ইউনিভার্সাল স্ক্যান ও ট্রেসেবিলিটি টাইমলাইন</h2>
      <p class="goal">যেকোনো বারকোড (ফেব্রিক রোল, বান্ডল, পিস, কার্টন, অপারেটর কার্ড) এক জায়গায় স্ক্যান করলেই সেটার সব তথ্য আর সম্পূর্ণ ইতিহাস দেখা যায়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Scan</b> পেজে যেকোনো কোড স্ক্যান/টাইপ করুন — সেই কোড অনুযায়ী তথ্য দেখাবে।</div></li>
        <li><div class="step-body">গার্মেন্ট পিস কোডের ক্ষেত্রে <b>Full Traceability Timeline</b>-এ ক্লিক করলে প্ল্যান থেকে শিপমেন্ট পর্যন্ত সময়ক্রম অনুযায়ী পুরো যাত্রা দেখা যায় — প্রিন্ট/PDF করাও যায়।</div></li>
        <li><div class="step-body">বান্ডল বা ফেব্রিক রোল কোডের ক্ষেত্রে <b>Reverse Trace</b>-এ ক্লিক করলে সেখান থেকে ডাউনস্ট্রিমে কোন কোন পিস/কার্টন গেছে তার তালিকা দেখা যায়।</div></li>
      </ol>
      <div class="note info"><span class="ic"></span><div>টাইমলাইনে যেসব ধাপ পিস-লেভেলে সরাসরি স্ক্যান হয়েছে সেগুলো "নির্ভুল" চিহ্নিত থাকে; আর যেসব ধাপ বান্ডল/PO-লেভেলে ট্র্যাক হয় (যেমন কাটিং, ফেব্রিক রোল) সেগুলো "প্ল্যান-লাইন কনটেক্সট" হিসেবে আলাদা করে দেখানো হয়, যাতে ভুল নিশ্চয়তা না দেওয়া হয়।</div></div>
    </section>

    <section class="mod" id="m15">
      <div class="mod-eyebrow"><span class="mod-num">15</span><span class="mod-tag">Reports & Dashboard</span></div>
      <h2>রিপোর্ট ও ম্যানেজমেন্ট ড্যাশবোর্ড</h2>
      <p class="goal">প্রতিদিনের টার্গেট বনাম অ্যাচিভমেন্ট, DHU%, অর্ডার স্ট্যাটাস, WIP — সবকিছুর জন্য আলাদা রিপোর্ট আছে, আর একটা ড্যাশবোর্ড সব একসাথে দেখায়।</p>
      <ol class="steps">
        <li><div class="step-body"><b>Reports & Dashboards → Daily Target/Achievement/DHU</b>-এ তারিখ, PO, লাইন, প্রসেস দিয়ে ফিল্টার করে প্রতিটা প্রসেসের (Cutting, Embroidery, Sewing, Finishing, Buyer QC, Packing) টার্গেট, অ্যাচিভমেন্ট%, DHU%, রিওয়ার্ক, রিজেক্ট দেখা যায় — Excel এক্সপোর্টও আছে।</div></li>
        <li><div class="step-body"><b>Order/PO Status</b>-এ প্রতিটা PO-এর সাইজ-ওয়াইজ Cut/Sewn/Finished/Packed/Shipped/Balance এক টেবিলে দেখা যায়।</div></li>
        <li><div class="step-body"><b>WIP Report</b>-এ এই মুহূর্তে কোন ধাপে কতগুলো পিস আছে তা দেখা যায়।</div></li>
        <li><div class="step-body"><b>Management Dashboard</b>-এ আজকের টার্গেট বনাম অ্যাচিভমেন্ট, DHU গেজ, WIP ফানেল, ঝুঁকিতে থাকা অর্ডার, টপ ৫ ডিফেক্ট, বায়ার অ্যাপ্রুভাল রেট আর মাসিক শিপমেন্ট ট্রেন্ড একসাথে দেখা যায়।</div></li>
      </ol>
      <div class="example">
        <div class="lbl">এই অর্ডারে</div>
        <p>Order/PO Status রিপোর্টে গেলে দেখা যাবে PO-1 এর ব্যালেন্স কমছে (শিপড হয়েছে), PO-2 বন্ধ হয়ে গেছে শর্ট-ক্লোজে, আর PO-3-এর Packed কলামে সংখ্যা আছে কিন্তু Shipped কলাম এখনো শূন্য।</p>
      </div>
    </section>

    <footer class="end">
      এই গাইড <span class="mono">Production Trace</span> মডিউলের প্রতিটা স্ক্রিনের বাস্তব উদাহরণ — উপরের PO নম্বর ও কোয়ান্টিটি সিস্টেমে সিড করা ডেমো ডেটার সাথে হুবহু মিলবে, তাই যেকোনো স্ক্রিনে গিয়ে নিজে খুঁজে দেখা যায়।
    </footer>
  </main>
</div>
</body>
</html>
