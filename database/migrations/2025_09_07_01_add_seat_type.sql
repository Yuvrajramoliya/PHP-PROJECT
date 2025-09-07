ALTER TABLE seats
ADD COLUMN seat_type ENUM('regular','premium','vip') NULL AFTER row_number;

-- Optional backfill example for existing data (assumes row_number bands)
-- UPDATE seats SET seat_type = CASE
--   WHEN row_number <= 2 THEN 'vip'
--   WHEN row_number <= 5 THEN 'premium'
--   ELSE 'regular' END
-- WHERE seat_type IS NULL;

