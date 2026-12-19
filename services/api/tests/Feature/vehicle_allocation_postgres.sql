-- Run only in a disposable PostgreSQL database after applying the rental migrations.
\set ON_ERROR_STOP on
INSERT INTO rental_vehicles (public_id, reference, name, brand, year, category, branch, plate, color, seats, daily_rate, weekly_rate, monthly_rate, image_url)
VALUES ('allocation-test-vehicle', 'TEST-ALLOC', 'Test car', 'Test', 2026, 'Sedan', 'Dubai', 'TEST-ALLOC', 'Black', 5, 100, 600, 2000, '/test.jpg');
INSERT INTO rental_customers (public_id, name, phone) VALUES ('allocation-test-customer', 'Test customer', '000000000');
INSERT INTO car_rentals (public_id, reference, rental_vehicle_id, rental_customer_id, pickup_date, return_date, pickup_location, return_location, rate, subtotal, tax_amount, total_amount, deposit)
VALUES ('allocation-test-rental', 'TEST-RENTAL', 1, 1, '2030-01-01', '2030-01-04', 'Dubai', 'Dubai', 100, 300, 15, 315, 0);

DO $$
BEGIN
  BEGIN
    INSERT INTO rental_maintenance_blocks (public_id, rental_vehicle_id, start_date, end_date, reason)
    VALUES ('overlap-test', 1, '2030-01-03', '2030-01-05', 'Test');
    RAISE EXCEPTION 'Overlapping maintenance was accepted';
  EXCEPTION WHEN exclusion_violation THEN NULL; END;
END $$;

-- Adjacent windows are allowed; activating an overlapping cancelled rental is not.
INSERT INTO rental_maintenance_blocks (public_id, rental_vehicle_id, start_date, end_date, reason)
VALUES ('adjacent-test', 1, '2030-01-04', '2030-01-06', 'Test');
INSERT INTO car_rentals (public_id, reference, rental_vehicle_id, rental_customer_id, pickup_date, return_date, pickup_location, return_location, status, rate, subtotal, tax_amount, total_amount, deposit)
VALUES ('cancelled-test', 'TEST-CANCELLED', 1, 1, '2030-01-04', '2030-01-05', 'Dubai', 'Dubai', 'cancelled', 100, 100, 5, 105, 0);
DO $$
BEGIN
  BEGIN
    UPDATE car_rentals SET status = 'confirmed' WHERE reference = 'TEST-CANCELLED';
    RAISE EXCEPTION 'Conflicting rental activation was accepted';
  EXCEPTION WHEN exclusion_violation THEN NULL; END;
END $$;
DELETE FROM rental_maintenance_blocks WHERE public_id = 'adjacent-test';
UPDATE car_rentals SET status = 'confirmed' WHERE reference = 'TEST-CANCELLED';
UPDATE car_rentals SET status = 'cancelled' WHERE reference = 'TEST-RENTAL';
DO $$
BEGIN
  IF (SELECT count(*) FROM rental_vehicle_allocations) <> 1 THEN
    RAISE EXCEPTION 'Allocation release or synchronization failed';
  END IF;
END $$;
