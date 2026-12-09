{{--
    Store profile fields, shared by the opening application and "My store".
    `$profile` is a Store, a StoreApplication or null. `$currentLogo` is the
    logo already saved for it, when the form edits something that keeps it.
--}}
<div class="grid gap-5 sm:grid-cols-2">
    <x-form.input name="name" label="اسم المتجر" :value="$profile?->name" required minlength="2" maxlength="120" />
    <x-form.input name="phone" type="tel" label="هاتف المتجر" :value="$profile?->phone" required
                  hint="يظهر للمشترين للتواصل وإتمام الطلب." />
</div>

<x-form.textarea name="description" label="وصف المتجر" :value="$profile?->description" rows="3" maxlength="1000"
                 hint="نبذة قصيرة عمّا يبيعه المتجر (اختياري)." />

<div class="grid gap-5 sm:grid-cols-2">
    <x-form.select name="governorate_id" label="المحافظة" :options="$governorates" :value="$profile?->governorate_id" required placeholder="اختر المحافظة" />
    <x-form.input name="city" label="المدينة / المنطقة" :value="$profile?->city" required maxlength="80" />
</div>

<x-form.input name="address_line" label="العنوان التفصيلي" :value="$profile?->address_line" required maxlength="255" />

<x-form.file name="logo" label="شعار المتجر" :current="$currentLogo ?? null" hint="اختياري." />
