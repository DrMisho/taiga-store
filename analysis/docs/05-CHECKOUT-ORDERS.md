# 05 — Shopping Cart, Multi-Store Checkout & Store Orders

## 1. سيناريو مُلزِم
المشتري يختار 5 وحدات/بنود: 3 منتجات من متجر X و2 من متجر Y. عند التأكيد:

```text
checkout_group #CG-000101 (buyer B)
├── store_order #SO-000201 (store X) -> items X1, X2, X3 -> status pending
└── store_order #SO-000202 (store Y) -> items Y1, Y2      -> status pending
```

- التاجر X يرى `SO-000201` فقط ويستطيع الوصول لبيانات المشتري اللازمة للتواصل.
- التاجر Y يرى `SO-000202` فقط.
- المشتري يرى المجموعة وبداخلها «طلب المتجر X» و«طلب المتجر Y» كلٌ بحالة وإجمالي مستقلين.
- إلغاء `SO-000201` في حالة `pending` لا يغير `SO-000202` ولا يحذف `checkout_group`.

## 2. Server-side cart
- السلة مرتبطة بالمشتري المسجل (`cart_items` مع unique `(buyer_id, product_id)`).
- تحديث الكمية بين 1 و99؛ إظهار اسم المنتج وصورة وسعره الحالي وإجمالي تقريبي.
- المنتجات المعطلة أو المتاجر المنتهية الاشتراك تُعرض كعناصر غير متاحة داخل السلة، ويجب تعديل السلة/إعادتها للإتاحة قبل الشراء.
- لا حاجة لـ Cart + CartItems منفصلين أو Guest Cart في MVP.

## 3. checkout endpoint واحد
`POST /api/v1/checkouts` يقبل:

**حالة السلة**:
```json
{
  "source": "cart",
  "buyer_note": "يرجى الاتصال بعد العصر",
  "governorate_id": 1
}
```

**حالة الطلب المباشر**:
```json
{
  "source": "direct",
  "items": [{"product_id": 42, "quantity": 2}],
  "buyer_note": null,
  "governorate_id": 1
}
```

- `Idempotency-Key: <unique-uuid>` إلزامي؛ التحقق من المستخدم والحمولة نفسها.
- الاسم والهاتف للطلب يؤخذان من ملف حساب المشتري (`users`)؛ لا يُقبل التلاعب بهوية المشتري من body.
- يرسل التطبيق في خطوة التأكيد تفاصيل الأسعار التي عرضها على المستخدم (`expected_prices` إلزامية وتحمل السعر الذي عُرض للمشتري لكل product). عند اختلاف السعر أو التوفر، يرجع `409 CART_CHANGED` بتفاصيل الأسعار الجديدة ويطلب إعادة التأكيد. **لا تُنشئ طلبًا جزئيًا**.

## 4. Algorithm داخل Transaction
1. تحقق Buyer + Idempotency-Key + schema validation.
2. جلب عناصر السلة أو عناصر الطلب المباشر، منع الإدخالات الفارغة والمكررة، سقف 30 سطرًا في Checkout.
3. قراءة المنتجات والمتاجر والتصنيفات والاشتراكات؛ فرض شروط قابلية الشراء وتطابق expected_prices إن زُوّدت (الموبايل يجب إرسالها من شاشة التأكيد).
4. احسب `unit_price` من قاعدة البيانات، `line_total = qty * unit_price` باستخدام Decimal آمن؛ احسب لكل متجر المجموع.
5. أنشئ `checkout_group`, طلب StoreOrder واحدًا **لكل store_id**، وOrderItems باستخدام snapshots.
6. سجل انتقال ابتدائي `null -> pending` لكل StoreOrder.
7. إذا source=cart أفرغ عناصر السلة المطلوبة داخل نفس transaction. إذا direct لا تغيّر السلة.
8. احفظ علاقة idempotency بالنتيجة والتوقيع، ثم Commit.
9. ارجع Payload المجموعة والأوامر؛ في إعادة الإرسال رجّع النتيجة الأصلية دون تكرار.

**ملاحظة تنفيذية:** من أجل ضمان عدم وقوع طلب وقت تعطيل متجر/اشتراك بالتزامن، يجب ترتيب القراءة والقفل ومراجعة شروط الاشتراك ضمن transaction، وإجراء اختبارات التزامن. عدم وجود مخزون محجوز لا يتطلب قفل كمية.

## 5. حالات طلب المتجر
```text
pending ──merchant──> confirmed ──merchant──> processing ──merchant──> completed
   │                     │
   └──buyer/merchant────> cancelled <────merchant
```

| Status | Meaning | Buyer action | Merchant action |
|---|---|---|---|
| `pending` | أُرسل للمتجر بانتظار تواصل وتأكيد | Cancel | Confirm / Cancel |
| `confirmed` | تواصل التاجر واتُّفق مبدئيًا على الطلب | Read | Start processing / Cancel |
| `processing` | يجري التجهيز/التسليم خارج النظام | Read | Complete |
| `completed` | أغلق التاجر الطلب بعد التسليم الخارجي | Read | none |
| `cancelled` | ألغي طلب هذا المتجر | Read | none |

- المشتري **لا يلغي** بعد التأكيد إلكترونيًا؛ يتواصل مع التاجر. التاجر يلغي حتى قبل بدء `processing`.
- أي تغيير حالة يستدعي خدمة Transition مركزية ضمن transaction ويضيف History row، لا يغيّرstatus مباشرة.
- رقم هاتف المشتري لا يُعرض في قوائم عامة أو تفاصيل متاجر أخرى.

## 6. الإجماليات
- `line_total` = سعر الوحدة المثبت × الكمية.
- `store_order.total_amount` = مجموع بنوده وقت الإنشاء.
- `checkout_group.total_amount` = مجموع `store_order.total_amount` وقت الإنشاء (historical).
- `active_total_amount` في شاشة المشتري = مجموع طلبات المتاجر التي ليست `cancelled` (حقل محسوب فقط).
- **لا** `shipping_fee`, `tax`, `paid_amount`, `merchant_revenue` في MVP.

## 7. أمثلة الخطأ
- `401 UNAUTHENTICATED` دون رمز دخول.
- `403 FORBIDDEN` مشتري يحاول الاطلاع على طلب شخص آخر.
- `409 CART_CHANGED` المنتج لم يعد متاحًا أو السعر المعروض تغير.
- `409 INVALID_ORDER_TRANSITION` إلغاء طلب غير `pending` بواسطة المشتري.
- `409 IDEMPOTENCY_KEY_REUSED` إعادة المفتاح نفسه مع body مختلف.
- `422 VALIDATION_FAILED` كمية غير صالحة أو سلة فارغة.
