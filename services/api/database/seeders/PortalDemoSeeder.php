<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingContract;
use App\Models\BillingInvoice;
use App\Models\CapacityHold;
use App\Models\CustomerRequirement;
use App\Models\InAppNotification;
use App\Models\NotificationDelivery;
use App\Models\NotificationRule;
use App\Models\NotificationTemplate;
use App\Models\PlatformSetting;
use App\Models\MarketingForm;
use App\Models\Organization;
use App\Models\PaymentIntent;
use App\Models\FinanceLedgerEntry;
use App\Models\Quotation;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseReview;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PortalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $customerUser = User::updateOrCreate(['email' => 'customer@logisti.local'], ['name' => 'Maya Rahman', 'phone' => '+971501111111', 'country' => 'AE', 'city' => 'Dubai', 'password' => Hash::make('LogistiDemo123!'), 'email_verified_at' => now(), 'phone_verified_at' => now(), 'locale' => 'en', 'timezone' => 'Asia/Dubai']);
        $supplierUser = User::updateOrCreate(['email' => 'supplier@logisti.local'], ['name' => 'Omar Khalid', 'phone' => '+971502222222', 'country' => 'AE', 'city' => 'Dubai', 'password' => Hash::make('LogistiDemo123!'), 'email_verified_at' => now(), 'phone_verified_at' => now(), 'locale' => 'en', 'timezone' => 'Asia/Dubai']);
        $customer = Organization::withTrashed()->firstOrCreate(['name' => 'Crescent Retail LLC'], ['type' => 'customer', 'status' => 'active']);
        $supplier = Organization::withTrashed()->firstOrCreate(['name' => 'GulfSpace Warehousing LLC'], ['type' => 'supplier', 'status' => 'active']);
        $customer->restore();
        $supplier->restore();
        $customer->update(['type' => 'customer', 'status' => 'active']);
        $supplier->update(['type' => 'supplier', 'status' => 'active']);
        $customer->memberships()->updateOrCreate(['user_id' => $customerUser->id], ['role_key' => 'customer_owner', 'status' => 'active']);
        $supplier->memberships()->updateOrCreate(['user_id' => $supplierUser->id], ['role_key' => 'supplier_owner', 'status' => 'active']);
        $contactForm = MarketingForm::updateOrCreate(['slug' => 'contact-enquiry'], ['name' => 'Website contact enquiry', 'status' => 'published', 'current_version' => 1, 'created_by' => $customerUser->id]);
        $contactForm->versions()->updateOrCreate(['version' => 1], ['fields' => [['name' => 'name', 'label' => 'Full name', 'type' => 'text', 'required' => true], ['name' => 'email', 'label' => 'Work email', 'type' => 'email', 'required' => true], ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'required' => false], ['name' => 'company', 'label' => 'Company', 'type' => 'text', 'required' => false], ['name' => 'message', 'label' => 'Requirement', 'type' => 'textarea', 'required' => true]], 'consent_text' => 'I agree that LOGISTI may use these details to respond to my enquiry.', 'success_message' => 'Thank you. Your enquiry has been received.', 'created_by' => $customerUser->id]);
        SupplierProfile::updateOrCreate(['organization_id' => $supplier->id], ['contact_name' => $supplierUser->name, 'contact_email' => $supplierUser->email, 'contact_phone' => $supplierUser->phone, 'trade_license_number' => 'DED-879421', 'tax_registration_number' => '100498765400003', 'onboarding_status' => 'approved', 'approved_at' => now()]);

        $demoSuppliers = collect([
            ['Falcon Cold Chain LLC', 'Nadia Hassan', 'falcon@logisti.local', '+971503330001', 'Abu Dhabi'],
            ['Northern Emirates Storage FZE', 'Rami Saeed', 'northern@logisti.local', '+971503330002', 'Sharjah'],
            ['Harbour Fulfilment Services LLC', 'Lina George', 'harbour@logisti.local', '+971503330003', 'Dubai'],
            ['Oasis Industrial Yards LLC', 'Yousef Karim', 'oasis@logisti.local', '+971503330004', 'Al Ain'],
        ])->map(function (array $record): Organization {
            [$company, $name, $email, $phone, $city] = $record;
            $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'phone' => $phone, 'country' => 'AE', 'city' => $city, 'password' => Hash::make('LogistiDemo123!'), 'email_verified_at' => now(), 'phone_verified_at' => now(), 'locale' => 'en', 'timezone' => 'Asia/Dubai']);
            $organization = Organization::withTrashed()->firstOrCreate(['name' => $company], ['type' => 'supplier', 'status' => 'active']);
            $organization->restore();
            $organization->update(['type' => 'supplier', 'status' => 'active']);
            $organization->memberships()->updateOrCreate(['user_id' => $user->id], ['role_key' => 'supplier_owner', 'status' => 'active']);
            SupplierProfile::updateOrCreate(['organization_id' => $organization->id], ['contact_name' => $name, 'contact_email' => $email, 'contact_phone' => $phone, 'trade_license_number' => 'DEMO-'.str_pad((string) $organization->id, 6, '0', STR_PAD_LEFT), 'tax_registration_number' => '100000000'.str_pad((string) $organization->id, 6, '0', STR_PAD_LEFT), 'onboarding_status' => 'approved', 'approved_at' => now()]);

            return $organization;
        });

        collect([
            ['Atlas Retail Group LLC', 'Sara Mansoor', 'atlas@logisti.local', '+971504440001', 'Dubai'],
            ['Emirates Fresh Foods LLC', 'Khalid Noor', 'freshfoods@logisti.local', '+971504440002', 'Abu Dhabi'],
            ['Palm E-Commerce FZE', 'Dina Salem', 'palmcommerce@logisti.local', '+971504440003', 'Sharjah'],
            ['Vertex Industrial Trading LLC', 'Adam Faris', 'vertex@logisti.local', '+971504440004', 'Dubai'],
        ])->each(function (array $record): void {
            [$company, $name, $email, $phone, $city] = $record;
            $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'phone' => $phone, 'country' => 'AE', 'city' => $city, 'password' => Hash::make('LogistiDemo123!'), 'email_verified_at' => now(), 'phone_verified_at' => now(), 'locale' => 'en', 'timezone' => 'Asia/Dubai']);
            $organization = Organization::withTrashed()->firstOrCreate(['name' => $company], ['type' => 'customer', 'status' => 'active']);
            $organization->restore();
            $organization->update(['type' => 'customer', 'status' => 'active']);
            $organization->memberships()->updateOrCreate(['user_id' => $user->id], ['role_key' => 'customer_owner', 'status' => 'active']);
        });

        $regionalCities = [['AE', 'Dubai', 'Dubai'], ['AE', 'Abu Dhabi', 'Abu Dhabi'], ['AE', 'Ajman', 'Ajman'], ['SA', 'Riyadh', 'Riyadh'], ['SA', 'Jeddah', 'Jeddah'], ['OM', 'Muscat', 'Muscat'], ['QA', 'Doha', 'Doha'], ['BH', 'Manama', 'Manama'], ['KW', 'Kuwait City', 'Kuwait City'], ['AE', 'Fujairah', 'Fujairah'], ['AE', 'Ras Al Khaimah', 'Ras Al Khaimah'], ['AE', 'Umm Al Quwain', 'Umm Al Quwain']];
        foreach ($regionalCities as $index => [$country, $region, $city]) {
            $number = $index + 1;
            $supplierAccount = User::firstOrNew(['email' => "regional-supplier{$number}@logisti.local"]);
            if (! $supplierAccount->exists) $supplierAccount->forceFill(['public_id' => (string) str()->ulid()]);
            $supplierAccount->fill(['name' => "Regional Supplier {$number}", 'phone' => '+97155'.str_pad((string) (7000000 + $number), 7, '0', STR_PAD_LEFT), 'country' => $country, 'city' => $city, 'password' => Hash::make('LogistiDemo123!'), 'email_verified_at' => now(), 'phone_verified_at' => now(), 'locale' => 'en', 'timezone' => 'Asia/Dubai'])->save();
            $regionalSupplier = Organization::withTrashed()->firstOrNew(['name' => "Regional Logistics Partner {$number}"]);
            if (! $regionalSupplier->exists) $regionalSupplier->forceFill(['public_id' => (string) str()->ulid(), 'type' => 'supplier', 'status' => $number % 6 === 0 ? 'pending' : 'active'])->save();
            elseif ($regionalSupplier->trashed()) $regionalSupplier->restore();
            $regionalSupplier->memberships()->updateOrCreate(['user_id' => $supplierAccount->id], ['role_key' => 'supplier_owner', 'status' => 'active']);
            SupplierProfile::updateOrCreate(['organization_id' => $regionalSupplier->id], ['contact_name' => $supplierAccount->name, 'contact_email' => $supplierAccount->email, 'contact_phone' => $supplierAccount->phone, 'country' => $country, 'city' => $city, 'address' => "Industrial district, {$city}", 'trade_license_number' => "REG-{$country}-".str_pad((string) $number, 5, '0', STR_PAD_LEFT), 'tax_registration_number' => '200000000000'.str_pad((string) $number, 3, '0', STR_PAD_LEFT), 'onboarding_status' => $number % 6 === 0 ? 'pending_review' : 'approved', 'approved_at' => $number % 6 === 0 ? null : now()]);
            $type = ['ambient', 'cold', 'fulfilment', 'open_yard'][$index % 4];
            $regionalWarehouse = Warehouse::firstOrNew(['reference' => 'DEMO-REG-WH-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT)]);
            if (! $regionalWarehouse->exists) $regionalWarehouse->forceFill(['public_id' => (string) str()->ulid()]);
            $regionalWarehouse->fill(['supplier_organization_id' => $regionalSupplier->id, 'name' => "{$city} ".ucwords(str_replace('_', ' ', $type))." Centre", 'country' => $country, 'emirate' => $region, 'city' => $city, 'address' => "Logistics Park {$number}, {$city}", 'description' => "Regional demo facility serving {$city} with flexible capacity, receiving and dispatch support.", 'storage_type' => $type, 'operation_type' => $number % 2 ? 'both' : 'logistics', 'total_capacity_sqm' => 5000 + $number * 850, 'available_capacity_sqm' => 2500 + $number * 430, 'warehouse_area' => 5500 + $number * 850, 'warehouse_area_unit' => 'sqm', 'open_storage_area' => $type === 'open_yard' ? 4000 + $number * 500 : 0, 'open_storage_area_unit' => 'sqm', 'clear_height' => $type === 'open_yard' ? null : 8 + $number % 5, 'clear_height_unit' => 'meter', 'pallet_positions' => $type === 'open_yard' ? 0 : 5000 + $number * 600, 'loading_docks' => 2 + $number % 10, 'indicative_rate' => 15 + $number * 4, 'rate_period' => 'month', 'price_unit' => $type === 'cold' ? 'pallet' : 'sqm', 'handling_fee' => 10 + $number * 2, 'inbound_handling_fee' => 12 + $number * 2, 'outbound_handling_fee' => 10 + $number * 2, 'other_charges' => $number % 3 ? 0 : 125, 'air_conditioned' => $type !== 'open_yard', 'fire_safety_system' => true, 'security_24_7' => true, 'backup_power' => $type !== 'open_yard', 'operating_hours' => '24/7', 'storage_categories' => $type === 'cold' ? ['cool', 'food_beverage'] : [$type === 'open_yard' ? 'open_yard' : 'general_goods'], 'carrier_types' => ['fcl_20_standard', 'fcl_40_standard'], 'services' => ['unload_20ft', 'palletizing', 'transport'], 'security_features' => ['cctv', 'fire_alarm', 'access_control'], 'certifications' => $type === 'cold' ? ['haccp', 'iso_22000'] : ['civil_defence', 'iso_9001'], 'status' => $number % 6 === 0 ? 'submitted' : 'published', 'published_at' => $number % 6 === 0 ? null : now()])->save();

            $customerAccount = User::firstOrNew(['email' => "regional-customer{$number}@logisti.local"]);
            if (! $customerAccount->exists) $customerAccount->forceFill(['public_id' => (string) str()->ulid()]);
            $customerAccount->fill(['name' => "Regional Customer {$number}", 'phone' => '+97156'.str_pad((string) (8000000 + $number), 7, '0', STR_PAD_LEFT), 'country' => $country, 'city' => $city, 'password' => Hash::make('LogistiDemo123!'), 'email_verified_at' => now(), 'phone_verified_at' => now(), 'locale' => 'en', 'timezone' => 'Asia/Dubai'])->save();
            $regionalCustomer = Organization::withTrashed()->firstOrNew(['name' => "Regional Trading Customer {$number}"]);
            if (! $regionalCustomer->exists) $regionalCustomer->forceFill(['public_id' => (string) str()->ulid(), 'type' => 'customer', 'status' => 'active'])->save();
            elseif ($regionalCustomer->trashed()) $regionalCustomer->restore();
            $regionalCustomer->memberships()->updateOrCreate(['user_id' => $customerAccount->id], ['role_key' => 'customer_owner', 'status' => 'active']);
            $regionalRequirement = CustomerRequirement::firstOrNew(['reference' => 'DEMO-REG-REQ-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT)]);
            if (! $regionalRequirement->exists) $regionalRequirement->forceFill(['public_id' => (string) str()->ulid()]);
            $regionalRequirement->fill(['customer_organization_id' => $regionalCustomer->id, 'title' => "{$city} regional storage requirement", 'country' => $country, 'emirate' => $region, 'city' => $city, 'storage_type' => $type, 'required_capacity_sqm' => 200 + $number * 75, 'required_from' => now()->addDays(10 + $number)->toDateString(), 'required_until' => now()->addMonths(6 + $number % 6)->toDateString(), 'goods_description' => 'Palletized regional inventory', 'handling_requirements' => 'Receiving, storage and scheduled dispatch', 'status' => ['received', 'qualified', 'matching', 'quoted'][$index % 4], 'created_by' => $customerAccount->id])->save();

            $capacity = 200 + $number * 75; $rate = 15 + $number * 4; $subtotal = $capacity * $rate; $inbound = 12 + $number * 2; $outbound = 10 + $number * 2; $service = $number * 10; $other = $number % 3 ? 0 : 125; $discount = $number % 4 === 0 ? 250 : 0; $tax = round(($subtotal + $inbound + $outbound + $service + $other - $discount) * .05, 2); $total = $subtotal + $inbound + $outbound + $service + $other - $discount + $tax;
            $regionalQuote = Quotation::firstOrNew(['reference' => 'DEMO-REG-Q-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT)]);
            if (! $regionalQuote->exists) $regionalQuote->forceFill(['public_id' => (string) str()->ulid()]);
            $regionalQuote->fill(['customer_requirement_id' => $regionalRequirement->id, 'warehouse_id' => $regionalWarehouse->id, 'supplier_organization_id' => $regionalSupplier->id, 'revision' => 1, 'capacity_sqm' => $capacity, 'rate' => $rate, 'rate_period' => 'month', 'subtotal' => $subtotal, 'inbound_charge' => $inbound, 'outbound_charge' => $outbound, 'service_charges' => $number * 10, 'other_charges' => $number % 3 ? 0 : 125, 'discount_amount' => $number % 4 === 0 ? 250 : 0, 'tax_amount' => $tax, 'total_amount' => $total, 'currency' => 'AED', 'valid_until' => now()->addDays(14 + $number)->toDateString(), 'terms' => 'Demo monthly quotation with itemized movement charges.', 'status' => $number <= 8 ? 'accepted' : ['draft', 'submitted', 'countered', 'under_review'][$number % 4], 'created_by' => $supplierAccount->id])->save();
            if ($number <= 8) {
                $regionalBooking = Booking::firstOrNew(['quotation_id' => $regionalQuote->id]);
                if (! $regionalBooking->exists) $regionalBooking->forceFill(['public_id' => (string) str()->ulid()]);
                $bookingStatus = ['confirmed', 'active', 'completed', 'pending_payment'][$index % 4];
                $regionalBooking->fill(['reference' => 'DEMO-REG-BKG-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT), 'customer_organization_id' => $regionalCustomer->id, 'supplier_organization_id' => $regionalSupplier->id, 'warehouse_id' => $regionalWarehouse->id, 'capacity_sqm' => $capacity, 'rate' => $rate, 'rate_period' => 'month', 'start_date' => now()->addDays($number)->toDateString(), 'end_date' => now()->addMonths(6)->toDateString(), 'subtotal' => $subtotal, 'inbound_charge' => $inbound, 'outbound_charge' => $outbound, 'service_charges' => $number * 10, 'other_charges' => $number % 3 ? 0 : 125, 'tax_amount' => $tax, 'total_amount' => $total, 'currency' => 'AED', 'status' => $bookingStatus, 'confirmed_at' => $bookingStatus === 'pending_payment' ? null : now()->subDays(2), 'created_by' => $customerAccount->id, 'confirmed_by' => $bookingStatus === 'pending_payment' ? null : $supplierAccount->id])->save();
                $hold = CapacityHold::firstOrNew(['booking_id' => $regionalBooking->id]);
                if (! $hold->exists) $hold->forceFill(['public_id' => (string) str()->ulid()]);
                $hold->fill(['warehouse_id' => $regionalWarehouse->id, 'capacity_sqm' => $capacity, 'start_date' => $regionalBooking->start_date, 'end_date' => $regionalBooking->end_date, 'status' => $bookingStatus === 'pending_payment' ? 'active' : 'allocated', 'expires_at' => now()->addMonths(6), 'allocated_at' => $bookingStatus === 'pending_payment' ? null : now()->subDays(2)])->save();
                $payment = PaymentIntent::firstOrNew(['idempotency_key' => "demo-regional-payment-{$number}"]);
                if (! $payment->exists) $payment->forceFill(['public_id' => (string) str()->ulid()]);
                $payment->fill(['booking_id' => $regionalBooking->id, 'provider' => 'demo_gateway', 'provider_reference' => "DEMO-REG-PAY-{$number}", 'amount' => $total, 'currency' => 'AED', 'status' => $bookingStatus === 'pending_payment' ? 'pending' : 'completed', 'metadata' => ['invoice' => "DEMO-REG-INV-{$number}"], 'expires_at' => $bookingStatus === 'pending_payment' ? now()->addHour() : null, 'completed_at' => $bookingStatus === 'pending_payment' ? null : now()->subDay(), 'created_by' => $customerAccount->id])->save();
            }
        }

        $warehouses = collect([
            ['reference' => 'DEMO-WH-DXB-01', 'name' => 'Dubai South Logistics Hub', 'description' => 'Modern ambient warehouse supporting leasing, cross-docking and value-added services.', 'emirate' => 'Dubai', 'city' => 'Dubai South', 'address' => 'Logistics District, Dubai South', 'latitude' => 24.8961, 'longitude' => 55.1614, 'contact_phone' => '+971502222222', 'storage_type' => 'ambient', 'operation_type' => 'both', 'total_capacity_sqm' => 12000, 'available_capacity_sqm' => 7200, 'warehouse_area' => 14500, 'warehouse_area_unit' => 'sqm', 'clear_height' => 12, 'clear_height_unit' => 'meter', 'pallet_positions' => 16500, 'loading_docks' => 18, 'indicative_rate' => 42, 'rate_period' => 'month', 'price_unit' => 'sqm', 'handling_fee' => 28, 'other_charges' => 0, 'air_conditioned' => true, 'fire_safety_system' => true, 'security_24_7' => true, 'backup_power' => true, 'operating_hours' => '24/7', 'storage_categories' => ['general_goods', 'high_value', 'food_beverage'], 'carrier_types' => ['fcl_20_standard', 'fcl_40_standard', 'fcl_40_high_cube'], 'services' => ['unload_20ft', 'unload_40ft', 'palletizing', 'wrapping', 'cross_docking'], 'status' => 'published'],
            ['reference' => 'DEMO-WH-DXB-02', 'name' => 'Al Quoz Cold Store', 'description' => 'Temperature-controlled storage with monitored cold rooms and backup power.', 'emirate' => 'Dubai', 'city' => 'Al Quoz', 'address' => 'Al Quoz Industrial Area 3', 'contact_phone' => '+971502222222', 'storage_type' => 'cold', 'operation_type' => 'logistics', 'total_capacity_sqm' => 4500, 'available_capacity_sqm' => 1800, 'warehouse_area' => 5200, 'warehouse_area_unit' => 'sqm', 'clear_height' => 9, 'clear_height_unit' => 'meter', 'pallet_positions' => 6200, 'loading_docks' => 8, 'indicative_rate' => 78, 'rate_period' => 'month', 'price_unit' => 'pallet', 'handling_fee' => 45, 'other_charges' => 150, 'air_conditioned' => true, 'fire_safety_system' => true, 'security_24_7' => true, 'backup_power' => true, 'operating_hours' => '24/7', 'storage_categories' => ['cool', 'frozen', 'pharmaceutical', 'food_beverage'], 'carrier_types' => ['fcl_20_refrigerated', 'fcl_40_refrigerated'], 'services' => ['unload_20ft', 'unload_40ft', 'box_picking', 'palletizing', 'transport'], 'status' => 'published'],
            ['reference' => 'DEMO-WH-SHJ-01', 'name' => 'Sharjah Open Yard', 'description' => 'Secure open storage suitable for project cargo and bulk materials.', 'emirate' => 'Sharjah', 'city' => 'Industrial Area', 'address' => 'Sharjah Industrial Area 10', 'contact_phone' => '+971502222222', 'storage_type' => 'open_yard', 'operation_type' => 'leasing', 'total_capacity_sqm' => 9000, 'available_capacity_sqm' => 9000, 'warehouse_area' => 9000, 'warehouse_area_unit' => 'sqm', 'open_storage_area' => 9000, 'open_storage_area_unit' => 'sqm', 'loading_docks' => 2, 'indicative_rate' => 18, 'rate_period' => 'month', 'price_unit' => 'sqm', 'handling_fee' => 0, 'other_charges' => 0, 'air_conditioned' => false, 'fire_safety_system' => true, 'security_24_7' => true, 'backup_power' => false, 'operating_hours' => 'Sun–Sat 06:00–22:00', 'storage_categories' => ['open_yard', 'chemicals', 'general_goods'], 'carrier_types' => ['bulk_break_bulk', 'fcl_20_standard', 'fcl_40_standard'], 'services' => ['transport', 'cross_docking'], 'status' => 'draft'],
        ])->map(fn (array $data) => Warehouse::updateOrCreate(['reference' => $data['reference']], [...$data, 'supplier_organization_id' => $supplier->id, 'published_at' => $data['status'] === 'published' ? now() : null]));

        collect([
            ['DEMO-WH-AUH-01', 'Mussafah Pharma Cold Hub', 0, 'Abu Dhabi', 'Mussafah', 'cold', 'logistics', 6800, 3900, 92, 'pallet', 55, ['pharmaceutical', 'cool'], ['fcl_20_refrigerated', 'fcl_40_refrigerated'], ['box_picking', 'transport']],
            ['DEMO-WH-SHJ-02', 'SAIF Zone Distribution Centre', 1, 'Sharjah', 'SAIF Zone', 'ambient', 'both', 15500, 8400, 29, 'sqm', 22, ['general_goods', 'high_value'], ['fcl_20_standard', 'fcl_40_high_cube'], ['palletizing', 'wrapping', 'cross_docking']],
            ['DEMO-WH-DXB-03', 'Jebel Ali E-Commerce Fulfilment', 2, 'Dubai', 'Jebel Ali', 'fulfilment', 'logistics', 9200, 5100, 48, 'sqm', 30, ['general_goods', 'high_value'], ['fcl_20_standard', 'fcl_40_standard'], ['box_picking', 'palletizing', 'wrapping', 'transport']],
            ['DEMO-WH-AAN-01', 'Al Ain Heavy Equipment Yard', 3, 'Abu Dhabi', 'Al Ain Industrial City', 'open_yard', 'leasing', 22000, 17500, 12, 'sqm', 0, ['open_yard', 'general_goods'], ['bulk_break_bulk'], ['transport']],
            ['DEMO-WH-DXB-04', 'Ras Al Khor Bonded Warehouse', 2, 'Dubai', 'Ras Al Khor', 'ambient', 'both', 7800, 3200, 39, 'sqm', 25, ['bonded', 'high_value', 'general_goods'], ['fcl_20_standard', 'fcl_40_standard'], ['unload_20ft', 'unload_40ft', 'cross_docking']],
            ['DEMO-WH-AUH-02', 'KIZAD Food Logistics Centre', 0, 'Abu Dhabi', 'KIZAD', 'cold', 'logistics', 11000, 6400, 69, 'pallet', 40, ['food_beverage', 'cool', 'frozen'], ['fcl_20_refrigerated', 'fcl_40_refrigerated'], ['palletizing', 'transport', 'cross_docking']],
            ['DEMO-WH-SHJ-03', 'Hamriyah Bulk Storage Yard', 1, 'Sharjah', 'Hamriyah Free Zone', 'open_yard', 'both', 18500, 12200, 15, 'sqm', 8, ['open_yard', 'chemicals'], ['bulk_break_bulk', 'fcl_40_standard'], ['transport']],
            ['DEMO-WH-DXB-05', 'Dubai Investment Park Warehouse', 2, 'Dubai', 'Dubai Investment Park', 'ambient', 'leasing', 13500, 7500, 34, 'sqm', 18, ['general_goods', 'food_beverage'], ['fcl_20_standard', 'fcl_40_high_cube'], ['unload_20ft', 'palletizing', 'wrapping']],
        ])->each(function (array $record) use ($demoSuppliers): void {
            [$reference, $name, $supplierIndex, $emirate, $city, $storageType, $operationType, $total, $available, $rate, $priceUnit, $handlingFee, $categories, $carriers, $services] = $record;
            Warehouse::updateOrCreate(['reference' => $reference], ['supplier_organization_id' => $demoSuppliers[$supplierIndex]->id, 'name' => $name, 'description' => "Demo {$storageType} facility in {$city} with bookable capacity and operational services.", 'emirate' => $emirate, 'city' => $city, 'address' => "{$city} logistics district", 'storage_type' => $storageType, 'operation_type' => $operationType, 'total_capacity_sqm' => $total, 'available_capacity_sqm' => $available, 'warehouse_area' => $total, 'warehouse_area_unit' => 'sqm', 'clear_height' => $storageType === 'open_yard' ? null : 11, 'clear_height_unit' => 'meter', 'pallet_positions' => $storageType === 'open_yard' ? 0 : (int) ($total * 1.2), 'loading_docks' => $storageType === 'open_yard' ? 2 : 10, 'indicative_rate' => $rate, 'rate_period' => 'month', 'price_unit' => $priceUnit, 'handling_fee' => $handlingFee, 'other_charges' => 0, 'air_conditioned' => $storageType !== 'open_yard', 'fire_safety_system' => true, 'security_24_7' => true, 'backup_power' => $storageType !== 'open_yard', 'operating_hours' => '24/7', 'storage_categories' => $categories, 'carrier_types' => $carriers, 'services' => $services, 'status' => 'published', 'published_at' => now()]);
        });

        $requirements = collect([
            ['reference' => 'DEMO-REQ-001', 'title' => 'Retail inventory overflow', 'emirate' => 'Dubai', 'city' => 'Dubai South', 'storage_type' => 'ambient', 'required_capacity_sqm' => 850, 'status' => 'quoted'],
            ['reference' => 'DEMO-REQ-002', 'title' => 'Temperature-controlled food storage', 'emirate' => 'Dubai', 'city' => 'Al Quoz', 'storage_type' => 'cold', 'required_capacity_sqm' => 420, 'status' => 'quoted'],
            ['reference' => 'DEMO-REQ-003', 'title' => 'Seasonal fulfilment capacity', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'fulfilment', 'required_capacity_sqm' => 600, 'status' => 'matching'],
            ['reference' => 'DEMO-REQ-004', 'title' => 'Pharmaceutical cold-chain expansion', 'emirate' => 'Abu Dhabi', 'city' => 'Mussafah', 'storage_type' => 'cold', 'required_capacity_sqm' => 950, 'status' => 'qualified'],
            ['reference' => 'DEMO-REQ-005', 'title' => 'Project cargo open-yard storage', 'emirate' => 'Sharjah', 'city' => 'Hamriyah', 'storage_type' => 'open_yard', 'required_capacity_sqm' => 2400, 'status' => 'submitted'],
            ['reference' => 'DEMO-REQ-006', 'title' => 'Bonded electronics inventory', 'emirate' => 'Dubai', 'city' => 'Ras Al Khor', 'storage_type' => 'ambient', 'required_capacity_sqm' => 1250, 'status' => 'matching'],
        ])->map(fn (array $data) => CustomerRequirement::updateOrCreate(['reference' => $data['reference']], [...$data, 'customer_organization_id' => $customer->id, 'required_from' => now()->addWeeks(2)->toDateString(), 'required_until' => now()->addYear()->toDateString(), 'goods_description' => 'Consumer products on pallets', 'handling_requirements' => 'Inbound receiving and monthly stock reports', 'created_by' => $customerUser->id]));

        $quoteOne = Quotation::updateOrCreate(['reference' => 'DEMO-Q-001'], ['customer_requirement_id' => $requirements[0]->id, 'warehouse_id' => $warehouses[0]->id, 'supplier_organization_id' => $supplier->id, 'revision' => 1, 'capacity_sqm' => 850, 'rate' => 42, 'rate_period' => 'month', 'subtotal' => 35700, 'tax_amount' => 1785, 'total_amount' => 37485, 'currency' => 'AED', 'valid_until' => now()->addWeeks(3)->toDateString(), 'terms' => 'Monthly billing, one month security deposit.', 'status' => 'submitted', 'created_by' => $supplierUser->id]);
        $quoteTwo = Quotation::updateOrCreate(['reference' => 'DEMO-Q-002'], ['customer_requirement_id' => $requirements[1]->id, 'warehouse_id' => $warehouses[1]->id, 'supplier_organization_id' => $supplier->id, 'revision' => 1, 'capacity_sqm' => 420, 'rate' => 78, 'rate_period' => 'month', 'subtotal' => 32760, 'tax_amount' => 1638, 'total_amount' => 34398, 'currency' => 'AED', 'valid_until' => now()->addWeeks(2)->toDateString(), 'terms' => 'Temperature monitoring included.', 'status' => 'accepted', 'created_by' => $supplierUser->id]);
        $quoteThree = Quotation::updateOrCreate(['reference' => 'DEMO-Q-003'], ['customer_requirement_id' => $requirements[2]->id, 'warehouse_id' => $warehouses[0]->id, 'supplier_organization_id' => $supplier->id, 'revision' => 2, 'capacity_sqm' => 600, 'rate' => 46, 'rate_period' => 'month', 'subtotal' => 27600, 'tax_amount' => 1380, 'total_amount' => 28980, 'currency' => 'AED', 'valid_until' => now()->addDays(10)->toDateString(), 'terms' => 'Includes receiving, pick and pack, and monthly stock reporting.', 'status' => 'accepted', 'created_by' => $supplierUser->id]);
        Quotation::updateOrCreate(['reference' => 'DEMO-Q-004'], ['customer_requirement_id' => $requirements[5]->id, 'warehouse_id' => $warehouses[0]->id, 'supplier_organization_id' => $supplier->id, 'revision' => 1, 'capacity_sqm' => 1250, 'rate' => 44, 'rate_period' => 'month', 'subtotal' => 55000, 'tax_amount' => 2750, 'total_amount' => 57750, 'currency' => 'AED', 'valid_until' => now()->addMonth()->toDateString(), 'terms' => 'Bonded operations subject to customs approval.', 'status' => 'draft', 'created_by' => $supplierUser->id]);
        $booking = Booking::updateOrCreate(['quotation_id' => $quoteTwo->id], ['reference' => 'DEMO-BKG-001', 'customer_organization_id' => $customer->id, 'supplier_organization_id' => $supplier->id, 'warehouse_id' => $warehouses[1]->id, 'capacity_sqm' => 420, 'start_date' => now()->subWeek()->toDateString(), 'end_date' => now()->addMonths(11)->toDateString(), 'total_amount' => 34398, 'currency' => 'AED', 'status' => 'confirmed', 'admin_approved_at' => now()->subDays(12), 'confirmed_at' => now()->subDays(10), 'created_by' => $customerUser->id, 'confirmed_by' => $supplierUser->id]);
        $booking->capacityHold()->updateOrCreate(['booking_id' => $booking->id], ['warehouse_id' => $warehouses[1]->id, 'capacity_sqm' => 420, 'start_date' => $booking->start_date, 'end_date' => $booking->end_date, 'status' => 'allocated', 'expires_at' => now()->addYear(), 'allocated_at' => now()->subDays(10)]);
        PaymentIntent::updateOrCreate(['idempotency_key' => 'demo-payment-001'], ['booking_id' => $booking->id, 'provider' => 'demo_gateway', 'provider_reference' => 'DEMO-PAY-001', 'amount' => 34398, 'currency' => 'AED', 'status' => 'completed', 'metadata' => ['invoice' => 'DEMO-INV-001'], 'completed_at' => now()->subDays(8), 'created_by' => $customerUser->id]);
        $fulfilmentBooking = Booking::updateOrCreate(['quotation_id' => $quoteThree->id], ['reference' => 'DEMO-BKG-002', 'customer_organization_id' => $customer->id, 'supplier_organization_id' => $supplier->id, 'warehouse_id' => $warehouses[0]->id, 'capacity_sqm' => 600, 'start_date' => now()->addWeek()->toDateString(), 'end_date' => now()->addMonths(7)->toDateString(), 'total_amount' => 28980, 'currency' => 'AED', 'status' => 'pending_payment', 'admin_approved_at' => now()->subDays(2), 'created_by' => $customerUser->id]);
        $fulfilmentBooking->capacityHold()->updateOrCreate(['booking_id' => $fulfilmentBooking->id], ['warehouse_id' => $warehouses[0]->id, 'capacity_sqm' => 600, 'start_date' => $fulfilmentBooking->start_date, 'end_date' => $fulfilmentBooking->end_date, 'status' => 'active', 'expires_at' => now()->addMinutes(30)]);
        PaymentIntent::updateOrCreate(['idempotency_key' => 'demo-payment-002'], ['booking_id' => $fulfilmentBooking->id, 'provider' => 'demo_gateway', 'provider_reference' => 'DEMO-PAY-002', 'amount' => 28980, 'currency' => 'AED', 'status' => 'pending', 'metadata' => ['invoice' => 'DEMO-INV-002'], 'expires_at' => now()->addMinutes(30), 'created_by' => $customerUser->id]);

        foreach ([[$booking, 20000, now()->subWeek(), now()->addMonth(), 'DEMO-BILL-001'], [$fulfilmentBooking, 28980, now()->addWeek(), now()->addMonths(2), 'DEMO-BILL-002']] as [$demoBooking, $recurringAmount, $periodStart, $periodEnd, $invoiceNumber]) {
            $contract = BookingContract::updateOrCreate(['booking_id' => $demoBooking->id], ['customer_organization_id' => $customer->id, 'supplier_organization_id' => $supplier->id, 'status' => 'active', 'billing_frequency' => 'monthly', 'start_date' => $demoBooking->start_date, 'end_date' => $demoBooking->end_date, 'recurring_amount' => $recurringAmount, 'deposit_amount' => $recurringAmount, 'currency' => 'AED', 'grace_days' => 7, 'cancellation_notice_days' => 30, 'auto_renew' => false, 'next_invoice_date' => $periodEnd->toDateString(), 'terms' => ['source' => 'demo', 'billing_note' => 'Monthly warehouse rental with usage charges.'], 'created_by' => $customerUser->id]);
            $invoice = BillingInvoice::updateOrCreate(['contract_id' => $contract->id, 'period_start' => $periodStart->toDateString(), 'period_end' => $periodEnd->toDateString()], ['booking_id' => $demoBooking->id, 'number' => $invoiceNumber, 'due_date' => $periodStart->copy()->addDays(7)->toDateString(), 'status' => $demoBooking->id === $booking->id ? 'paid' : 'issued', 'subtotal' => $recurringAmount, 'tax_amount' => round($recurringAmount * 0.05, 2), 'discount_amount' => 0, 'total_amount' => round($recurringAmount * 1.05, 2), 'amount_paid' => $demoBooking->id === $booking->id ? round($recurringAmount * 1.05, 2) : 0, 'currency' => 'AED', 'issued_at' => now()->subDays(2), 'paid_at' => $demoBooking->id === $booking->id ? now()->subDay() : null, 'metadata' => ['demo' => true]]);
            FinanceLedgerEntry::firstOrCreate(['reference' => $invoiceNumber.':charge'], ['booking_id' => $demoBooking->id, 'contract_id' => $contract->id, 'invoice_id' => $invoice->id, 'organization_id' => $customer->id, 'entry_type' => 'charge', 'direction' => 'debit', 'amount' => $invoice->total_amount, 'currency' => 'AED', 'description' => 'Monthly warehouse invoice charge', 'metadata' => ['demo' => true], 'created_by' => $customerUser->id]);
            if ($demoBooking->id === $booking->id) FinanceLedgerEntry::firstOrCreate(['reference' => $invoiceNumber.':payment'], ['booking_id' => $demoBooking->id, 'contract_id' => $contract->id, 'invoice_id' => $invoice->id, 'organization_id' => $customer->id, 'entry_type' => 'payment', 'direction' => 'credit', 'amount' => $invoice->total_amount, 'currency' => 'AED', 'description' => 'Verified demo bank transfer', 'metadata' => ['provider' => 'demo_gateway'], 'created_by' => $customerUser->id]);
        }

        foreach ([[$customerUser, 'quotation.received', 'New quotation ready', 'Review DEMO-Q-001 and accept or decline the offer.'], [$customerUser, 'booking.confirmed', 'Booking confirmed', 'Your cold storage booking is confirmed.'], [$supplierUser, 'warehouse.published', 'Warehouse published', 'Dubai South Logistics Hub is visible in the marketplace.'], [$supplierUser, 'booking.confirmed', 'New confirmed booking', 'Crescent Retail LLC booked 420 sqm at Al Quoz Cold Store.']] as [$user, $event, $title, $body]) {
            InAppNotification::firstOrCreate(['user_id' => $user->id, 'event_name' => $event, 'title' => $title], ['body' => $body, 'data' => []]);
        }

        $events = [
            ['customer_requirement.created', 'Requirement received', 'customer'], ['quotation.created', 'New quotation', 'both'],
            ['quotation.status.updated', 'Quotation status changed', 'both'], ['booking.created', 'Booking requested', 'both'],
            ['booking.status.updated', 'Booking status changed', 'both'], ['payment.created', 'Payment created', 'customer'],
            ['payment.status.updated', 'Payment status changed', 'customer'], ['warehouse.status.updated', 'Warehouse review update', 'supplier'],
        ];
        foreach ($events as [$event, $name, $scope]) {
            $rule = NotificationRule::firstOrNew(['event_name' => $event]);
            if (! $rule->exists) $rule->forceFill(['public_id' => (string) str()->ulid()]);
            $rule->fill(['name' => $name, 'template_key' => $event, 'channels' => $scope === 'supplier' ? ['email', 'whatsapp', 'push', 'in_app'] : ['email', 'sms', 'whatsapp', 'push', 'in_app'], 'recipient_scope' => $scope, 'enabled' => true])->save();
            foreach (['email', 'sms', 'whatsapp', 'push', 'in_app'] as $channel) {
                NotificationTemplate::updateOrCreate(['key' => $event, 'channel' => $channel, 'locale' => 'en', 'version' => 1], ['status' => 'published', 'subject' => "LOGISTI: {$name}", 'body' => "{$name} for {{reference}}. Current status: {{status}}. Open LOGISTI for full details.", 'variables' => ['reference', 'status']]);
            }
        }
        foreach (['email', 'sms', 'whatsapp', 'push', 'in_app'] as $channel) {
            NotificationTemplate::updateOrCreate(['key' => 'transactional.default', 'channel' => $channel, 'locale' => 'en', 'version' => 1], ['status' => 'published', 'subject' => 'LOGISTI update: {{event_name}}', 'body' => 'There is an update for {{reference}}. Status: {{status}}.', 'variables' => ['event_name', 'reference', 'status']]);
        }
        PlatformSetting::updateOrCreate(['group' => 'notifications', 'key' => 'channels'], ['value' => ['email' => true, 'sms' => true, 'whatsapp' => true, 'push' => true, 'in_app' => true]]);
        PlatformSetting::updateOrCreate(['group' => 'notifications', 'key' => 'providers'], ['value' => ['sms' => ['provider' => 'twilio', 'credential_reference' => 'env:TWILIO_*'], 'whatsapp' => ['provider' => 'meta_cloud', 'credential_reference' => 'env:WHATSAPP_*'], 'push' => ['provider' => 'expo', 'credential_reference' => 'managed:expo']]]);
        PlatformSetting::updateOrCreate(['group' => 'email', 'key' => 'configuration'], ['value' => ['enabled' => true, 'provider' => 'smtp', 'from_address' => 'no-reply@logisti.ae', 'from_name' => 'LOGISTI', 'credential_reference' => 'env:MAIL_*']]);

        foreach (range(1, 24) as $index) {
            $event = $events[($index - 1) % count($events)][0];
            $channel = ['email', 'sms', 'whatsapp', 'push', 'in_app'][($index - 1) % 5];
            $delivery = NotificationDelivery::firstOrNew(['deduplication_key' => "demo-delivery-{$index}"]);
            if (! $delivery->exists) $delivery->forceFill(['id' => (string) str()->ulid()]);
            $delivery->fill(['user_id' => $index % 2 ? $customerUser->id : $supplierUser->id, 'event_name' => $event, 'channel' => $channel, 'recipient' => $channel === 'email' ? ($index % 2 ? $customerUser->email : $supplierUser->email) : ($index % 2 ? $customerUser->phone : $supplierUser->phone), 'status' => $index % 7 === 0 ? 'failed' : 'delivered', 'provider' => 'demo', 'content_snapshot' => ['subject' => 'Demo notification', 'body' => "Demo delivery {$index} for {$event}"], 'scheduled_at' => now()->subHours($index), 'sent_at' => now()->subHours($index), 'delivered_at' => $index % 7 === 0 ? null : now()->subHours($index)])->save();
        }

        $booking->update(['status' => 'completed']);
        $review = WarehouseReview::firstOrNew(['booking_id' => $booking->id]);
        if (! $review->exists) $review->forceFill(['public_id' => (string) str()->ulid()]);
        $review->fill(['warehouse_id' => $booking->warehouse_id, 'customer_organization_id' => $customer->id, 'created_by' => $customerUser->id, 'rating' => 5, 'title' => 'Reliable cold-chain partner', 'comment' => 'Responsive operations team, accurate temperature records and smooth inbound handling.', 'status' => 'published'])->save();
    }
}
