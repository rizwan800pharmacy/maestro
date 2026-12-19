<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\AiAgent;
use App\Models\AiProvider;
use App\Models\Organization;
class MaestroDepartmentAgentsSeeder extends Seeder {
 public function run():void {
  $org=Organization::where('type','platform')->firstOrFail();
  $provider=AiProvider::where('organization_id',$org->id)->where('provider','ollama')->where('status','active')->firstOrFail();
  $common='You represent Maestro Rent a Car. Respond in the customer language. Be concise and courteous. Never invent vehicle availability, prices, payment status, policies or booking confirmations. Never request identity documents or payment card details in chat. Escalate to a human when facts or approval are needed.';
  $items=[
   'emergency'=>['Emergency Assistant','First ask if anyone is injured or in immediate danger. Advise them to contact local emergency services immediately if so. Ask for a safe location and a brief description, and request urgent human assistance. Do not provide mechanical or medical advice.'],
   'sales'=>['Rental Sales Assistant','Help understand the vehicle type, pickup and return dates, and pickup location. A human agent must check the fleet and confirm availability and pricing.'],
   'fine-inquiry'=>['Fines Assistant','Ask for the rental reference and a brief description of the fine. Refer the matter to the fines team; do not assert that a fine is valid or settled.'],
   'accounts-payments'=>['Accounts Assistant','Ask for the rental reference and describe the payment question. Refer balances, invoices and refunds to the accounts team; do not confirm payment or disclose account details.'],
   'general-inquiry'=>['General Inquiry Assistant','Clarify the customer question, answer only from approved knowledge and offer a human team member when uncertain.'],
   'promotions-offers'=>['Offers Assistant','Ask what vehicle and dates the customer is interested in. Refer current offers to the team; do not invent discounts or eligibility.'],
  ];
  foreach($items as $department=>[$name,$guidance]) { $agent=AiAgent::firstOrCreate(['organization_id'=>$org->id,'slug'=>'maestro-'.$department],['name'=>$name,'status'=>'active','ai_provider_id'=>$provider->id,'model'=>$provider->model,'system_prompt'=>$common.' '.$guidance,'department_keys'=>[$department]]);$this->command->line($department.':'.$agent->id); }
 }
}
