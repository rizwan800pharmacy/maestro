<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('automation_workflows', 'department_keys')) {
            Schema::table('automation_workflows', fn ($table) => $table->json('department_keys')->nullable()->after('definition'));
        }
        $organizationId = DB::table('organizations')->where('name', 'LOGISTI Platform')->value('id')
            ?? DB::table('organizations')->orderBy('id')->value('id');
        if (! $organizationId) return;

        $flows = [
            ['whatsapp-logistics-intake', 'WhatsApp logistics intake', 'inbox.message.received', 'Language selection, customer lookup, department routing, requirements, warehouse matching, share link and human handoff.', ['sales','support','bookings','supplier_relations','finance'], [
                ['trigger','Inbox message received','inbox.message.received'], ['action','Ask language','whatsapp.ask_language'], ['action','Lookup LOGISTI customer','logisti.lookup_contact'], ['action','Show service and department menu','whatsapp.ask_department'], ['condition','Existing customer?','customer.exists'], ['action','Show rentals and account menu','customer.show_rentals'], ['action','Collect storage requirements','ai.collect_requirements'], ['action','Ask location and match warehouses','warehouse.match'], ['action','Create lead and share options','crm.create_lead'], ['action','Route to department agent','department.route_agent'], ['condition','Agent available?','department.agent_available'], ['action','Human handoff','department.handoff'],
            ]],
            ['booking-approval-and-payment', 'Booking approval and payment', 'booking.requested', 'Central LOGISTI review, supplier response, customer terms acceptance, payment request and activation.', ['bookings','finance','supplier_relations'], [
                ['trigger','Booking requested','booking.requested'], ['action','Validate capacity and date overlap','booking.validate_availability'], ['action','Send supplier review task','notification.supplier_review'], ['condition','Supplier approved?','booking.supplier_approved'], ['action','Send terms and payment options','booking.request_customer_payment'], ['condition','Payment confirmed or evidence uploaded?','payment.verified'], ['action','Activate booking and notify parties','booking.activate'],
            ]],
            ['payment-follow-up', 'Payment reminders and escalation', 'payment.due', 'Remind customers about due or partial payments and escalate overdue accounts to Finance.', ['finance','support'], [
                ['trigger','Payment due','payment.due'], ['action','Send WhatsApp and email reminder','notification.payment_reminder'], ['delay','Wait 24 hours','delay.wait'], ['condition','Payment received?','payment.received'], ['action','Create Finance follow-up task','crm.create_task'], ['action','Escalate overdue payment','department.handoff'],
            ]],
            ['supplier-document-expiry', 'Supplier document expiry monitoring', 'supplier.document.expiring', 'Notify suppliers and LOGISTI reviewers before licences and certificates expire.', ['supplier_relations'], [
                ['trigger','Supplier document expiring','supplier.document.expiring'], ['action','Notify supplier with renewal link','notification.supplier_document'], ['delay','Wait 7 days','delay.wait'], ['condition','Document renewed?','supplier.document_renewed'], ['action','Restrict affected listing and notify reviewer','supplier.restrict_listing'],
            ]],
            ['lead-follow-up', 'New lead qualification follow-up', 'lead.created', 'Qualify new warehouse enquiries and route unanswered leads to Sales.', ['sales'], [
                ['trigger','Lead created','lead.created'], ['action','Run Sales agent qualification','ai.run_sales_agent'], ['action','Send approved options or questions','inbox.send_message'], ['delay','Wait 4 hours','delay.wait'], ['condition','Customer replied?','lead.replied'], ['action','Create Sales task and notify department','crm.create_task'],
            ]],
        ];

        foreach ($flows as [$slug, $name, $trigger, $description, $departments, $steps]) {
            $nodes = collect($steps)->values()->map(fn ($step, $index) => ['id' => "seed-{$index}", 'type' => $step[0], 'label' => $step[1], 'key' => $step[2]])->all();
            DB::table('automation_workflows')->updateOrInsert(
                ['organization_id' => $organizationId, 'slug' => $slug],
                ['name' => $name, 'trigger_type' => $trigger, 'description' => $description, 'status' => 'active', 'department_keys' => json_encode($departments), 'definition' => json_encode(['nodes' => $nodes, 'edges' => []]), 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }
    public function down(): void
    {
        DB::table('automation_workflows')->whereIn('slug', ['whatsapp-logistics-intake','booking-approval-and-payment','payment-follow-up','supplier-document-expiry','lead-follow-up'])->delete();
    }
};
