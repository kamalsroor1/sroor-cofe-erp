import{B as e,Ct as t,Dt as n,Ft as r,G as i,L as a,O as o,P as s,R as c,V as l,at as u,en as d,ht as f,nn as p,st as m,vt as ee,z as h}from"./centralApi-BI3kleNv.js";import{A as g,Ct as _,m as v,pn as y,rt as te}from"./app-CAP898o0.js";import{t as b}from"./message-circle-BDtLediq.js";import{t as x}from"./PageHeader-SDIzg0SG.js";import{t as S}from"./EmptyState-D9roWePg.js";import{a as C,i as w}from"./vue-router-BznV9KlA.js";import{t as T}from"./appConfig-CelFJLi5.js";import"./useTrans-CdU3UKRu.js";import{t as E}from"./useSupportContact-BJsACYmN.js";var D={},O={class:`grid grid-cols-1 lg:grid-cols-12 gap-6 animate-pulse font-tajawal`,"data-testid":`help-skeleton`},k={class:`lg:col-span-4 rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4`},A={class:`space-y-2.5`},j={class:`lg:col-span-8 rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 sm:p-8 space-y-6`};function M(e,t){return u(),l(`div`,O,[c(`div`,k,[t[0]||=c(`div`,{class:`h-11 rounded-2xl bg-slate-200 dark:bg-slate-800`},null,-1),c(`div`,A,[(u(),l(s,null,m(7,e=>c(`div`,{key:e,class:`h-12 rounded-2xl bg-slate-100 dark:bg-slate-800/70`})),64))])]),c(`div`,j,[t[2]||=c(`div`,{class:`space-y-2`},[c(`div`,{class:`h-5 w-28 rounded-full bg-slate-200 dark:bg-slate-800`}),c(`div`,{class:`h-8 w-2/3 rounded-xl bg-slate-200 dark:bg-slate-800`})],-1),(u(),l(s,null,m(3,e=>c(`div`,{key:e,class:`space-y-3 pt-2`},[...t[1]||=[c(`div`,{class:`h-6 w-1/3 rounded-lg bg-slate-200 dark:bg-slate-800`},null,-1),c(`div`,{class:`h-4 w-full rounded-lg bg-slate-100 dark:bg-slate-800/60`},null,-1),c(`div`,{class:`h-4 w-5/6 rounded-lg bg-slate-100 dark:bg-slate-800/60`},null,-1)]])),64))])])}var N=v(D,[[`render`,M]]),P={class:`rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-5 space-y-4 shadow-xs font-tajawal`},F={class:`relative`},I=[`value`,`placeholder`],L=[`aria-label`],R={class:`flex items-center justify-between px-1`},z={class:`text-xs font-black text-slate-500 dark:text-slate-400`},B={class:`text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300`},V={key:0,class:`space-y-1.5`,"data-testid":`help-articles-list`},H=[`data-testid`,`onClick`],U={class:`min-w-0`},W={class:`text-xs sm:text-sm truncate`},G={class:`text-[11px] text-slate-400 dark:text-slate-500 truncate mt-0.5`},K={__name:`HelpSidebarList`,props:{articles:{type:Array,default:()=>[]},activeSlug:{type:String,default:``},searchQuery:{type:String,default:``}},emits:[`select`,`update:searchQuery`],setup(t){return(n,a)=>(u(),l(`aside`,P,[c(`div`,F,[i(r(te),{class:`w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none`}),c(`input`,{type:`search`,"data-testid":`help-search-input`,value:t.searchQuery,onInput:a[0]||=e=>n.$emit(`update:searchQuery`,e.target.value),placeholder:n.$t(`help.search_placeholder`),class:`w-full min-h-[44px] ps-10 pe-9 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/80 text-xs sm:text-sm font-bold text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-hidden focus:border-theme-primary transition`},null,40,I),t.searchQuery?(u(),l(`button`,{key:0,type:`button`,onClick:a[1]||=e=>n.$emit(`update:searchQuery`,``),"aria-label":n.$t(`help.search_clear`),class:`min-h-[36px] min-w-[36px] absolute top-1/2 -translate-y-1/2 end-1.5 flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-xl cursor-pointer`},[i(r(g),{class:`w-4 h-4`})],8,L)):e(``,!0)]),c(`div`,R,[c(`h2`,z,p(n.$t(`help.articles_list_title`)),1),c(`span`,B,p(n.$t(`help.articles_count`,{count:t.articles.length})),1)]),t.articles.length>0?(u(),l(`nav`,V,[(u(!0),l(s,null,m(t.articles,e=>(u(),l(`button`,{key:e.slug,type:`button`,"data-testid":`help-article-item-${e.slug}`,onClick:t=>n.$emit(`select`,e.slug),class:d([`w-full min-h-[44px] px-3.5 py-3 rounded-2xl text-start flex items-center justify-between gap-3 border transition cursor-pointer`,t.activeSlug===e.slug?`border-theme-primary bg-theme-light text-theme-primary font-black shadow-2xs`:`border-transparent bg-slate-50/70 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold`])},[c(`div`,U,[c(`div`,W,p(e.title),1),c(`div`,G,p(e.categoryLabel),1)]),i(r(y),{class:`w-4 h-4 shrink-0 opacity-70`})],10,H))),128))])):e(``,!0)]))}},q={key:0,"data-testid":`help-article-viewer`,class:`rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 sm:p-8 shadow-xs space-y-6 font-tajawal`},ne={class:`border-b border-slate-200 dark:border-slate-800 pb-5 space-y-2`},J={class:`inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-theme-light text-theme-primary border border-theme-border`},Y={class:`text-lg sm:text-2xl font-black text-slate-900 dark:text-white leading-snug`},X={key:0,class:`font-black text-slate-900 dark:text-white`},Z={key:1,dir:`ltr`,class:`px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 font-mono text-xs text-theme-primary`},re={key:2},ie={class:`space-y-6`},ae={key:0,class:`text-sm sm:text-base font-black text-slate-900 dark:text-white`},oe={key:0,class:`font-black text-slate-900 dark:text-white`},se={key:1,dir:`ltr`,class:`px-1.5 py-0.5 rounded-md bg-slate-200/70 dark:bg-slate-900 font-mono text-xs text-theme-primary`},ce={key:2},le={key:1,class:`space-y-2 ps-1`},ue={key:0,class:`font-black text-slate-900 dark:text-white`},de={key:1,dir:`ltr`,class:`px-1.5 py-0.5 rounded-md bg-slate-200/70 dark:bg-slate-900 font-mono text-xs text-theme-primary`},fe={key:2},pe={class:`pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4`},me={class:`text-xs sm:text-sm font-black text-slate-900 dark:text-white`},he={class:`text-xs text-slate-500 dark:text-slate-400 mt-0.5`},ge=[`href`],_e={__name:`HelpArticleViewer`,props:{article:{type:Object,default:null},supportHref:{type:String,default:``}},setup(t){return(n,a)=>t.article?(u(),l(`article`,q,[c(`header`,ne,[c(`span`,J,[i(r(y),{class:`w-3.5 h-3.5`}),c(`span`,null,p(t.article.categoryLabel),1)]),c(`h2`,Y,p(t.article.title),1),(u(!0),l(s,null,m(t.article.intro,(e,t)=>(u(),l(`p`,{key:`intro-`+t,class:`text-xs sm:text-sm text-slate-600 dark:text-slate-300 font-medium leading-relaxed`},[(u(!0),l(s,null,m(e,(e,t)=>(u(),l(s,{key:t},[e.type===`bold`?(u(),l(`strong`,X,p(e.value),1)):e.type===`code`?(u(),l(`code`,Z,p(e.value),1)):(u(),l(`span`,re,p(e.value),1))],64))),128))]))),128))]),c(`div`,ie,[(u(!0),l(s,null,m(t.article.sections,(t,n)=>(u(),l(`section`,{key:`sec-`+n,class:`p-4 sm:p-5 rounded-2xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-800 space-y-3`},[t.heading?(u(),l(`h3`,ae,p(t.heading),1)):e(``,!0),(u(!0),l(s,null,m(t.paragraphs,(e,t)=>(u(),l(`p`,{key:`p-`+t,class:`text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed`},[(u(!0),l(s,null,m(e,(e,t)=>(u(),l(s,{key:t},[e.type===`bold`?(u(),l(`strong`,oe,p(e.value),1)):e.type===`code`?(u(),l(`code`,se,p(e.value),1)):(u(),l(`span`,ce,p(e.value),1))],64))),128))]))),128)),t.bullets.length>0?(u(),l(`ul`,le,[(u(!0),l(s,null,m(t.bullets,(e,t)=>(u(),l(`li`,{key:`b-`+t,class:`flex items-start gap-2.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed`},[a[0]||=c(`span`,{class:`w-1.5 h-1.5 rounded-full bg-theme-primary mt-2 shrink-0`},null,-1),c(`span`,null,[(u(!0),l(s,null,m(e,(e,t)=>(u(),l(s,{key:t},[e.type===`bold`?(u(),l(`strong`,ue,p(e.value),1)):e.type===`code`?(u(),l(`code`,de,p(e.value),1)):(u(),l(`span`,fe,p(e.value),1))],64))),128))])]))),128))])):e(``,!0)]))),128))]),c(`footer`,pe,[c(`div`,null,[c(`h4`,me,p(n.$t(`help.support_card_title`)),1),c(`p`,he,p(t.supportHref?n.$t(`help.support_card_desc`):n.$t(`help.support_not_configured`)),1)]),t.supportHref?(u(),l(`a`,{key:0,href:t.supportHref,target:`_blank`,rel:`noopener noreferrer`,"data-testid":`help-article-support-link`,class:`min-h-[44px] px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs flex items-center justify-center gap-2 shadow-sm transition active:scale-95 shrink-0`},[i(r(b),{class:`w-4 h-4`}),c(`span`,null,p(n.$t(`help.contact_support_whatsapp`)),1)],8,ge)):e(``,!0)])])):e(``,!0)}},ve=Object.assign({"../../help/ar/01-getting-started.md":`# أول تشغيل وتهيئة المحل

الخطوات الأساسية لتجهيز المحل قبل أول عملية بيع.

## 1. بيانات المحل واسمه والعملة
@screen settings.index | إعدادات المؤسسة
- افتح **إعدادات المؤسسة** من القائمة الجانبية.
- اكتب **اسم النشاط أو المنشأة** ورقم الهاتف والعنوان والبيانات الضريبية.
- راجع **العملة** والمنطقة الزمنية وبداية اليوم التجاري لو المحل بيشتغل بعد نص الليل.
- اضغط **حفظ التعديلات** في كل تبويب بعد ما تعدّله.

## 2. الشعار (اللوجو) ونص الإيصال
@screen settings.index | إعدادات المؤسسة
- من **إعدادات المؤسسة** افتح تبويب **الهوية البصرية**.
- ارفع شعار الوضع الفاتح وشعار الوضع الداكن.
- اكتب **ترويسة الإيصال** (لحد 6 سطور) و**تذييل الإيصال**.
- عشان الشعار يتطبع: من تبويب **الطباعة** فعّل **إظهار الشعار (Logo) على الفواتير والإيصالات**.
- اضغط **حفظ التعديلات**.

## 3. إضافة الفروع والمخازن
@screen stores.index | المخازن والفروع
- من شاشة **المخازن والفروع** راجع بيانات الفرع الرئيسي أو أضف فروعك.
- عدد الفروع المسموح بيه حسب باقتك.

## 4. تغيير لغة النظام
- افتح قائمة المستخدم من أعلى الشاشة واضغط اسم اللغة التانية (**English** أو **العربية**).
- الاختيار بيتحفظ لكل مستخدم لوحده.
`,"../../help/ar/02-items.md":`# الأصناف والأسعار والباركود والاستيراد

كل حاجة تخص الأصناف: إضافة، سعر، ملصقات، واستيراد من Excel.

## 1. إضافة فئة (قسم) للأصناف
@screen categories.index | فئات وتصنيفات الأصناف
- من شاشة **فئات وتصنيفات الأصناف** اضغط **إضافة فئة جديدة**.
- الفئات بتساعد الكاشير يوصل للصنف أسرع.

## 2. إضافة صنف جديد
@screen items.index | الأصناف والأسعار
- من شاشة **الأصناف والأسعار** اضغط **إضافة صنف جديد**.
- اكتب اسم الصنف والكود أو الباركود، واختار **القسم / التصنيف** و**الوحدة**.
- اكتب **آخر سعر شراء** و**سعر البيع**. **سعر الجملة** اختياري، و0 معناها نفس سعر القطاعي.
- اكتب **حد الطلب (تنبيه النواقص)** عشان الصنف يظهر في النواقص لما رصيده يقل.
- لو الصنف بيتباع بالوزن فعّل **يباع بالوزن**.

## 3. تعديل أو تغيير سعر بيع صنف
@screen items.index | الأصناف والأسعار
- من شاشة **الأصناف والأسعار** اضغط **تعديل** قدام الصنف.
- غيّر **سعر البيع** أو **سعر الجملة**، وبعدين اضغط **حفظ**.
- مفيش تغيير أسعار لأصناف كتير مرة واحدة: كل صنف بيتعدّل لوحده.

## 4. طباعة ملصقات الباركود والأسعار
@screen items.index | الأصناف والأسعار
- من شاشة **الأصناف والأسعار** علّم على الأصناف، واضغط **طباعة ملصقات**.
- اختار **مقاس الملصق** و**نوع الباركود** و**عدد النسخ لكل صنف**.
- اضغط **متابعة للطباعة**، وبعدين **اطبع**. خلي مقاس الورق زي مقاس الملصق ومن غير هوامش.

## 5. استيراد الأصناف من Excel
@screen imports.index | استيراد البيانات
- من شاشة **استيراد البيانات** اختار **الأصناف** واضغط **متابعة**.
- اضغط **تحميل النموذج** واملاه. الأعمدة المطلوبة: اسم الصنف، والوحدة، وسعر البيع.
- ارفع الملف (xlsx أو csv)، وراجع الصفوف، وبعدين أكّد الاستيراد.
- الصنف الموجود قبل كده بيتخطّى، وسعره مابيتغيرش من الاستيراد.
- رصيد أول المدة بينزل على الفرع المختار.
`,"../../help/ar/03-pos.md":`# نقطة البيع السريعة (POS)

شاشة الكاشير باللمس أو الكيبورد أو قارئ الباركود.

## 1. اختصارات الكيبورد في الكاشير
@screen pos.index | نقطة البيع السريعة (POS)
- **F1**: دليل الاختصارات.
- **F2**: البحث والباركود.
- **F3**: اختيار العميل.
- **F4**: فاتورة جديدة في تبويب جديد.
- **F7**: خصم الفاتورة.
- **F8**: آخر المبيعات (إعادة طباعة أو مرتجع).
- **F9**: حفظ البيع.
- **F10**: إظهار أو إخفاء الأصناف.
- اكتب \`3*\` وبعدها امسح الباركود عشان تضيف 3 مرة واحدة.

## 2. تعليق فاتورة والرجوع ليها
@screen pos.index | نقطة البيع السريعة (POS)
- اضغط **فاتورة جديدة** (F4): الفاتورة اللي كنت فيها بتفضل في تبويبها.
- عشان ترجعلها اضغط على تبويبها.
- الفواتير المعلقة محفوظة على نفس الجهاز والمتصفح بس.

## 3. بيع صنف بالوزن
@screen pos.index | نقطة البيع السريعة (POS)
- الصنف اللي متفعّل فيه **يباع بالوزن** بيفتح نافذة الوزن في الكاشير.
- اختار وزن جاهز (ربع، نص، تلات تربع، كيلو) أو اكتب الوزن أو المبلغ.

## 4. الخصم وموافقة المدير
@screen pos.index | نقطة البيع السريعة (POS)
- كل فرع ليه نسبة خصم قصوى للكاشير.
- لو الخصم عدّى النسبة، عند الحفظ بتظهر **موافقة المدير**: المدير يكتب **رقم المدير** والـ PIN بتاعه.

## 5. البيع بالآجل والدفع الجزئي وتقسيم الدفع
@screen pos.index | نقطة البيع السريعة (POS)
- اختار العميل الأول (F3)، وبعدين نوع البيع: **كاش فوري** أو **آجل ذمم** أو **دفع جزئي**.
- عشان العميل يدفع بأكتر من طريقة اضغط **تقسيم**.
- العميل النقدي لازم يدفع المبلغ كله، ومايشتريش بالآجل.
- لو الفرع بيشترط وردية مفتوحة، لازم تفتح وردية قبل البيع.
`,"../../help/ar/04-returns.md":`# المرتجعات

إرجاع بضاعة من عميل من شاشة المرتجعات أو من الكاشير.

## 1. تسجيل مرتجع مبيعات
@screen returns.create | تسجيل مرتجع جديد
- من شاشة **سجل المرتجعات** افتح **تسجيل مرتجع جديد**.
- ابحث برقم الفاتورة الأصلية، وحدد الكمية المرتجعة من كل صنف. الكمية ماينفعش تزيد عن الباقي في الفاتورة.
- اختار **طريقة رد المبلغ**: **رد نقدي (من الدرج)** أو **خصم من رصيد العميل**.
- اضغط **حفظ واعتماد المرتجع**. البضاعة بترجع لمخزن الفرع.

## 2. مرتجع سريع من الكاشير
@screen pos.index | نقطة البيع السريعة (POS)
- في الكاشير اضغط **آخر المبيعات** (F8).
- قدام الفاتورة اضغط **مرتجع**، وحدد الكميات، وبعدين **تأكيد المرتجع**.

## 3. مرتجع من غير فاتورة
@screen returns.create | تسجيل مرتجع جديد
- الأصل إن المرتجع بيترتبط بفاتورته.
- اللي عنده صلاحية المرتجع بدون فاتورة بس بيظهرله **مرتجع بدون مستند أصلي** في شاشة **تسجيل مرتجع جديد**.
`,"../../help/ar/05-purchases.md":`# المشتريات والموردين وإعادة الطلب

تسجيل البضاعة اللي بتشتريها، وحساب الموردين.

## 1. تسجيل فاتورة شراء (مشتريات)
@screen purchases.create | فواتير المشتريات والتوريد
- اختار الفرع اللي هيستلم البضاعة من أعلى الشاشة الأول: البضاعة بتدخل مخزن الفرع المختار.
- من شاشة **فواتير المشتريات والتوريد** اضغط **تسجيل فاتورة شراء**.
- اختار المورد، وأضف الأصناف والكميات وأسعار الشراء.
- اكتب **المدفوع نقداً للمورد**. الباقي بيتسجل على حساب المورد.
- بعد الحفظ المخزون ومتوسط التكلفة وحساب المورد بيتحدثوا.

## 2. إعادة الطلب الذكي: أشتري إيه وكام؟
@screen purchases.smart_reorder | مساعد المشتريات وإعادة الطلب
- شاشة **مساعد المشتريات وإعادة الطلب** بترتب الأصناف حسب سرعة بيعها والأيام اللي رصيدها يكفيها.
- علّم على الأصناف واضغط **إنشاء أمر شراء مجمع**.
- هتتفتح فاتورة شراء مليانة: اختار المورد وراجع الكميات والأسعار قبل الحفظ.

## 3. إلغاء فاتورة شراء
@screen purchases.index | فواتير المشتريات والتوريد
- من شاشة **فواتير المشتريات والتوريد** اضغط **إلغاء الفاتورة وعكس المخزن** قدام الفاتورة وأكّد.
- ماينفعش لو البضاعة اتباعت أو الفاتورة عليها مرتجع.
- الفلوس اللي اتدفعت بتفضل رصيد ليك عند المورد، ومابترجعش للخزنة.

## 4. إضافة مورد جديد
@screen suppliers.index | الموردون
- من شاشة **الموردون** اضغط **إضافة مورد**.
- **اسم المورد / الشركة** بس هو المطلوب. ممكن تضيف التليفون والعنوان والرصيد الافتتاحي.
- اضغط **حفظ المورد**.

## 5. سداد دفعة لمورد
@screen suppliers.index | الموردون
- من شاشة **الموردون** اضغط **سداد دفعة** قدام المورد.
- اكتب المبلغ وطريقة الدفع والتاريخ، واضغط **تأكيد السداد والصرف**.
- حساب المورد بيتحدث على طول.
`,"../../help/ar/06-treasury-shifts.md":`# الورديات والمصروفات والخزن

فتح وقفل الوردية، وتسجيل المصروفات، والتحويل بين الخزن.

## 1. فتح وردية
@screen daily_journal.index | اليومية وحركة الدرج والورديات
- من شاشة **اليومية وحركة الدرج والورديات** اضغط **فتح وردية**.
- اكتب **الرصيد الافتتاحي للدرج** واضغط **تأكيد فتح الوردية**.
- وردية واحدة مفتوحة لكل فرع.

## 2. إغلاق (قفل) الوردية وتقرير Z
@screen daily_journal.index | اليومية وحركة الدرج والورديات
- عدّ الفلوس اللي في الدرج.
- من شاشة **اليومية وحركة الدرج والورديات** اضغط **إغلاق الوردية وتقرير اليوم**.
- اكتب **النقدية الفعلية بعد العدّ والجرد** واضغط **إغلاق الوردية واعتماد تقرير التقفيل**.
- العجز أو الزيادة بيظهروا بعد القفل، وبعدها تقدر تضغط **طباعة تقرير Z**.

## 3. تسجيل مصروف (كهربا، إيجار، مرتبات…)
@screen expenses.index | المصروفات والعهد
- من شاشة **المصروفات والعهد** اضغط **إضافة مصروف**.
- اكتب **بند المصروف / الخدمة** والمبلغ والتاريخ، واختار **مركز التكلفة / نوع المصروف** و**التصنيف** و**طريقة السداد**.
- احفظ. المصروف بيتخصم في صافي الربح، والنقدي بيتخصم من المتوقع في الدرج.

## 4. تحويل فلوس بين الخزن
@screen daily_journal.index | اليومية وحركة الدرج والورديات
- من شاشة **اليومية وحركة الدرج والورديات** اضغط **تحويل رصيد بين الخزن**.
- املا البيانات واضغط **تأكيد وحفظ التحويل**.
- مفيش زرار سحب أو إيداع نقدي منفصل: الفلوس اللي بتخرج بتتسجل مصروف.
`,"../../help/ar/07-reports.md":`# التقارير

كل التقارير في شاشة واحدة، وكل تقرير في تبويب.

## 1. تقرير المبيعات والأرباح
@screen reports.index | التقارير
- من شاشة **التقارير** افتح تبويب **المبيعات والأرباح** واختار الفترة.
- بيعرض المبيعات وتكلفة البضاعة والمصروفات وصافي الربح.
- لربح كل صنف افتح تبويب **ربحية الأصناف**.

## 2. قيمة المخزون وفروق الأرصدة
@screen reports.index | التقارير
- من شاشة **التقارير** تبويب **تقييم المخزون** بيعرض قيمة البضاعة الموجودة.
- تبويب **فروق المخزون** بيقارن إجمالي رصيد الصنف بمجموع أرصدته في الفروع.

## 3. حركة صنف معيّن
@screen items.index | الأصناف والأسعار
- حركة كل صنف (دخل وخرج) بتتفتح من قايمة الصنف في شاشة **الأصناف والأسعار**.
`,"../../help/ar/08-users-roles.md":`# المستخدمين والصلاحيات

إضافة الموظفين وتحديد كل واحد يشوف ويعمل إيه.

## 1. إضافة مستخدم (موظف أو كاشير) وتحديد فرعه
@screen users.index | المستخدمون
- من شاشة **المستخدمون** اضغط **إضافة موظف جديد**.
- املا الاسم ورقم الهاتف والدور الوظيفي وكلمة المرور.
- علّم على فروعه في **الفروع المعيّن عليها** واختار الفرع الافتراضي، وبعدين اضغط **حفظ**.
- الموظف هيغيّر كلمة المرور أول مرة يدخل. وعدد المستخدمين حسب باقتك.

## 2. رمز PIN لموافقة المدير
@screen users.index | المستخدمون
- احفظ المستخدم الأول، وبعدين افتحه للتعديل من شاشة **المستخدمون**.
- في جزء **PIN موافقة المدير بنقطة البيع** اكتب 6 أرقام وأكّدهم واضغط **حفظ الـ PIN**.
- المدير يقدر يغيّر رمزه بنفسه من **الملف الشخصي والأمان**.

## 3. نسيان أو إعادة تعيين كلمة المرور (الباسورد)
@screen users.index | المستخدمون
- من شاشة **المستخدمون** اضغط **إعادة تعيين كلمة المرور** قدام الموظف وأكّد.
- هتظهر كلمة مرور مؤقتة مرة واحدة بس: انسخها وابعتها للموظف.
- الموظف بيخرج من كل الأجهزة، وبيغيّرها أول ما يدخل.

## 4. الأدوار والصلاحيات
@screen roles.index | الأدوار والصلاحيات
- من شاشة **الأدوار والصلاحيات** حدد كل دور يقدر يشوف ويعمل إيه.
- لو شاشة أو زرار مش ظاهرين لموظف، غالباً دوره مالوش الصلاحية دي.

## 5. مين عمل إيه: سجل العمليات
@screen activity-logs.index | سجل العمليات والرقابة
- شاشة **سجل العمليات والرقابة** بتعرض التعديلات الحساسة ومين عملها وإمتى.
`,"../../help/ar/09-plans-billing.md":`# الباقة والاشتراك والدعم

حدود باقتك، وتغييرها، والتواصل مع الدعم.

## 1. حدود الباقة وترقيتها
@screen billing.index | الاشتراك والفواتير
- الباقة بتحدد عدد الفروع والمستخدمين والأصناف والفواتير، والمزايا المتاحة.
- من شاشة **الاشتراك والفواتير** تقدر تشوف باقتك وتطلب تغييرها.

## 2. التواصل مع الدعم الفني
@screen help.index | مركز المساعدة والدعم
- من شاشة **مركز المساعدة والدعم** اضغط **تواصل مع الدعم**.
`,"../../help/ar/10-customers.md":`# العملاء والتحصيل

إضافة العملاء، والآجل، وتحصيل الفلوس، وكشف الحساب.

## 1. إضافة عميل جديد وحد الائتمان
@screen customers.index | العملاء والشركات
- من شاشة **العملاء والشركات** اضغط **إضافة عميل جديد**.
- **اسم العميل** بس هو المطلوب.
- عشان تحدد أقصى مبلغ آجل اكتبه في **الحد الأقصى للآجل (سقف المديونية)**. لو سيبته فاضي يبقى من غير حد.
- لو عليه فلوس من قبل السيستم اكتبها في **الرصيد السابق / الافتتاحي**، وبعدين اضغط **حفظ العميل**.

## 2. تحصيل دفعة من عميل عليه فلوس
@screen customers.index | العملاء والشركات
- من شاشة **العملاء والشركات** اضغط **تحصيل** قدام العميل. فلتر **عليهم مديونية** بيعرض المديونين بس.
- المبلغ بيكون مكتوب بالمديونية كلها: عدّله لو دفع جزء.
- اختار طريقة الدفع والتاريخ، واضغط **تأكيد السداد والتحصيل**.
- الدفعة بتنزل من حساب العميل كله، مش من فاتورة معيّنة.

## 3. كشف حساب عميل وطباعته
@screen customers.index | العملاء والشركات
- من شاشة **العملاء والشركات** اضغط **كشف الحساب** قدام العميل.
- اختار الفترة واضغط **تصفية**، وبعدين **طباعة**.
- مفيش زرار يبعت الكشف على واتساب.
`,"../../help/ar/11-stock.md":`# المخزون: الجرد والتسوية والتحويل

عدّ البضاعة، وتعديل الرصيد، ونقلها بين الفروع.

## 1. جرد المخزون
@screen stock_counts.index | جرد المخزون
- من شاشة **جرد المخزون** اضغط **جرد جديد**. سيب **كل الفئات** لو الجرد كامل، واضغط **ابدأ الجرد**.
- امسح الباركود (كل مسحة بتزود واحد) أو اكتب **الكمية المعدودة**. واضغط **حفظ مسودة** لو هتكمّل بعدين.
- راجع **تقرير الفروق**، وبعدين اضغط **ترحيل الفروق** عشان الرصيد يتعدّل.
- الترحيل مابيرجعش. والصنف اللي ماتعدّش رصيده بيفضل زي ما هو، إلا لو اخترت إنه يبقى صفر.

## 2. تعديل رصيد صنف واحد أو تسجيل هالك
@screen items.index | الأصناف والأسعار
- من شاشة **الأصناف والأسعار** اضغط **تسوية المخزون** قدام الصنف.
- اختار **نوع الحركة** (زيادة، عجز، هالك، أو توريد)، واكتب الكمية والسبب.
- اضغط **تأكيد التسوية المخزنية**. الرصيد بيتغير على طول.
- لو عندك أكتر من فرع، اختار **المخزن / الفرع** الأول. الفرع المفتوح بيبقى متعلّم عليه، ومابيظهرش غير الفروع بتاعتك.

## 3. تحويل بضاعة بين الفروع
@screen stock_transfers.create | التحويلات المخزنية
- من شاشة **التحويلات المخزنية** اضغط **إذن تحويل مخزني جديد**.
- اختار **من مخزن / فرع** و**إلى مخزن / فرع**، وأضف الأصناف والكميات.
- اضغط زرار تنفيذ التحويل. البضاعة بتتنقل في الفرعين على طول، ومفيش خطوة استلام.
- التحويلات مش موجودة في الباقة المجانية.
`,"../../help/ar/12-invoices.md":`# فواتير المبيعات وسلة المحذوفات

البحث عن فاتورة، وطباعتها، وإلغاؤها، واسترجاع المحذوف.

## 1. البحث عن فاتورة بيع وإعادة طباعتها
@screen invoices.index | فواتير المبيعات
- من شاشة **فواتير المبيعات** ابحث برقم الفاتورة أو اسم العميل أو تليفونه.
- اضغط **طباعة إيصال كاشير 80mm** قدام الفاتورة.
- من الكاشير: **آخر المبيعات** (F8)، وبعدين **إعادة طباعة**.

## 2. إلغاء فاتورة بيع
@screen invoices.index | فواتير المبيعات
- من شاشة **فواتير المبيعات** اضغط **إلغاء الفاتورة**، واكتب السبب، وأكّد.
- لو فيها دفع نقدي بتحتاج **موافقة المدير** برقمه والـ PIN.
- البضاعة بترجع للمخزن، وحساب العميل بيتعدّل. وماينفعش تتلغي لو عليها مرتجع، والإلغاء مابيرجعش.

## 3. استرجاع حاجة اتمسحت
@screen trash.index | سلة المحذوفات
- من شاشة **سلة المحذوفات** افتح التبويب المناسب (أصناف، عملاء، موردين، فروع، مصروفات).
- اضغط **استعادة** وأكّد.
- المرتجعات والفواتير الملغية مابترجعش. و**حذف نهائي** مالوش رجوع.
`,"../../help/en/01-getting-started.md":`# First run and shop setup

The basic steps before your first sale.

## 1. Shop name, details and currency
@screen settings.index | Business Settings
- Open **Business Settings** from the side menu.
- Fill in **Business / Enterprise Name**, phone, address and tax details.
- Check the **Currency**, the time zone and when the business day starts if you work past midnight.
- Press **Save Changes** in every tab you edit.

## 2. Logo and receipt text
@screen settings.index | Business Settings
- In **Business Settings** open the **Branding & Identity** tab.
- Upload a logo for light mode and one for dark mode.
- Write the **Receipt header** (up to 6 lines) and the **Receipt footer**.
- To print the logo: in the **Printing** tab turn on **Show logo on printed receipts & invoices**.
- Press **Save Changes**.

## 3. Add branches and warehouses
@screen stores.index | Stores & Branches
- In **Stores & Branches** check the main branch or add your other branches.
- Your plan sets how many branches you can have.

## 4. Change the system language
- Open the user menu at the top of the screen and press the name of the other language (**English** or **العربية**).
- The choice is saved for each user separately.
`,"../../help/en/02-items.md":`# Items, prices, barcodes and import

Everything about items: adding, pricing, labels and importing from Excel.

## 1. Add an item category
@screen categories.index | Item Categories
- In **Item Categories** press **Add New Category**.
- Categories help the cashier find an item faster.

## 2. Add a new item
@screen items.index | Items & Prices
- In **Items & Prices** press the button to add a new item.
- Fill in the item name and its code or barcode, and choose the **Category / Section** and the unit.
- Enter **Last purchase price** and **Selling Price**. The **Wholesale price** is optional; 0 means same as retail.
- Enter the **Reorder Point (Safety Level)** so the item shows as low when its stock drops.
- If the item is sold by weight, turn on **Sold by weight**.

## 3. Change an item's selling price
@screen items.index | Items & Prices
- In **Items & Prices** press **Edit** next to the item.
- Change the **Selling Price** or the **Wholesale price**, then press **Save**.
- There is no bulk price change: each item is edited on its own.

## 4. Print barcode and price labels
@screen items.index | Items & Prices
- In **Items & Prices** tick the items and press **Print labels**.
- Choose the **Label size**, the **Barcode type** and the **Copies per item**.
- Press **Continue to print**, then **Print**. Use a paper size equal to the label, with no margins.

## 5. Import items from Excel
@screen imports.index | Data import
- In **Data import** choose **Items** and press **Continue**.
- Press **Download template** and fill it in. Required columns: item name, unit and selling price.
- Upload the file (xlsx or csv), review the rows, then confirm the import.
- Items that already exist are skipped; the import does not change their prices.
- Opening stock goes to the selected branch.
`,"../../help/en/03-pos.md":`# Quick point of sale (POS)

The cashier screen, by touch, keyboard or barcode scanner.

## 1. Keyboard shortcuts at the till
@screen pos.index | Quick POS
- **F1**: list of shortcuts.
- **F2**: search and barcode.
- **F3**: choose the customer.
- **F4**: new order in a new tab.
- **F7**: invoice discount.
- **F8**: recent sales (reprint or return).
- **F9**: save the sale.
- **F10**: show or hide the items.
- Type \`3*\` and then scan the barcode to add 3 at once.

## 2. Hold an order and resume it
@screen pos.index | Quick POS
- Press **New Order** (F4): the order you were in stays in its tab.
- To resume it, press its tab.
- Held orders are kept on the same device and browser only.

## 3. Sell an item by weight
@screen pos.index | Quick POS
- An item with **Sold by weight** turned on opens the weight window at the till.
- Pick a ready weight (quarter, half, three quarters or one kilo) or type the weight or the amount.

## 4. Discounts and manager approval
@screen pos.index | Quick POS
- Each branch has a maximum discount for the cashier.
- Above it, **Manager approval** appears when saving: the manager types the **Manager number** and their PIN.

## 5. Credit sales, part payment and split payment
@screen pos.index | Quick POS
- Choose the customer first (F3), then the sale type: **Instant Cash**, **Credit** or **Partial**.
- To pay with more than one method press **Split**.
- The walk-in cash customer must pay in full and cannot buy on credit.
- If the branch requires an open shift, open one before selling.
`,"../../help/en/04-returns.md":`# Returns

Take goods back from a customer, from the returns screen or from the till.

## 1. Record a sales return
@screen returns.create | New return
- From **Returns Register** open the **New return** screen.
- Search by the original invoice number and set the returned quantity of each item. It cannot be more than what is left on the invoice.
- Choose the **Refund method**: **Cash refund (from the drawer)** or **Credit to customer balance**.
- Press **Confirm & Save Return**. The goods go back to the branch stock.

## 2. Quick return from the till
@screen pos.index | Quick POS
- In the POS press **Recent sales** (F8).
- Next to the invoice press **Return**, set the quantities, then **Confirm return**.

## 3. Return without an invoice
@screen returns.create | New return
- A return normally belongs to its invoice.
- Only users with the permission for it see **Return without a source document** on the **New return** screen.
`,"../../help/en/05-purchases.md":`# Purchases, suppliers and reordering

Record the goods you buy, and keep supplier accounts.

## 1. Record a purchase invoice
@screen purchases.create | Purchase & Supply Invoices
- First choose the receiving branch at the top of the screen: the goods go into the selected branch.
- In **Purchase & Supply Invoices** press **New Purchase Invoice**.
- Choose the supplier, and add the items, quantities and purchase prices.
- Enter **Cash Paid to Supplier**. The rest goes on the supplier's account.
- After saving, the stock, the average cost and the supplier's account are updated.

## 2. Smart reorder: what to buy and how much
@screen purchases.smart_reorder | Purchasing Assistant & Reorder
- **Purchasing Assistant & Reorder** ranks items by how fast they sell and how many days the stock will last.
- Tick the items and press **Create Batch PO**.
- A filled-in purchase invoice opens: choose the supplier and check quantities and prices before saving.

## 3. Cancel a purchase invoice
@screen purchases.index | Purchase & Supply Invoices
- In **Purchase & Supply Invoices** press **Cancel Invoice & Reverse Stock** next to the invoice and confirm.
- It is not possible if the goods were sold or the invoice has returns.
- Money already paid stays as your credit with the supplier; it does not go back to the treasury.

## 4. Add a supplier
@screen suppliers.index | Suppliers & Companies
- In **Suppliers & Companies** press **Add Supplier**.
- Only the **Supplier Name** is required. You can add the phone, address and opening balance.
- Press **Save supplier**.

## 5. Pay a supplier
@screen suppliers.index | Suppliers & Companies
- In **Suppliers & Companies** press **Pay Supplier** next to the supplier.
- Enter the amount, the method and the date, then press **Confirm Payment**.
- The supplier's account is updated at once.
`,"../../help/en/06-treasury-shifts.md":`# Shifts, expenses and treasury

Open and close a shift, record expenses and move money between accounts.

## 1. Open a shift
@screen daily_journal.index | Daily Journal, Cash Drawer & Shifts
- In **Daily Journal, Cash Drawer & Shifts** press **Open Shift**.
- Enter the **Opening Drawer Balance (Shift Float)** and press **Confirm Opening Shift**.
- Each branch can have one open shift.

## 2. Close a shift and the Z report
@screen daily_journal.index | Daily Journal, Cash Drawer & Shifts
- Count the cash in the drawer.
- In **Daily Journal, Cash Drawer & Shifts** press **Close shift**.
- Enter **Actual Counted Cash in Drawer** and press **Close Shift & Approve Z-Report**.
- The shortage or surplus shows after closing; then you can press **Print Z-Report**.

## 3. Record an expense (electricity, rent, salaries…)
@screen expenses.index | Expenses & Custody
- In **Expenses & Custody** press **Add Expense**.
- Enter the **Expense Title / Item**, the amount and the date, and choose the **Cost Center**, the **Category** and the **Payment Method**.
- Save. The expense lowers net profit, and a cash one lowers the cash expected in the drawer.

## 4. Move money between accounts
@screen daily_journal.index | Daily Journal, Cash Drawer & Shifts
- In **Daily Journal, Cash Drawer & Shifts** press **Transfer Between Accounts**.
- Fill it in and press **Confirm & Save Transfer**.
- There is no separate cash in or cash out button: money that leaves is recorded as an expense.
`,"../../help/en/07-reports.md":`# Reports

All reports are on one screen, each in its own tab.

## 1. Sales and profit report
@screen reports.index | Financial & Profit Reports
- In **Financial & Profit Reports** open the **Sales & Profit** tab and choose the period.
- It shows sales, cost of goods, expenses and net profit.
- For the profit of each item open the **Item Profitability** tab.

## 2. Stock value and stock differences
@screen reports.index | Financial & Profit Reports
- In **Financial & Profit Reports** the **Inventory Valuation** tab shows the value of the goods you have.
- The **Stock Drift** tab compares an item's total stock with the sum of its branches.

## 3. Movements of one item
@screen items.index | Items & Prices
- The movements of an item (in and out) open from its row in **Items & Prices**.
`,"../../help/en/08-users-roles.md":`# Users and permissions

Add your staff and decide what each one can see and do.

## 1. Add a user (employee or cashier) and set their branch
@screen users.index | Users
- In **Users** press **Add New Employee**.
- Fill in the name, phone number, job role and password.
- Tick their branches in **Assigned branches**, choose the default branch, then press **Save**.
- They must change the password at first sign-in. Your plan sets how many users you can have.

## 2. Manager approval PIN
@screen users.index | Users
- Save the user first, then open them for editing in **Users**.
- Under **POS Manager Approval PIN** type 6 digits, confirm them and press **Save PIN**.
- A manager can change their own PIN from **Profile & security**.

## 3. Forgotten password: reset it
@screen users.index | Users
- In **Users** press **Reset password** next to the employee and confirm.
- A temporary password appears once only: copy it and give it to them.
- They are signed out everywhere and must change it when they sign in.

## 4. Roles and permissions
@screen roles.index | Roles & Permissions
- In **Roles & Permissions** decide what each role can see and do.
- If a screen or button does not show for someone, their role most likely lacks the permission.

## 5. Who did what: the activity log
@screen activity-logs.index | Activity & Audit Log
- **Activity & Audit Log** shows sensitive changes, who made them and when.
`,"../../help/en/09-plans-billing.md":`# Plan, subscription and support

Your plan's limits, changing it, and contacting support.

## 1. Plan limits and upgrades
@screen billing.index | Subscription & billing
- The plan sets the number of branches, users, items and invoices, and which features you have.
- In **Subscription & billing** you can see your plan and request a change.

## 2. Contact support
@screen help.index | Help & Support Center
- In **Help & Support Center** press the contact support button.
`,"../../help/en/10-customers.md":`# Customers and collections

Add customers, sell on credit, collect money and print statements.

## 1. Add a customer and a credit limit
@screen customers.index | Customers & Companies
- In **Customers & Companies** press **Add New Customer**.
- Only the **Customer Name** is required.
- To cap what they can owe, fill in **Credit Limit**. Empty means no limit.
- If they owed you before the system, enter it in **Previous / Opening Balance**, then press **Save customer**.

## 2. Collect a payment from a customer who owes
@screen customers.index | Customers & Companies
- In **Customers & Companies** press **Collect** next to the customer. The **With Outstanding Debt** filter shows only those who owe.
- The amount is filled in with the whole debt: change it if they paid part of it.
- Choose the payment method and date, then press **Confirm Collection**.
- The payment lowers the customer's whole balance, not one chosen invoice.

## 3. Customer statement and printing it
@screen customers.index | Customers & Companies
- In **Customers & Companies** press **Account Statement** next to the customer.
- Choose the dates and press **Filter**, then **Print**.
- There is no button to send the statement on WhatsApp.
`,"../../help/en/11-stock.md":`# Stock: counting, adjusting and transferring

Count your goods, correct a balance and move stock between branches.

## 1. Stocktake (stock count)
@screen stock_counts.index | Stocktake
- In **Stocktake** press **New stocktake**. Leave **All categories** for a full count and press **Start counting**.
- Scan barcodes (each scan adds one) or type the **Counted qty**. Press **Save draft** to continue later.
- Check the **Variance report**, then press **Post differences** to correct the stock.
- Posting cannot be undone. Items you did not count keep their stock unless you choose to set them to zero.

## 2. Adjust one item's stock or record waste
@screen items.index | Items & Prices
- In **Items & Prices** press **Stock Adjustment** next to the item.
- Choose the **Movement Type** (in, out, waste or inflow), and enter the quantity and the reason.
- Press **Confirm Stock Adjustment**. The stock changes at once.
- With more than one branch, choose the **Store / Branch** first. The open branch is already selected, and only your own branches are listed.

## 3. Transfer stock between branches
@screen stock_transfers.create | Stock Transfers
- In **Stock Transfers** press **New Stock Transfer Order**.
- Choose **From Store / Branch** and **To Store / Branch**, and add the items and quantities.
- Press the button that executes the transfer. Both branches change at once; there is no receiving step.
- Transfers are not part of the free plan.
`,"../../help/en/12-invoices.md":`# Sales invoices and the recycle bin

Find, reprint and cancel an invoice, and restore what was deleted.

## 1. Find a sales invoice and reprint it
@screen invoices.index | Sales Invoices
- In **Sales Invoices** search by invoice number, customer name or phone.
- Press **Print 80mm Thermal Receipt** next to the invoice.
- From the till: **Recent sales** (F8), then **Reprint**.

## 2. Cancel a sales invoice
@screen invoices.index | Sales Invoices
- In **Sales Invoices** press **Cancel Invoice**, type the reason and confirm.
- If it has cash payments it needs **Manager approval** with the manager's number and PIN.
- The goods go back to stock and the customer's balance is corrected. An invoice with returns cannot be cancelled, and cancelling cannot be undone.

## 3. Restore something that was deleted
@screen trash.index | Recycle Bin
- In **Recycle Bin** open the right tab (items, customers, suppliers, branches, expenses).
- Press **Restore** and confirm.
- Returns and cancelled invoices cannot be restored. **Permanent Delete** cannot be undone.
`});function ye(e){let t=String(e??``).replace(/\r\n/g,`
`).split(`
`),n=``,r=[],i=[],a=null;for(let e of t){let t=e.trim();if(t&&!t.startsWith(`@screen `)){if(t.startsWith(`# `)&&!n)n=t.slice(2).trim();else if(t.startsWith(`## `))a={heading:t.slice(3).trim(),paragraphs:[],bullets:[]},i.push(a);else if(t.startsWith(`- `)||t.startsWith(`* `)){let e=t.slice(2).trim();a||(a={heading:``,paragraphs:[],bullets:[]},i.push(a)),a.bullets.push(Q(e))}else a?a.paragraphs.push(Q(t)):r.push(Q(t))}}return{title:n,intro:r,sections:i}}function Q(e){let t=[],n=/(\*\*[^*]+\*\*|`[^`]+`)/g,r=0,i;for(;(i=n.exec(e))!==null;){i.index>r&&t.push({type:`text`,value:e.slice(r,i.index)});let a=i[0];a.startsWith(`**`)&&a.endsWith(`**`)?t.push({type:`bold`,value:a.slice(2,-2)}):a.startsWith("`")&&a.endsWith("`")&&t.push({type:`code`,value:a.slice(1,-1)}),r=n.lastIndex}return r<e.length&&t.push({type:`text`,value:e.slice(r)}),t}function be(){let e=w(),t=C(),r=T(),{t:i}=o(),s=n(!1),c=n(``),l=n(``),u=a(()=>{let e=r.locale===`en`?`en`:`ar`,t=[];for(let[n,r]of Object.entries(ve)){let a=n.match(/\/help\/(ar|en)\/(\d+)-([a-z0-9-]+)\.md$/i);if(!a)continue;let[,o,s,c]=a;if(o!==e)continue;let l=ye(r);t.push({slug:c,order:Number(s),title:l.title||i(`help.categories.${c}`),categoryLabel:i(`help.categories.${c}`),intro:l.intro,sections:l.sections})}return t.sort((e,t)=>e.order-t.order)}),d=a(()=>{let e=c.value.trim().toLowerCase();return e?u.value.filter(t=>t.title.toLowerCase().includes(e)||t.categoryLabel.toLowerCase().includes(e)):u.value}),p=a(()=>{let e=d.value;return e.length===0?null:e.find(e=>e.slug===l.value)||e[0]});return f(()=>e?.query?.article,e=>{typeof e==`string`&&e.trim()!==``?l.value=e.trim():!l.value&&u.value.length>0&&(l.value=u.value[0].slug)},{immediate:!0}),{isLoading:s,searchQuery:c,articles:u,filteredArticles:d,activeSlug:l,activeArticle:p,selectArticle:n=>{l.value=n,e&&t&&e.query?.article!==n&&t.replace({query:{...e.query,article:n}}).catch(()=>{})}}}var $={class:`space-y-6 max-w-6xl mx-auto font-tajawal pb-12`,"data-testid":`help-view`},xe=[`href`],Se=[`title`],Ce={key:1,class:`grid grid-cols-1 lg:grid-cols-12 gap-6 items-start`},we={class:`lg:col-span-4`},Te={class:`lg:col-span-8`},Ee={__name:`HelpView`,setup(e){let{isLoading:n,searchQuery:a,filteredArticles:o,activeSlug:s,activeArticle:d,selectArticle:f}=be(),{supportHref:m}=E();return(e,g)=>(u(),l(`div`,$,[i(x,{title:e.$t(`help.title`),subtitle:e.$t(`help.subtitle`),icon:r(_)},{actions:ee(()=>[r(m)?(u(),l(`a`,{key:0,href:r(m),target:`_blank`,rel:`noopener noreferrer`,"data-testid":`contact-support-btn`,class:`min-h-[44px] px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs flex items-center justify-center gap-2 shadow-sm transition active:scale-95`},[i(r(b),{class:`w-4 h-4`}),c(`span`,null,p(e.$t(`help.contact_support`)),1)],8,xe)):(u(),l(`span`,{key:1,"data-testid":`contact-support-btn`,class:`min-h-[44px] px-4 py-2.5 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 font-bold text-xs flex items-center justify-center gap-2`,title:e.$t(`help.support_not_configured`)},[i(r(b),{class:`w-4 h-4`}),c(`span`,null,p(e.$t(`help.contact_support`)),1)],8,Se))]),_:1},8,[`title`,`subtitle`,`icon`]),r(n)?(u(),h(N,{key:0})):(u(),l(`div`,Ce,[c(`div`,we,[i(K,{articles:r(o),"active-slug":r(d)?.slug||r(s),"search-query":r(a),"onUpdate:searchQuery":g[0]||=e=>t(a)?a.value=e:null,onSelect:r(f)},null,8,[`articles`,`active-slug`,`search-query`,`onSelect`])]),c(`div`,Te,[r(d)?(u(),h(_e,{key:0,article:r(d),"support-href":r(m)},null,8,[`article`,`support-href`])):(u(),h(S,{key:1,icon:r(_),title:e.$t(`help.no_articles_title`),description:e.$t(`help.no_articles_desc`),"action-label":e.$t(`help.search_clear`),onAction:g[1]||=e=>a.value=``},null,8,[`icon`,`title`,`description`,`action-label`]))])]))]))}};export{Ee as default};