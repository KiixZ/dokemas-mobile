-- MariaDB. Preview first. Only events with an explicit past year in the title.
-- Events without a year are left for manual review. Never run on a database
-- without a backup. The DELETE excludes destinations with user-linked history.
SELECT d.id, d.upstream_id, d.name
FROM destinations d
JOIN categories c ON c.id = d.category_id
WHERE c.upstream_id = 24
  AND d.upstream_id IS NOT NULL
  AND d.name REGEXP '(^|[^0-9])(19|20)[0-9]{2}([^0-9]|$)'
  AND CAST(REGEXP_SUBSTR(d.name, '(19|20)[0-9]{2}') AS UNSIGNED) < YEAR(CURDATE())
  AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.destination_id = d.id)
  AND NOT EXISTS (SELECT 1 FROM wishlists w WHERE w.destination_id = d.id)
  AND NOT EXISTS (SELECT 1 FROM itinerary_items i WHERE i.destination_id = d.id)
  AND NOT EXISTS (
      SELECT 1 FROM destination_refs dr
      WHERE dr.upstream_id = d.upstream_id
        AND (EXISTS (SELECT 1 FROM reviews r WHERE r.destination_ref_id = dr.id)
          OR EXISTS (SELECT 1 FROM wishlists w WHERE w.destination_ref_id = dr.id)
          OR EXISTS (SELECT 1 FROM itinerary_items i WHERE i.destination_ref_id = dr.id))
  )
ORDER BY d.name;

-- phpMyAdmin: after reviewing the SELECT output, run ONLY this DELETE statement.
-- Do not wrap it in START TRANSACTION unless COMMIT is issued on the same connection.
DELETE d FROM destinations d
JOIN categories c ON c.id = d.category_id
WHERE c.upstream_id = 24
  AND d.upstream_id IS NOT NULL
  AND d.name REGEXP '(^|[^0-9])(19|20)[0-9]{2}([^0-9]|$)'
  AND CAST(REGEXP_SUBSTR(d.name, '(19|20)[0-9]{2}') AS UNSIGNED) < YEAR(CURDATE())
  AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.destination_id = d.id)
  AND NOT EXISTS (SELECT 1 FROM wishlists w WHERE w.destination_id = d.id)
  AND NOT EXISTS (SELECT 1 FROM itinerary_items i WHERE i.destination_id = d.id)
  AND NOT EXISTS (
      SELECT 1 FROM destination_refs dr
      WHERE dr.upstream_id = d.upstream_id
        AND (EXISTS (SELECT 1 FROM reviews r WHERE r.destination_ref_id = dr.id)
          OR EXISTS (SELECT 1 FROM wishlists w WHERE w.destination_ref_id = dr.id)
          OR EXISTS (SELECT 1 FROM itinerary_items i WHERE i.destination_ref_id = dr.id))
  );
-- Then run the SELECT above again in a new query; it should return zero rows.
