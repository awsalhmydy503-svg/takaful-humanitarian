<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#102d3d">
<title>تكافل | البيئة التجريبية</title>
<link rel="stylesheet" href="{{ asset('assets/app.css') }}">
<link rel="stylesheet" href="{{ asset('assets/institutional.css') }}">
<style>
/* Demo-only institutional role switcher: isolated from authenticated pages */
.demo-role-panel{background:linear-gradient(120deg,#fff,#f6faf9);border:1px solid #dce8e6;border-radius:18px;padding:20px 22px;margin:0 0 22px;box-shadow:0 8px 28px #1238470c}
.demo-role-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.demo-role-heading h2{font-size:17px;color:#143b49;margin:0}.demo-role-heading p{margin:3px 0 0;color:#657e86;font-size:12px}
.demo-role-heading .demo-only-label{color:#85612c;background:#fff4dc;border:1px solid #eed9ae;border-radius:99px;padding:5px 12px;font-size:11px;font-weight:700}
.demo-role-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}
.demo-role-button{display:flex;align-items:center;justify-content:center;gap:8px;white-space:normal;text-align:center;min-height:58px;padding:11px 9px;background:#fff;color:#244653;border:1px solid #dce7e8;border-radius:12px;box-shadow:none;font-size:12px;line-height:1.6}
.demo-role-button:hover{background:#edf8f5;color:#075f5a;border-color:#82c4b9;transform:translateY(-2px)}
.demo-role-button[aria-pressed="true"]{background:linear-gradient(130deg,#0c736d,#104a56);color:white;border-color:#0c736d;box-shadow:0 6px 15px #0d63552c}
.demo-role-button:focus-visible{outline:3px solid #d5ac6a;outline-offset:3px}
.demo-role-symbol{font-size:17px;line-height:1}
@media(max-width:1100px){.demo-role-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:650px){.demo-role-panel{padding:15px}.demo-role-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.demo-role-button{min-height:52px}}
@media(max-width:380px){.demo-role-grid{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.demo-role-button{transition:none}.demo-role-button:hover{transform:none}}
</style>
</head>
<body>
<div class="shell">
<aside class="side" aria-label="القائمة الرئيسية">
<div class="brand"><span class="brand-mark" aria-hidden="true"></span><div>تكافل<small>السجل الموحد للعمل الإنساني</small></div></div>
<div class="brand-divider"></div>
<nav id="navigation" class="nav"></nav>
<div class="side-foot"><strong>الجهات المشرفة</strong><br>الوحدة التنفيذية لإدارة النازحين<br>مكتب الشؤون الاجتماعية والعمل<br><div style="margin-top:8px;color:#e3c183">النسخة التجريبية · v0.5</div></div>
</aside>
<div>
<header class="top"><div class="identity"><span class="avatar" aria-hidden="true">ت</span><div><div class="user" id="role-name">إدارة النظام</div><div class="muted" id="role-org">مكتب الشؤون الاجتماعية والعمل</div></div></div><div class="demo-head-tools"><span class="role-pill">وضع العرض</span><div class="role-select"><label for="role-select">التبديل بين الصفات</label><select id="role-select" aria-label="التبديل بين الصفات"><option value="admin">إدارة النظام</option><option value="coordinator">التنسيق والإحالة</option><option value="registrar">التسجيل الميداني</option><option value="reviewer">التحقق والمراجعة</option><option value="partner">الجهة الشريكة</option></select></div><a class="official-link" href="{{ route('login', ['official'=>1]) }}">الدخول الرسمي</a></div></header>
<main class="main">
<div class="demo-banner"><span aria-hidden="true">ⓘ</span><div><b>بيئة تجريبية آمنة.</b> جميع السجلات افتراضية؛ التغييرات مؤقتة في هذه الجلسة فقط. لا تدخل بيانات شخصية حقيقية.</div><button class="reset" data-action="reset">إعادة البيانات التجريبية</button></div>
<section class="demo-role-panel" aria-labelledby="demo-role-title">
<div class="demo-role-heading"><div><h2 id="demo-role-title">بوابة استعراض الصلاحيات والأدوار</h2><p>واجهة تفاعلية موحّدة لاستكشاف مهام كل جهة؛ اختر الصفة وستُعرض شاشاتها فورًا.</p></div><span class="demo-only-label">تجربة آمنة · بيانات افتراضية</span></div>
<div class="demo-role-grid" role="group" aria-label="اختيار الصفة التجريبية">
<button type="button" class="demo-role-button" data-demo-role="admin" aria-pressed="true"><span class="demo-role-symbol" aria-hidden="true">◈</span> إدارة النظام</button>
<button type="button" class="demo-role-button" data-demo-role="coordinator" aria-pressed="false"><span class="demo-role-symbol" aria-hidden="true">⇄</span> التنسيق والإحالة</button>
<button type="button" class="demo-role-button" data-demo-role="registrar" aria-pressed="false"><span class="demo-role-symbol" aria-hidden="true">✎</span> التسجيل الميداني</button>
<button type="button" class="demo-role-button" data-demo-role="reviewer" aria-pressed="false"><span class="demo-role-symbol" aria-hidden="true">✓</span> التحقق والمراجعة</button>
<button type="button" class="demo-role-button" data-demo-role="partner" aria-pressed="false"><span class="demo-role-symbol" aria-hidden="true">◇</span> الجهة الشريكة</button>
</div></section>
<section class="executive-workspace" aria-label="معلومات مساحة العمل">
<div class="executive-workspace-ornament" aria-hidden="true">✧</div>
<div class="executive-workspace-copy"><div class="executive-eyebrow"><span class="executive-line"></span> تكافل | مركز العمليات الإنسانية</div><h1 id="executive-title">إدارة النظام</h1><p id="executive-description">متابعة شاملة للمستفيدين والتدخلات والحوكمة من مساحة عمل موحدة.</p></div>
<div class="executive-workspace-side"><span class="executive-workspace-kicker">مساحة العمل الحالية</span><strong id="executive-role">إدارة النظام</strong><span class="executive-workspace-status"><i aria-hidden="true"></i> بيئة عرض تجريبية</span></div>
</section>
<div id="screen" aria-live="polite"></div>
<footer>تكافل | المنظومة المؤسسية للتنسيق الإنساني الموحد · جميع البيانات المعروضة في هذه الصفحة افتراضية</footer>
</main></div></div>
<dialog id="demo-dialog" class="demo-modal"></dialog>
<div id="demo-toast" class="demo-toast" role="status"></div>
<noscript><p>يرجى تفعيل JavaScript لاستعراض بيئة التجربة.</p></noscript>
<script src="{{ asset('assets/demo.js') }}" defer></script>
<script>
(() => {
  const select = document.getElementById('role-select');
  const buttons = [...document.querySelectorAll('[data-demo-role]')];
  const sync = () => {
    const active = select.value;
    buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.demoRole === active)));
  };
  buttons.forEach(button => button.addEventListener('click', () => {
    if (select.value !== button.dataset.demoRole) {
      select.value = button.dataset.demoRole;
      select.dispatchEvent(new Event('change', { bubbles: true }));
    }
    sync();
  }));
  select.addEventListener('change', sync);
  window.addEventListener('hashchange', () => requestAnimationFrame(sync));
  window.addEventListener('DOMContentLoaded', sync);
  sync();
})();
</script>
</body></html>
