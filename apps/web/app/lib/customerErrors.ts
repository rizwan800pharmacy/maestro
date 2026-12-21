type ErrorPayload={errors?:Record<string,unknown>;message?:string};
export function customerError(payload:ErrorPayload,ar:boolean,fallback:string):string {
 if(!ar)return Object.values(payload.errors||{}).flat().join(' ')||payload.message||fallback;
 const fields=payload.errors||{};
 if(fields.identifier)return 'يرجى إدخال بريد إلكتروني أو رقم هاتف صحيح مع رمز الدولة.';
 if(fields.code)return 'رمز التحقق غير صحيح أو منتهي الصلاحية.';
 if(fields.phone)return 'يرجى إدخال رقم هاتف صحيح مع رمز الدولة.';
 if(fields.email||fields.profile_email)return 'يرجى إدخال بريد إلكتروني صحيح.';
 if(fields.date_of_birth)return 'يرجى إدخال تاريخ ميلاد صحيح غير مستقبلي.';
 if(fields.name)return 'يرجى إدخال الاسم الكامل بصورة صحيحة.';
 if(fields.coupon_code)return 'رمز الخصم غير صالح أو منتهي الصلاحية أو مستنفد.';
 if(fields.similar_consent)return 'يرجى اختيار سيارة مشابهة للمتابعة.';
 if(fields.vehicle_id)return 'السيارة غير متاحة للتواريخ المحددة. يرجى اختيار تواريخ أو سيارة أخرى.';
 if(fields.quote_fingerprint)return 'تغير السعر التقديري. يرجى مراجعة السعر الجديد قبل الإرسال.';
 if(fields.document||fields.type)return 'يرجى التحقق من نوع المستند وحجمه وصيغته.';
 if(fields.consent)return 'يرجى الموافقة على التواصل قبل إرسال الطلب.';
 return 'تعذر إكمال الطلب. يرجى التحقق من البيانات والمحاولة مرة أخرى.';
}
