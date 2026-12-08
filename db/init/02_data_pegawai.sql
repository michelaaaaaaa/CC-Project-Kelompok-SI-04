USE autora;
SET NAMES utf8mb4;
INSERT INTO pegawai (nama_pegawai, username, password, no_hp) VALUES
('Agus Setiawan', 'agus', SHA2('admin123',256), '081245678901'),
('Lina Marlina', 'lina', SHA2('admin456',256), '081256789012'),
('Rian Saputra', 'rian', SHA2('admin789',256), '081267890123'),
('Siti Nurhaliza', 'siti', SHA2('admin321',256), '081278901234'),
('Budi Santoso', 'budi', SHA2('admin654',256), '081289012345'),
('Dewi Lestari', 'dewi', SHA2('admin987',256), '081290123456'),
('Hendra Wijaya', 'hendra', SHA2('pass001',256), '081234567800'),
('Maya Puspita', 'maya', SHA2('pass002',256), '081234567801'),
('Rizki Maulana', 'rizki', SHA2('pass003',256), '081234567802'),
('Wulan Kartika', 'wulan', SHA2('pass004',256), '081234567803'),
('Joko Prabowo', 'joko', SHA2('pass005',256), '081234567804'),
('Nur Aisyah', 'aisyah', SHA2('pass006',256), '081234567805'),
('Fajar Ramadhan', 'fajar', SHA2('pass007',256), '081234567806'),
('Citra Andini', 'citra', SHA2('pass008',256), '081234567807'),
('Teguh Prasetyo', 'teguh', SHA2('pass009',256), '081234567808'),
('Silvia Putri', 'silvia', SHA2('pass010',256), '081234567809'),
('Doni Kurniawan', 'doni', SHA2('pass011',256), '081234567810'),
('Rahmawati', 'rahma', SHA2('pass012',256), '081234567811'),
('Andi Setiaji', 'andi', SHA2('pass013',256), '081234567812'),
('Mila Karlina', 'mila', SHA2('pass014',256), '081234567813'),
('Ferry Nugraha', 'ferry', SHA2('pass015',256), '081234567814'),
('Putri Amelia', 'putri', SHA2('pass016',256), '081234567815'),
('Galang Prakoso', 'galang', SHA2('pass017',256), '081234567816'),
('Sheila Adelia', 'sheila', SHA2('pass018',256), '081234567817'),
('Rama Sadewa', 'rama', SHA2('pass019',256), '081234567818'),
('Kirana Larasati', 'kirana', SHA2('pass020',256), '081234567819'),
('Zaki Ramadhan', 'zaki', SHA2('pass021',256), '081234567820'),
('Tania Young', 'tania', SHA2('pass022',256), '081234567821'),
('Yoga Pratama', 'yoga', SHA2('pass023',256), '081234567822'),
('Salsa Bilqis', 'salsa', SHA2('pass024',256), '081234567823'),
('Dimas Firdaus', 'dimas', SHA2('pass025',256), '081234567824'),
('Nia Safitri', 'nia', SHA2('pass026',256), '081234567825'),
('Bayu Aji', 'bayu', SHA2('pass027',256), '081234567826'),
('Widya Carol', 'widya', SHA2('pass028',256), '081234567827'),
('Arman Hakim', 'arman', SHA2('pass029',256), '081234567828'),
('Salsa Azzahra', 'azzahra', SHA2('pass030',256), '081234567829'),
('Hadi Nur', 'hadi', SHA2('pass031',256), '081234567830'),
('Eka Purnama', 'eka', SHA2('pass032',256), '081234567831'),
('Arya Wicaksono', 'arya', SHA2('pass033',256), '081234567832'),
('Melisa Anggraini', 'melisa', SHA2('pass034',256), '081234567833'),
('Darren Mahesa', 'darren', SHA2('pass035',256), '081234567834'),
('Kiki Nurlaila', 'kiki', SHA2('pass036',256), '081234567835'),
('Sandro Pramudya', 'sandro', SHA2('pass037',256), '081234567836'),
('Bella Marsha', 'bella', SHA2('pass038',256), '081234567837'),
('Gilang Saputra', 'gilang', SHA2('pass039',256), '081234567838'),
('Rara Yunita', 'rara', SHA2('pass040',256), '081234567839'),
('Farhan Nur', 'farhan', SHA2('pass041',256), '081234567840'),
('Cindy Oktavia', 'cindy', SHA2('pass042',256), '081234567841'),
('Reza Ananda', 'reza', SHA2('pass043',256), '081234567842'),
('Alya Safira', 'alya', SHA2('pass044',256), '081234567843');

-- Akun demo yang dapat login: Agus (Super Admin), Lina (Admin), dan 8 Pegawai.
UPDATE pegawai SET role='super_admin', status_akun='aktif' WHERE username='agus';
UPDATE pegawai SET role='admin', status_akun='aktif' WHERE username='lina';
UPDATE pegawai SET role='pegawai', status_akun='aktif'
WHERE username IN ('rian','siti','budi','dewi','hendra','maya','rizki','wulan');
UPDATE pegawai SET status_akun='nonaktif'
WHERE username NOT IN ('agus','lina','rian','siti','budi','dewi','hendra','maya','rizki','wulan');
