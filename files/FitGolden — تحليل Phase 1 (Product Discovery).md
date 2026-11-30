# FitGolden — تحليل Phase 1 (Product Discovery)

*Product Analyst review · 6 نوفمبر 2026 · كل البنود الواردة هنا Proposed / Open ما لم يُذكر غير ذلك*

## ملاحظة منهجية

تم استخدام الـ skill `product-project-analyst` كمنهجية أساسية. هو يحدد workflow عام: problem، users، requirements، MVP، roadmap. ويحدد قواعد زي النقد المباشر، وفصل الـ facts عن الـ assumptions، وعدم كتابة code بدري. لكنه لا يحتوي على templates أو rules مخصصة لـ FitGolden غير إشارة عامة لأدوار Owner / Trainer / Client.

افتراض: **لا يوجد code متنفذ حتى الآن**. (يحتاج تأكيد.)

---

## 1. التقييم العام: Revise ثم نكمل

القرارات المؤكدة قوية في حاجات مهمة:

- الـ approval قبل ربط العميل بالمدرب.
- coach واحد بس لكل عميل.
- الحفاظ على الـ history.
- الفصل بين الـ exercise library والـ assigned schedule.

لكن فيه **3 فجوات أساسية** لازم تتحسم قبل أي PRD:

1. مفيش تعريف لـ business context، يعني مين الـ Owner بالظبط.
2. الـ Free Client مالوش مصدر تمارين.
3. مش واضح مين يشوف الـ data بعد انتهاء العلاقة.

---

## 2. تناقضات وغموض في المتطلبات المؤكدة

| # | المشكلة | ليه مهمة | الأولوية |
| --- | --- | --- | --- |
| I1 | **الـ Owner والـ business model:** إن الـ Owner يضيف coaches ويولّد codes يوحي بنظام مغلق (جيم بيدير مدربينه). لكن "free platform" و"Free Client مستقل" يوحيان بمنصة مفتوحة. وكمان مين هيدفع الاستضافة؟ | بيغيّر الـ permissions والـ onboarding والجوانب القانونية | P0 |
| I2 | **الـ Free Client مالوش exercise source:** المؤكد إنه يشوف صور وفيديوهات تمارين، لكن الـ library الوحيدة المذكورة private للـ coach. | محتاج global library، ومحتاج نعرف مين يملكها ومصدر الميديا (حقوق وتكلفة تخزين) | P0 |
| I3 | **الـ data بعد إنهاء العلاقة:** "الـ history يفضل available" لمين؟ للعميل أكيد. للمدرب السابق؟ ولو العميل راح لمدرب تاني، هل التاني يشوف history القديم؟ | privacy | P0 |
| I4 | **إنهاء العميل للعلاقة:** العميل "يطلب" الإنهاء، والمدرب "ينهي". كلمة "request" ممكن تعني إن المدرب لازم يوافق، وده يحبس العميل. | سلوك مش واضح | P1 |
| I5 | **Delete مقابل Preservation:** الـ Owner يحذف clients وcoaches، وفي نفس الوقت الـ history لازم يتحفظ. الحذف hard ولا deactivate؟ وإيه مصير عملاء المدرب المحذوف وschedules بتاعته؟ | تضارب مباشر بين قاعدتين | P1 |
| I6 | **الـ coach code "fixed":** لو اتسرّب مفيش طريقة تبطله. والشكل `FG-AHMED-2026` سهل التخمين (اسم + سنة). والـ approval بيخفف الخطر مش بيلغيه. وهل "2026" معناها expiry؟ | security وspam | P1 |
| I7 | **التسجيل:** الـ Owner "يضيف clients"، لكن هل العملاء بيسجلوا بأنفسهم؟ وأول login للمدرب اللي الـ Owner أضافه بيتم إزاي؟ | مسارات تسجيل غير معرّفة | P1 |
| I8 | **Client With Coach والـ personal schedules:** هل يقدر يعمل personal schedule جنب schedule المدرب؟ وإيه اللي يحصل لـ personal schedules عند الربط أو الفك؟ | حالة الـ client غير محددة | P1 |

---

## 3. مصطلحات محتاجة تعريف (قبل ما نكتب Business Rules)

- **Workout Schedule:** خطة أسبوعية متكررة (Day A / B / C)، ولا جدول بتواريخ؟ ده اللي بيحدد يعني إيه "تمرين النهارده".
- **Template مقابل Schedule:** هل الـ template بيتنسخ للعميل (copy)، ولا يفضل مربوط به؟ المرشّح هو الـ copy (*Proposed*)، لأن الربط الحي هيكسر الـ history عند أي تعديل.
- **Training days:** أيام مخططة ولا أيام اتسجل فيها تمرين فعلاً؟
- **Progress:** إيه المقاييس بالظبط؟ (أقصى وزن، total volume، PRs؟)
- **أنواع التمارين:** هل weight + reps بس؟ إيه حكم bodyweight والتمارين الزمنية زي plank؟ والوحدة kg بس؟
- **Submit exercise:** هل يقدر العميل يعدّل بعد الـ submit؟

---

## 4. هل الـ MVP واقعي؟

**الـ core واقعي** مع Laravel + React: auth وroles وCRUD وrelationship approval وset logging. لكن لا يمكن إعطاء تقدير زمني من غير حجم الفريق والـ deadline.

اللي بيخلّي الـ MVP يتضخم:

- **رفع صور وفيديوهات:** تخزين وbandwidth. بديل أبسط للـ MVP هو روابط خارجية (*Proposed*).
- **حاجات "صغيرة" مجتمعة:** Google auth، invitation links، email notifications، templates، progress charts.
- **الـ Free Client mode:** هو عملياً منتج تاني (personal workout tracker). في المجال ده تطبيقات كتير، وده assumption لأن البحث لسه ما اتعملش. السؤال النقدي: هل هو هدف أساسي ولا قناة جذب للمدربين؟ لو قناة جذب، يتبسّط جداً في الـ MVP.
- **الـ Payments:** مكانها Phase 7 فعلاً، والاتفاق إنها بعد الإطلاق.

---

## 5. أهم الـ Edge Cases

### العلاقات

- العميل يبعت requests لأكتر من مدرب، واتنين يقبلوا في نفس اللحظة. قاعدة "coach واحد" لازم تتفرض في الـ backend/DB مش في الـ UI بس (race condition).
- request معلّق والمدرب اتعمله deactivate، أو العميل اتحذف.
- request اتقبل ومدرب تاني قبل نفس العميل.
- بعد الرفض، هل يقدر يبعت تاني فوراً؟ (spam)
- الإنهاء وسط workout شغال.

### البيانات

- المدرب يحذف exercise مستخدم في schedules وhistory. الـ history لازم يعرض اسم التمرين وقت التسجيل، يعني archive بدل delete (*Proposed*).
- المدرب يعدّل target بعد ما العميل سجّل. المقارنة تكون بالـ target القديم ولا الجديد؟
- العميل فاتح schedule قديمة والمدرب عدّلها (stale data).

### تسجيل الأداء

- العميل يقفل التطبيق بعد Set 2. هل في draft محفوظ؟ (غالباً مستخدمين الجيم إنترنتهم ضعيف، وده assumption.)
- عدد sets الفعلي مختلف عن المخطط.
- قيم غير منطقية (0 reps، 5000 kg) وأوزان عشرية.
- double-submit بيعمل records مكررة.
- تسجيل لتاريخ فات، أو تمرين مرتين في نفس اليوم.

### Security / Privacy

- المدرب يشوف عملاءه فقط. والـ Owner هل فعلاً محتاج يشوف performance logs؟ (least privilege)
- الـ endpoint اللي بيتحقق من الـ code محتاج rate limiting، ومايكشفش معلومات عن المدرب قبل الموافقة.

---

## 6. الأسئلة المفتوحة

### P0 — مطلوبة للخطوة الجاية

1. **(I1)** الـ Owner مين؟ كيان واحد بيدير مدربينه (جيم/شركة)، ولا مشغّل منصة بيضم مدربين مستقلين؟
2. مين الجمهور المستهدف الفعلي، وفي أي بلد؟ وواجهة المستخدم عربي RTL، إنجليزي، ولا الاتنين؟
3. إيه الهدف من إن المنصة free، ومين هيدفع تكاليف التشغيل؟
4. في مدربين حقيقيين جاهزين يجرّبوا؟ وحجم الفريق والـ deadline إيه؟

### P1 / P2

I2 إلى I8 والمصطلحات والـ edge cases، تتناقش بالترتيب في الخطوات الجاية.

---

## 7. الخطوة المقترحة الجاية

**Problem, Target Users & Business Context**، لأنها Phase 1 أصلاً ولسه ما اتحسمتش، وكل حاجة بعدها بتتبني عليها (permissions، onboarding، حتى شكل الـ Free mode).

الترتيب بعدها (*Proposed*):

1. مصدر التمارين للـ Free Client (I2).
2. دورة حياة العلاقة والـ data access (I3–I5).
3. هيكل الـ workout والمصطلحات.
4. تحديد الـ MVP cut.

كل اللي فوق **Proposed / Open**، ولم تُعتبر أي حاجة Confirmed غير اللي في الـ brief.
