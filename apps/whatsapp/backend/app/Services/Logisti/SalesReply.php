<?php
namespace App\Services\Logisti;

/** Compose sales replies from workflow facts, never from model-generated availability claims. */
class SalesReply
{
    public function compose(array $state, string $language): string
    {
        $ar = $language === 'ar';
        $location = $state['location'] ?? null;
        $area = $state['quantity_sqm'] ?? null;
        $warehouses = $state['warehouses'] ?? [];
        if (! $location && ! $area) return $ar ? 'يسعدني مساعدتك في البحث عن مستودع. شارك موقعك عبر واتساب أو اكتب المدينة، وأخبرني بالمساحة المطلوبة بالمتر المربع.' : 'I can help you find warehouse space. Please share your location using WhatsApp or type your city, and tell me the area you need in square metres.';
        if (! $location) return $ar ? 'شكراً لك. يرجى مشاركة موقعك عبر واتساب أو كتابة المدينة التي تبحث فيها عن مستودع.' : 'Thank you. Please share your location using WhatsApp or tell me the city where you need warehouse space.';
        if (! $area) {
            if ($warehouses) return $ar ? 'شكراً لمشاركة موقعك. وجدت بعض المستودعات القريبة؛ التوافر يحتاج إلى تأكيد. كم مساحة تحتاج بالمتر المربع؟' : 'Thanks for sharing your location. I found some nearby warehouse listings; availability needs confirmation. How much space do you need in square metres?';
            return $ar ? 'شكراً لك. كم مساحة تحتاج بالمتر المربع؟' : 'Thank you. How much space do you need in square metres?';
        }
        if (! $warehouses) return $ar ? 'لم أجد مستودعات منشورة تطابق الموقع والمساحة المطلوبة. هل يمكنك مشاركة موقع أو مساحة أخرى، أو كتابة موظف للمساعدة؟' : 'I could not find published warehouses matching that location and area. Please share another location or size, or type agent for help.';
        return $ar ? 'وجدت مستودعات قد تناسب طلبك. يرجى مراجعة الخيارات؛ التوافر والشروط يحتاجان إلى تأكيد من الفريق.' : 'I found warehouse listings that may suit your request. Please review the options; availability and terms need confirmation by our team.';
    }
}
