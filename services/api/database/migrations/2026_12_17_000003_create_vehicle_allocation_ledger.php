<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // The production rental database uses PostgreSQL. SQLite feature tests retain
        // the existing application checks; they cannot exercise exclusion constraints.
        if (DB::getDriverName() !== 'pgsql') return;

        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        DB::unprepared(<<<'SQL'
            CREATE TABLE rental_vehicle_allocations (
                id bigserial PRIMARY KEY,
                rental_vehicle_id bigint NOT NULL REFERENCES rental_vehicles(id) ON DELETE CASCADE,
                source_type varchar(16) NOT NULL CHECK (source_type IN ('rental', 'maintenance')),
                source_id bigint NOT NULL,
                start_date date NOT NULL,
                end_date date NOT NULL,
                CONSTRAINT rental_allocations_valid_dates CHECK (start_date < end_date),
                CONSTRAINT rental_allocations_source_unique UNIQUE (source_type, source_id),
                CONSTRAINT rental_allocations_no_overlap EXCLUDE USING gist (
                    rental_vehicle_id WITH =,
                    daterange(start_date, end_date, '[)') WITH &&
                )
            );

            CREATE FUNCTION sync_rental_vehicle_allocation() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE allocation_type text := TG_ARGV[0];
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    DELETE FROM rental_vehicle_allocations WHERE source_type = allocation_type AND source_id = OLD.id;
                    RETURN OLD;
                END IF;
                IF allocation_type = 'rental' THEN
                    IF NEW.status NOT IN ('requested', 'confirmed', 'active') THEN
                        DELETE FROM rental_vehicle_allocations WHERE source_type = allocation_type AND source_id = NEW.id;
                    ELSE
                        INSERT INTO rental_vehicle_allocations (rental_vehicle_id, source_type, source_id, start_date, end_date)
                        VALUES (NEW.rental_vehicle_id, allocation_type, NEW.id, NEW.pickup_date, NEW.return_date)
                        ON CONFLICT (source_type, source_id) DO UPDATE SET
                            rental_vehicle_id = EXCLUDED.rental_vehicle_id, start_date = EXCLUDED.start_date, end_date = EXCLUDED.end_date;
                    END IF;
                ELSE
                    INSERT INTO rental_vehicle_allocations (rental_vehicle_id, source_type, source_id, start_date, end_date)
                    VALUES (NEW.rental_vehicle_id, allocation_type, NEW.id, NEW.start_date, NEW.end_date)
                    ON CONFLICT (source_type, source_id) DO UPDATE SET
                        rental_vehicle_id = EXCLUDED.rental_vehicle_id, start_date = EXCLUDED.start_date, end_date = EXCLUDED.end_date;
                END IF;
                RETURN NEW;
            END $$;

            CREATE TRIGGER rental_allocation_sync AFTER INSERT OR UPDATE OR DELETE ON car_rentals
                FOR EACH ROW EXECUTE FUNCTION sync_rental_vehicle_allocation('rental');
            CREATE TRIGGER maintenance_allocation_sync AFTER INSERT OR UPDATE OR DELETE ON rental_maintenance_blocks
                FOR EACH ROW EXECUTE FUNCTION sync_rental_vehicle_allocation('maintenance');

            INSERT INTO rental_vehicle_allocations (rental_vehicle_id, source_type, source_id, start_date, end_date)
                SELECT rental_vehicle_id, 'rental', id, pickup_date, return_date FROM car_rentals
                WHERE status IN ('requested', 'confirmed', 'active');
            INSERT INTO rental_vehicle_allocations (rental_vehicle_id, source_type, source_id, start_date, end_date)
                SELECT rental_vehicle_id, 'maintenance', id, start_date, end_date FROM rental_maintenance_blocks;
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') return;
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS rental_allocation_sync ON car_rentals;
            DROP TRIGGER IF EXISTS maintenance_allocation_sync ON rental_maintenance_blocks;
            DROP FUNCTION IF EXISTS sync_rental_vehicle_allocation();
            DROP TABLE IF EXISTS rental_vehicle_allocations;
        SQL);
    }
};
