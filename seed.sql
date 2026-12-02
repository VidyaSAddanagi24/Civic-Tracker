-- seed.sql : demo data. Import AFTER database.sql (phpMyAdmin > civic_tracker > Import)
-- Demo citizens all use password: Pass@1234
USE civic_tracker;

INSERT INTO users (name, email, password, role) VALUES
('Asha Rao',    'asha@demo.com',  '$2y$10$CyAL5LUOt0Nofi9XUZWSeeluQ2lGY8AUzDkil5HeIQUlSVMEO3OA6', 'citizen'),
('Ravi Kumar',  'ravi@demo.com',  '$2y$10$CyAL5LUOt0Nofi9XUZWSeeluQ2lGY8AUzDkil5HeIQUlSVMEO3OA6', 'citizen'),
('Meera Nair',  'meera@demo.com', '$2y$10$CyAL5LUOt0Nofi9XUZWSeeluQ2lGY8AUzDkil5HeIQUlSVMEO3OA6', 'citizen'),
('Imran Khan',  'imran@demo.com', '$2y$10$CyAL5LUOt0Nofi9XUZWSeeluQ2lGY8AUzDkil5HeIQUlSVMEO3OA6', 'citizen');

-- users: 1 = admin, 2..5 = citizens above
INSERT INTO issues (user_id, title, category, description, latitude, longitude, status, admin_note, created_at) VALUES
(2, 'Deep pothole near bus stop', 'Pothole', 'Road has a deep pothole that fills with water and causes two-wheelers to skid every morning.', 12.9716000, 77.5946000, 'Pending', NULL, NOW() - INTERVAL 1 DAY),
(3, 'Overflowing garbage bin', 'Garbage', 'Bin has been overflowing for a week and spilling onto the footpath near the market entrance.', 12.9784000, 77.6408000, 'In Progress', 'Collection truck scheduled for this week.', NOW() - INTERVAL 3 DAY),
(4, 'Streetlight not working', 'Streetlight', 'Three streetlights are dark on the park road, making the evening walk unsafe.', 12.9352000, 77.6245000, 'Pending', NULL, NOW() - INTERVAL 4 DAY),
(5, 'Water pipe leakage', 'Water Leakage', 'Main pipe has been leaking at the junction for days and wasting a lot of water.', 12.9121000, 77.6446000, 'Resolved', 'Pipe replaced and road patched by the water board.', NOW() - INTERVAL 10 DAY),
(2, 'Broken footpath tiles', 'Other', 'Loose tiles outside the school gate are a trip hazard for kids.', 12.9989000, 77.5921000, 'Pending', NULL, NOW() - INTERVAL 6 DAY),
(3, 'Open manhole on main road', 'Other', 'Manhole cover is missing and only a stick is marking it. Very dangerous at night.', 12.9591000, 77.6974000, 'In Progress', 'Barricade placed, cover replacement ordered.', NOW() - INTERVAL 2 DAY);

-- sample upvotes (one per user per issue)
INSERT INTO upvotes (user_id, issue_id) VALUES
(3,1),(4,1),(5,1),(2,3),(3,3),(5,3),(2,2),(4,2),(2,4),(3,4),(4,4),(5,4),(3,6),(4,6);

UPDATE issues SET upvote_count = (SELECT COUNT(*) FROM upvotes WHERE issue_id = issues.id);
