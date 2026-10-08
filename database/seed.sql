USE ict_amms;

-- Demo password for all accounts: Admin@123
INSERT INTO departments (department_name, description) VALUES
('ICT Services', 'Central ICT support and infrastructure'),
('Finance', 'Accounts and finance operations'),
('Human Resources', 'Staff records and administration'),
('Academic Affairs', 'Teaching and learning support'),
('Administration', 'General administration');

INSERT INTO locations (location_name, building, floor_room) VALUES
('Server Room', 'ICT Block', 'Ground Floor'),
('ICT Helpdesk', 'ICT Block', 'Room 12'),
('Finance Office', 'Admin Block', 'First Floor'),
('HR Office', 'Admin Block', 'Second Floor'),
('Computer Lab A', 'Science Block', 'Lab 1'),
('Lecture Hall 2', 'Main Campus', 'Hall 2');

INSERT INTO asset_categories (category_name, description) VALUES
('Desktop Computer', 'Workstation PCs'),
('Laptop', 'Portable computers'),
('Printer', 'Network and local printers'),
('Server', 'Physical and virtual servers'),
('Networking Equipment', 'Switches, routers, access points'),
('Projector', 'Classroom and meeting projectors'),
('Scanner', 'Document scanners');

INSERT INTO users (full_name, email, password_hash, role, phone, department_id, is_active) VALUES
('System Administrator', 'admin@ict.local', '$2y$10$f4K2435UWu.l/JsuLALrOeusEmZ3JIXPD8vwjnNdeG1rFz7S0YNRy', 'administrator', '0700000001', 1, 1),
('Jane Mwangi', 'manager@ict.local', '$2y$10$f4K2435UWu.l/JsuLALrOeusEmZ3JIXPD8vwjnNdeG1rFz7S0YNRy', 'ict_manager', '0700000002', 1, 1),
('Peter Otieno', 'tech@ict.local', '$2y$10$f4K2435UWu.l/JsuLALrOeusEmZ3JIXPD8vwjnNdeG1rFz7S0YNRy', 'technician', '0700000003', 1, 1),
('Mary Wanjiku', 'staff@ict.local', '$2y$10$f4K2435UWu.l/JsuLALrOeusEmZ3JIXPD8vwjnNdeG1rFz7S0YNRy', 'staff', '0700000004', 2, 1),
('Samuel Kariuki', 'procurement@ict.local', '$2y$10$f4K2435UWu.l/JsuLALrOeusEmZ3JIXPD8vwjnNdeG1rFz7S0YNRy', 'procurement', '0700000005', 5, 1);

INSERT INTO assets (asset_tag, serial_number, name, category_id, department_id, location_id, assigned_user_id, supplier, purchase_date, purchase_cost, status, condition_note, notes) VALUES
('ICT-PC-001', 'DL-PC-88921', 'Dell OptiPlex 7090', 1, 2, 3, 4, 'Tech Distributors Ltd', '2023-02-14', 85000.00, 'assigned', 'good', 'Finance workstation'),
('ICT-LT-014', 'HP-LT-44102', 'HP EliteBook 840', 2, 1, 2, 2, 'HP Kenya', '2024-01-09', 125000.00, 'assigned', 'good', 'ICT manager laptop'),
('ICT-PR-007', 'CN-PR-22011', 'HP LaserJet Pro M404dn', 3, 2, 3, NULL, 'Office Supplies Ltd', '2022-11-03', 42000.00, 'in_repair', 'fair', 'Paper jam reported'),
('ICT-SV-001', 'DL-SV-10021', 'Dell PowerEdge R740', 4, 1, 1, NULL, 'Dell Technologies', '2021-08-20', 480000.00, 'available', 'good', 'Primary file server'),
('ICT-SW-003', 'CS-SW-8821', 'Cisco Catalyst 2960', 5, 1, 1, NULL, 'Network Hub Ltd', '2022-05-12', 95000.00, 'available', 'good', 'Core access switch'),
('ICT-PJ-002', 'EP-PJ-3310', 'Epson EB-X51 Projector', 6, 4, 6, NULL, 'AV Solutions', '2023-09-18', 58000.00, 'available', 'good', 'Lecture hall projector');

INSERT INTO asset_assignments (asset_id, user_id, assigned_by, assigned_at, returned_at, notes) VALUES
(1, 4, 2, '2023-03-01 09:00:00', NULL, 'Issued to Finance'),
(2, 2, 1, '2024-01-15 10:30:00', NULL, 'Issued to ICT Manager');

INSERT INTO asset_transfers (asset_id, from_location_id, to_location_id, from_department_id, to_department_id, transferred_by, transfer_date, reason) VALUES
(3, 2, 3, 1, 2, 2, '2023-01-10 11:00:00', 'Moved to Finance office for shared printing');

INSERT INTO fault_reports (asset_id, reported_by, description, priority, status, reported_at) VALUES
(3, 4, 'Printer repeatedly jams on the third tray and produces faded prints.', 'high', 'assigned', '2026-09-28 08:45:00'),
(1, 4, 'Workstation is slow to boot and frequently disconnects from the network.', 'medium', 'open', '2026-10-05 14:20:00');

INSERT INTO technician_assignments (fault_id, technician_id, assigned_by, assigned_at, notes) VALUES
(1, 3, 2, '2026-09-28 09:15:00', 'Check rollers and toner');

INSERT INTO maintenance_schedules (asset_id, title, frequency_days, due_date, status, notes, created_by) VALUES
(4, 'Quarterly server health check', 90, '2026-10-02', 'overdue', 'Dust, logs, backup verification', 2),
(5, 'Switch firmware and port inspection', 180, '2026-11-15', 'scheduled', 'Check uplink and PoE ports', 2),
(6, 'Projector filter cleaning', 90, '2026-10-20', 'scheduled', 'Clean air filter and lamp hours', 2);

INSERT INTO warranties (asset_id, provider, start_date, expiry_date, coverage_notes) VALUES
(1, 'Dell Technologies', '2023-02-14', '2026-02-13', '3-year next business day'),
(2, 'HP Kenya', '2024-01-09', '2027-01-08', '3-year onsite'),
(4, 'Dell Technologies', '2021-08-20', '2026-08-19', '5-year ProSupport'),
(3, 'HP Kenya', '2022-11-03', '2025-11-02', 'Expired warranty');

INSERT INTO maintenance_records (asset_id, technician_id, fault_id, schedule_id, maintenance_type, diagnosis, work_done, cost, parts_used, completed_at) VALUES
(5, 3, NULL, NULL, 'preventive', 'Routine inspection', 'Cleaned vents and verified all ports', 1500.00, 'None', '2026-07-12 13:00:00');
