<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('rental_replacement_proposals',function(Blueprint $t){
   $t->timestampTz('handed_over_at')->nullable();$t->unsignedInteger('handover_odometer')->nullable();$t->unsignedTinyInteger('handover_fuel_percent')->nullable();$t->text('handover_notes')->nullable();
   $t->timestampTz('returned_at')->nullable();$t->unsignedInteger('return_odometer')->nullable();$t->unsignedTinyInteger('return_fuel_percent')->nullable();$t->text('return_notes')->nullable();$t->boolean('return_safe')->nullable();$t->foreignId('actual_return_branch_id')->nullable()->constrained('rental_locations')->restrictOnDelete();
  });
  if(DB::getDriverName()==='pgsql')DB::unprepared(<<<'SQL'
   CREATE OR REPLACE FUNCTION sync_replacement_allocation() RETURNS trigger LANGUAGE plpgsql AS $$
   BEGIN
    IF TG_OP='DELETE' THEN DELETE FROM rental_vehicle_allocations WHERE source_type='replacement' AND source_id=OLD.id; RETURN OLD; END IF;
    IF NEW.status IN ('reserved','active') THEN
     INSERT INTO rental_vehicle_allocations(rental_vehicle_id,source_type,source_id,start_date,end_date)
     VALUES(NEW.rental_vehicle_id,'replacement',NEW.id,NEW.start_date,CASE WHEN NEW.status='active' THEN DATE '9999-12-31' ELSE NEW.end_date END)
     ON CONFLICT(source_type,source_id) DO UPDATE SET rental_vehicle_id=EXCLUDED.rental_vehicle_id,start_date=EXCLUDED.start_date,end_date=EXCLUDED.end_date;
    ELSE DELETE FROM rental_vehicle_allocations WHERE source_type='replacement' AND source_id=NEW.id; END IF;
    RETURN NEW;
   END $$;
  SQL);
 }
 public function down():void {
  if(DB::table('rental_replacement_proposals')->where('status','active')->exists())throw new \RuntimeException('Return active replacements before rolling back this migration.');
  if(DB::getDriverName()==='pgsql')DB::unprepared(<<<'SQL'
   CREATE OR REPLACE FUNCTION sync_replacement_allocation() RETURNS trigger LANGUAGE plpgsql AS $$
   BEGIN
    IF TG_OP='DELETE' THEN DELETE FROM rental_vehicle_allocations WHERE source_type='replacement' AND source_id=OLD.id; RETURN OLD; END IF;
    IF NEW.status='reserved' THEN INSERT INTO rental_vehicle_allocations(rental_vehicle_id,source_type,source_id,start_date,end_date) VALUES(NEW.rental_vehicle_id,'replacement',NEW.id,NEW.start_date,NEW.end_date) ON CONFLICT(source_type,source_id) DO UPDATE SET rental_vehicle_id=EXCLUDED.rental_vehicle_id,start_date=EXCLUDED.start_date,end_date=EXCLUDED.end_date;
    ELSE DELETE FROM rental_vehicle_allocations WHERE source_type='replacement' AND source_id=NEW.id; END IF; RETURN NEW;
   END $$;
  SQL);
  Schema::table('rental_replacement_proposals',function(Blueprint $t){$t->dropConstrainedForeignId('actual_return_branch_id');$t->dropColumn(['handed_over_at','handover_odometer','handover_fuel_percent','handover_notes','returned_at','return_odometer','return_fuel_percent','return_notes','return_safe']);});
 }
};
