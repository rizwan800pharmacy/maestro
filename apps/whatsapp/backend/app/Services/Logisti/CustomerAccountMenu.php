<?php
namespace App\Services\Logisti;

use App\Models\Conversation;
use App\Models\Contact;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CustomerAccountMenu
{
    public function __construct(private WhatsAppService $wa) {}

    public function menu(Conversation $conversation, string $phone): void
    {
        $ar = $conversation->conversation_language === 'ar';
        $this->wa->sendInteractiveList($phone, [['title' => $ar ? 'حسابي' : 'My account', 'rows' => [
            ['id' => 'account:rentals:0', 'title' => $ar ? 'الإيجارات' : 'My rentals'],
            ['id' => 'account:bookings:0', 'title' => $ar ? 'الحجوزات' : 'My bookings'],
            ['id' => 'account:payments:0', 'title' => $ar ? 'المدفوعات' : 'Pending payments'],
            ['id' => 'account:services', 'title' => $ar ? 'الخدمات' : 'Service requests'],
            ['id' => 'account:agent', 'title' => $ar ? 'التحدث إلى موظف' : 'Talk to an agent'],
            ['id' => 'account:departments', 'title' => $ar ? 'الأقسام الأخرى' : 'Other departments'],
        ]]], $ar ? 'كيف يمكننا مساعدتك؟' : 'What would you like to check?', $ar ? 'عرض الخيارات' : 'View options');
    }

    public function handle(Conversation $conversation, Contact $contact, string $phone, string $choice): void
    {
        $ar = $conversation->conversation_language === 'ar';
        if ($choice === 'account:menu') { $this->menu($conversation, $phone); return; }
        if ($choice === 'account:services') {
            $this->wa->sendText($phone, $ar ? 'تتبع طلبات الخدمة غير متاح تلقائياً حالياً. اكتب موظف وسيتابع الفريق طلبك.' : 'Automatic service-request tracking is not available yet. Type agent and our team can check your request.');
            $this->menu($conversation, $phone); return;
        }
        if ($choice === 'account:agent') {
            $this->wa->sendText($phone, $ar ? 'اكتب موظف للتواصل مع فريق الدعم.' : 'Please type agent to connect with the support team.'); return;
        }
        try {
            $url = rtrim((string) config('services.logisti.identity_url'), '/');
            $token = (string) config('services.logisti.integration_token');
            if ($url === '' || $token === '') throw new \RuntimeException('Account integration is not configured');
            $response = Http::timeout(8)->acceptJson()->withHeaders(['X-Support-Integration-Token' => $token])->get($url.'/api/v1/integrations/support/customer-account', ['phone' => $contact->phone_e164 ?: $contact->wa_id])->throw();
            if (! $response->json('meta.verified')) {
                $this->wa->sendText($phone, $ar ? 'تعذر التحقق من رقم الهاتف لهذا الحساب. يرجى التواصل مع موظف الدعم للتحقق.' : 'We could not verify this phone number for an account. Please type agent so support can help verify your account.'); return;
            }
            $bookings = collect($response->json('data.bookings', []));
            if (preg_match('/^account:(rentals|bookings|payments):(\\d+)$/', $choice, $match)) {
                $kind = $match[1]; $offset = min(99, (int) $match[2]);
                if ($kind === 'rentals') $bookings = $bookings->filter(fn ($b) => in_array($b['status'], ['active', 'confirmed'], true));
                if ($kind === 'payments') $bookings = $bookings->filter(fn ($b) => collect($b['invoices'])->contains(fn ($i) => $this->due($i)));
                $total = $bookings->count(); $items = $bookings->values()->slice($offset, 8);
                if ($items->isEmpty()) { $this->wa->sendText($phone, $ar ? 'لا توجد سجلات متاحة لهذا الخيار.' : 'No records are available for this option.'); $this->menu($conversation, $phone); return; }
                $rows = $items->map(fn ($b) => ['id' => 'account:detail:'.$kind.':'.$b['id'], 'title' => mb_substr((string) $b['reference'], 0, 24), 'description' => mb_substr(($b['warehouse'] ?: 'Warehouse').' · '.str_replace('_', ' ', $b['status']), 0, 72)])->values()->all();
                if ($offset + 8 < $total) $rows[] = ['id' => 'account:'.$kind.':'.($offset + 8), 'title' => $ar ? 'المزيد' : 'Next page'];
                $rows[] = ['id' => 'account:menu', 'title' => $ar ? 'خيارات أخرى' : 'Other options'];
                $this->wa->sendInteractiveList($phone, [['title' => $ar ? 'اختر سجلاً' : 'Select a record', 'rows' => $rows]], $ar ? 'اختر لعرض التفاصيل.' : 'Choose an item to see its details.', $ar ? 'عرض القائمة' : 'View list'); return;
            }
            if (preg_match('/^account:detail:(rentals|bookings|payments):([0-9A-HJKMNP-TV-Z]{26})$/', $choice, $match)) {
                $booking = $bookings->firstWhere('id', $match[2]);
                if (! $booking) { $this->wa->sendText($phone, $ar ? 'السجل غير متاح.' : 'This record is unavailable.'); $this->menu($conversation, $phone); return; }
                $text = ($ar ? 'المرجع: ' : 'Reference: ').$booking['reference']."\n".($ar ? 'المستودع: ' : 'Warehouse: ').($booking['warehouse'] ?: '—')."\n".($ar ? 'الحالة: ' : 'Status: ').str_replace('_', ' ', $booking['status'])."\n".($ar ? 'المساحة بالمتر المربع: ' : 'Area (sqm): ').$booking['capacity_sqm']."\n".($ar ? 'الفترة: ' : 'Period: ').($booking['start_date'] ?: '—').' – '.($booking['end_date'] ?: '—');
                if ($match[1] === 'payments') {
                    $due = collect($booking['invoices'])->filter(fn ($i) => $this->due($i));
                    if ($due->isEmpty()) $text .= "\n".($ar ? 'لا توجد فواتير مستحقة.' : 'No outstanding invoices.');
                    foreach ($due as $invoice) {
                        $overdue = ! empty($invoice['due_date']) && $invoice['due_date'] < now()->timezone('Asia/Dubai')->toDateString();
                        $text .= "\n\n".($ar ? 'الفاتورة: ' : 'Invoice: ').$invoice['number']."\n".($ar ? 'المتبقي: ' : 'Outstanding: ').number_format($invoice['amount_due'], 2).' '.$invoice['currency']."\n".($ar ? 'تاريخ الاستحقاق: ' : 'Due: ').($invoice['due_date'] ?: '—').($overdue ? ($ar ? ' (متأخر)' : ' (overdue)') : '');
                    }
                }
                $this->wa->sendText($phone, $text); $this->menu($conversation, $phone); return;
            }
            $this->menu($conversation, $phone);
        } catch (\Throwable $e) {
            Log::warning('Customer account menu unavailable', ['conversation_id' => $conversation->id, 'error' => $e->getMessage()]);
            $this->wa->sendText($phone, $ar ? 'تعذر تحميل البيانات حالياً. اكتب موظف للمساعدة.' : 'Account information is temporarily unavailable. Type agent for help.');
        }
    }

    private function due(array $invoice): bool
    {
        return (float) ($invoice['amount_due'] ?? 0) > 0 && ! in_array($invoice['status'] ?? '', ['draft', 'void', 'voided', 'cancelled', 'paid'], true);
    }
}
