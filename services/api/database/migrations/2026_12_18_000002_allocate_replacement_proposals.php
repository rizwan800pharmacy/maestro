<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  if(DB::getDriverName()!=='pgsql')return;
  DB::unprepared(<<<'SQL'
   ALTER TABLE rental_vehicle_allocations DROP CONSTRAINT rental_vehicle_allocations_source_type_check;
   ALTER TABLE rental_vehicle_allocations ADD CONSTRAINT rental_vehicle_allocations_source_type_check CHECK (source_type IN ('rental','maintenance','replacement'));
   CREATE FUNCTION sync_replacement_allocation() RETURNS trigger LANGUAGE plpgsql AS $$
   BEGIN
     IF TG_OP = 'DELETE' THEN
       DELETE FROM rental_vehicle_allocations WHERE source_type='replacement' AND source_id=OLD.id;
       RETURN OLD;
     END IF;
     IF NEW.status='reserved' THEN
       INSERT INTO rental_vehicle_allocations (rental_vehicle_id,source_type,source_id,start_date,end_date)
       VALUES (NEW.rental_vehicle_id,'replacement',NEW.id,NEW.start_date,NEW.end_date)
       ON CONFLICT (source_type,source_id) DO UPDATE SET rental_vehicle_id=EXCLUDED.rental_vehicle_id,start_date=EXCLUDED.start_date,end_date=EXCLUDED.end_date;
     ELSE
       DELETE FROM rental_vehicle_allocations WHERE source_type='replacement' AND source_id=NEW.id;
     END IF;
     RETURN NEW;
   END $$;
   CREATE TRIGGER replacement_allocation_sync AFTER INSERT OR UPDATE OR DELETE ON rental_replacement_proposals FOR EACH ROW EXECUTE FUNCTION sync_replacement_allocation();
   INSERT INTO rental_vehicle_allocations (rental_vehicle_id,source_type,source_id,start_date,end_date)
   SELECT rental_vehicle_id,'replacement',id,start_date,end_date FROM rental_replacement_proposals WHERE status='reserved';
  SQL);
 }
 public function down():void {
  if(DB::getDriverName()!=='pgsql')return;
  DB::unprepared(<<<'SQL'
   DROP TRIGGER IF EXISTS replacement_allocation_sync ON rental_replacement_proposals;
   DROP FUNCTION IF EXISTS sync_replacement_allocation();
   DELETE FROM rental_vehicle_allocations WHERE source_type='replacement';
   ALTER TABLE rental_vehicle_allocations DROP CONSTRAINT rental_vehicle_allocations_source_type_check;
   ALTER TABLE rental_vehicle_allocations ADD CONSTRAINT rental_vehicle_allocations_source_type_check CHECK (source_type IN ('rental','maintenance'));
  SQL);
 }
};
