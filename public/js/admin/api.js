window.SkillBridgeAdminApi = {//حتى تستطيع الملفات الاخرى الوصول له obj
    badgeClass(status) {
        const colors = {
            pending: 'yellow',
            scheduled: 'yellow',
            learning: 'yellow',
            active: 'green',
            approved: 'green',
            completed: 'green',
            resolved: 'green',
            offer: 'green',
            expert: 'green',
            advanced: 'green',
            rejected: 'red',
            cancelled: 'red',
            suspended: 'red',
            request: 'blue',
            reviewed: 'blue',
            admin: 'blue',
            intermediate: 'blue',
        };
        return `badge badge-${colors[status] || 'gray'}`;
    },
//async:  استخدام await داخل الدالة.
//url: الرابط الذي نريد إرسال الطلب إليه.
//options :get post delete نوع الطلب
//{}: القيمة الافتراضية للإعدادات إذا لم نرسل أي خيارات
    async request(url, options = {}) {//هذه الدالة مسؤولة عن إرسال جميع طلبات API باستخدام Fetch API.
        const headers = new Headers(options.headers || {});//تجهيز الهيدرز هي المعلومات يلي بدي ابعثها الى لارفيل مع الطلب حتى يعرف كيف يتعامل معها
        headers.set('Accept', 'application/json');//يعني أننا نطلب من Laravel أن يعيد لنا البيانات بصيغة JSON.
//نبحث عن عنصر meta يحتوي على CSRF Token.
//نبحث عن نقرأ قيمة الـ Token. 
// نضيفه إلى Headers إذا كان موجوداً.
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        if (csrfToken) headers.set('X-CSRF-TOKEN', csrfToken);
        // تحديد Content-Type 
        if (options.body) headers.set('Content-Type', 'application/json');//هذا يخبر Laravel أن البيانات التي نرسلها في الطلب بصيغة JSON.
//إرسال الطلب باستخدام Fetch API
        const response = await fetch(url, {
            //fetch(url): يرسل الطلب إلى الرابط.
            //await: ينتظر وصول استجابة السيرفر
            //...options: يمرر إعدادات الطلب، مثل method وbody.
            ...options,  
            headers,//headers: يرسل معلومات الطلب.
            credentials: 'same-origin',//- credentials: 'same-origin': يسمح بإرسال بيانات الجلسة والـ Cookies مع الطلبات لنفس الموقع.
        });
        //قراءة استجابة Laravel
        /**نا نستقبل البيانات التي رجعت من Laravel.
- body = null: نبدأ بقيمة فارغة.
- response.status !== 204: إذا كان Status Code ليس 204، نحاول قراءة الاستجابة.
- response.text(): نقرأ محتوى الاستجابة كنص.
- JSON.parse(text): نحول النص إلى JavaScript Object.
- try/catch: إذا كانت الاستجابة ليست JSON صالحاً، نعرض خطأ. */
        let body = null;
        if (response.status !== 204) {
            const text = await response.text();
            if (text) {
                try {
                    body = JSON.parse(text);
                } catch {
                    throw new Error('The server returned an invalid response.');
                }
            }
        }
//معالجة الأخطاء
/**هذا الجزء يتحقق إذا الطلب فشل.

مثلاً:
- إذا المستخدم أدخل بيانات غير صحيحة، قد يرجع Laravel أخطاء Validation.
- إذا لم يجد العنصر، قد يرجع 404.
- إذا حاول حذف Category تحتوي على Skills، قد يرجع 409.
الكود يحاول استخراج رسالة الخطأ من ثلاث أماكن:
1. body.errors: أخطاء التحقق من البيانات.
2. body.message: رسالة الخطأ من Laravel.
3. response.status: رقم الخطأ إذا لم توجد رسالة. */
        if (!response.ok) {
            const validationErrors = body?.errors ? Object.values(body.errors).flat().join(' ') : '';
            throw new Error(validationErrors || body?.message || `Request failed (${response.status}).`);
        }

        return body;//فترجع البيانات إلى الملف الذي استدعى الدالة.
    },
//هذه الدالة مسؤولة عن عرض رسائل النجاح والخطأ للمستخدم.
    showMessage(element, text, isError = false) {
        const message = typeof text === 'string' ? text.trim() : '';
        element.hidden = true;
        if (message) {
            window.SkillBridgeToast.show(message, isError ? 'error' : 'success', {
                autohide: !isError,
            });
        }
    },
};
