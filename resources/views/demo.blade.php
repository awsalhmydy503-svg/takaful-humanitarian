<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#102d3d">
<title>تكافل | البيئة التجريبية</title>
<link rel="stylesheet" href="{{ asset('assets/app.css') }}">
<link rel="stylesheet" href="{{ asset('assets/institutional.css') }}">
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
<div id="screen" aria-live="polite"></div>
<footer>تكافل · التنسيق الإنساني الموحد · بيانات تجريبية غير مرتبطة بالسجل الفعلي</footer>
</main></div></div>
<dialog id="demo-dialog" class="demo-modal"></dialog>
<div id="demo-toast" class="demo-toast" role="status"></div>
<noscript><p>يرجى تفعيل JavaScript لاستعراض بيئة التجربة.</p></noscript>
<script src="{{ asset('assets/demo.js') }}" defer></script>
</body></html>
