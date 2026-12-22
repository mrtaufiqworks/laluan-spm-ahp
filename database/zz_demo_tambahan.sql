-- ZZ: data DUMMY tambahan untuk demo localhost (diimport selepas sistem_cadangan.sql).
-- Admin sedia ada: admin@sistem.local / Admin@123 (daripada README asal).
INSERT INTO d1_pengguna (nama, emel, kata_laluan, peranan) VALUES
('Pelajar Demo', 'pelajar@demo.local', '$2y$10$OMxe.YcF1dqq95q8WTprg.Oay/ytZCFWhcg4U27I3Aa39NOm.jYVa', 'pelajar'),
('Pelajar Demo Dua', 'pelajar2@demo.local', '$2y$10$OMxe.YcF1dqq95q8WTprg.Oay/ytZCFWhcg4U27I3Aa39NOm.jYVa', 'pelajar');
SET @p := (SELECT id_pengguna FROM d1_pengguna WHERE emel = 'pelajar@demo.local');
INSERT INTO d2_keputusan_spm (id_pengguna, subjek, gred) VALUES
(@p,'Bahasa Melayu','A'),(@p,'Bahasa Inggeris','A-'),(@p,'Matematik','A+'),(@p,'Sejarah','B+'),
(@p,'Pendidikan Islam','A'),(@p,'Matematik Tambahan','A-'),(@p,'Fizik','B+'),(@p,'Kimia','A-'),(@p,'Biologi','B');
