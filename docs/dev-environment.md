# تجهيز جهاز التطوير (ويندوز + WSL2)

الدليل يلزم بتشغيل وكيل البرمجة في عزل لا يرى ملفات المستخدم ومفاتيحه (القسم 2.9)، والعزل لا يعمل على ويندوز مباشرة؛ فيعمل الوكيل داخل WSL2. يُجهَّز الجهاز مرة واحدة في نحو 30 إلى 60 دقيقة.

قبل البدء: كل رقم إصدار هنا يُطابَق يوم التجهيز مع صفحته الرسمية (الملحق هـ من الدليل)، ولا يُثبَّت شيء خارج هذه القائمة بلا موافقة.

## 1. تثبيت WSL2 (ويندوز، بصلاحية مدير)
```powershell
wsl --install -d Ubuntu-26.04
```
ثم إعادة تشغيل الجهاز، وإنشاء مستخدم لينكس بكلمة مرور قوية.

## 2. الأدوات داخل Ubuntu
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git curl unzip ca-certificates bubblewrap socat python3-venv
```
- PHP 8.5 بإضافاتها (mbstring، intl، mysql، sqlite3، xml، zip، curl) وComposer 2.11 فأحدث.
- MySQL 8.4 من مستودع أوبونتو (خادم واحد يكفي للتطوير).
- Node.js 22 (22.23.5 فأحدث) من موقعه الرسمي، مع التحقق من بصمة الملف (SHASUMS256). ويأتي معه npm 10 الذي يتجاهل مهلة الأيام السبعة (`min-release-age`)، فيُرفع npm إلى 11.10 فأحدث قبل إضافة أي حزمة أو تحديثها.
- bubblewrap وsocat يحتاجهما عزل كلود كود على لينكس.

## 3. المستودع (داخل لينكس لا في /mnt/c)
```bash
mkdir -p ~/code && cd ~/code
git clone <رابط المستودع> madarij-platform
cd madarij-platform
git config core.hooksPath .githooks   # فحص المحارف الخفية قبل كل حفظ
composer install
npm ci
cp .env.example .env && php artisan key:generate
# بعد إنشاء القاعدة وكتابة DB_PASSWORD في .env:
php artisan migrate --seed             # بيانات وهمية: دفعة مفتوحة، وأسئلة، وحسابات admin@example.test وغيرها
npm run build && php artisan serve     # الرموز في storage/logs/laravel.log
```
الدخول إلى GitHub بالتحقق الثنائي، والرمز (إن لزم) دقيق الصلاحية لهذا المستودع وحده، ولا يُعطى للوكيل: إعداد المشروع يمنعه من قراءة مجلد ~/.config/gh.

## 4. كلود كود والإعدادات المُدارة
- التثبيت بالطريقة الرسمية من وثائقه، ثم التحديث لآخر إصدار (الحد الأدنى في الملحق هـ).
- الإعدادات المُدارة لا يتجاوزها مستخدم ولا مشروع:
```bash
sudo mkdir -p /etc/claude-code/hooks
sudo install -o root -g root -m 644 tools/claude/managed-settings.json /etc/claude-code/managed-settings.json
sudo install -o root -g root -m 755 tools/claude/hooks/pretooluse.py /etc/claude-code/hooks/pretooluse.py
```
- الملفان ملك المدير (root)، فلا يستطيع الوكيل ولا المستخدم العادي تعديلهما.
- الإعدادات المُدارة تجعل قواعد الصلاحيات منها وحدها، وتمنع خوادم MCP كلها، وتشغّل خطاف المنع (أسرار، ودفع قسري، وتخطي خطافات git، وتنزيل يُمرَّر إلى الصدفة)، وتمنع تغيير الإعدادات أثناء الجلسة.

## 5. التحقق قبل أول جلسة
- داخل كلود كود: الأمر /status بلا أخطاء إعداد، والأمر /sandbox يظهر العزل مفعّلاً.
- محاولة قراءة .env من الوكيل تُرفض.
- محاولة الدخول إلى وضع تجاوز الصلاحيات أو الوضع التلقائي تُرفض.
- أمر مثل git push --force يرفضه الخطاف، وأمر كتابة في scripts/ من داخل العزل يُرفض.
- كل أمر صدفة يطلب موافقة (الموافقة التلقائية داخل العزل مطفأة)، والأمر /sandbox يُظهر مجلد ~/code مسموح القراءة.
- python3 scripts/check_hidden_chars.py ناجح.
- تُسجَّل النتيجة في docs/security/compliance-record.md.
