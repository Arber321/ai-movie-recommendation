-- ====================================================================
-- database.sql  —  STRUKTURA E BAZËS SË TË DHËNAVE
-- ====================================================================
-- Si përdoret:
--   1. Hap XAMPP -> Start te Apache dhe MySQL
--   2. Hap http://localhost/phpmyadmin
--   3. Kliko "Import" (lart) -> zgjidh këtë skedar -> kliko "Go"
-- Do të krijohet baza "movie_ai_app" me tabelat dhe disa të dhëna demo.
-- ====================================================================

-- Krijojmë bazën e të dhënave (nëse nuk ekziston) dhe e zgjedhim.
-- utf8mb4 na lejon shkronjat shqipe (ë, ç) dhe emoji.
CREATE DATABASE IF NOT EXISTS movie_ai_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE movie_ai_app;

-- --------------------------------------------------------------------
-- 1) USERS — çdo person i regjistruar (përdorues i thjeshtë ose admin)
-- --------------------------------------------------------------------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,               -- numri unik i përdoruesit
  name VARCHAR(100) NOT NULL,                      -- emri & mbiemri
  email VARCHAR(150) NOT NULL UNIQUE,              -- UNIQUE = s'mund të ketë 2 njerëz me të njëjtin email
  password VARCHAR(255) NOT NULL,                  -- fjalëkalimi i KRIPTUAR (kurrë tekst i qartë!)
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  status ENUM('aktiv','joaktiv') NOT NULL DEFAULT 'aktiv',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP   -- data e regjistrimit (vendoset vetë)
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 2) MOVIES — filmat
-- --------------------------------------------------------------------
CREATE TABLE movies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  year SMALLINT,
  duration SMALLINT,                               -- kohëzgjatja në minuta
  director VARCHAR(150),
  actors VARCHAR(300),
  description TEXT,
  poster_url VARCHAR(255),                         -- rruga e fotos, p.sh. uploads/posters/abc.jpg
  trailer_url VARCHAR(255),                        -- link YouTube/Vimeo
  video_url VARCHAR(255),                          -- link për luajtje
  status ENUM('aktiv','joaktiv') NOT NULL DEFAULT 'aktiv',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 3) GENRES — zhanret (Aksion, Komedi, ...)
-- --------------------------------------------------------------------
CREATE TABLE genres (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 4) MOVIE_GENRES — lidh filmat me zhanret (shumë-me-shumë)
--    Një film mund të ketë shumë zhanre, një zhanër shumë filma.
--    ON DELETE CASCADE = nëse fshihet filmi, fshihen edhe lidhjet.
-- --------------------------------------------------------------------
CREATE TABLE movie_genres (
  movie_id INT NOT NULL,
  genre_id INT NOT NULL,
  PRIMARY KEY (movie_id, genre_id),
  FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
  FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 5) AI_TAGS — fjalëkyçe që i ndihmojnë IA-së (p.sh. "mister")
-- --------------------------------------------------------------------
CREATE TABLE ai_tags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tag_name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 6) MOVIE_AI_TAGS — lidh filmat me tags
-- --------------------------------------------------------------------
CREATE TABLE movie_ai_tags (
  movie_id INT NOT NULL,
  tag_id INT NOT NULL,
  PRIMARY KEY (movie_id, tag_id),
  FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
  FOREIGN KEY (tag_id) REFERENCES ai_tags(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 7) USER_PREFERENCES — zhanret që përdoruesi zgjodhi gjatë regjistrimit
-- --------------------------------------------------------------------
CREATE TABLE user_preferences (
  user_id INT NOT NULL,
  genre_id INT NOT NULL,
  PRIMARY KEY (user_id, genre_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 8) USER_LISTS — "Shto në listë", "Më pëlqen", "S'më pëlqen"
--    type tregon cilin nga tre veprimet ka bërë përdoruesi.
-- --------------------------------------------------------------------
CREATE TABLE user_lists (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  movie_id INT NOT NULL,
  type ENUM('watchlist','liked','disliked') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_list (user_id, movie_id, type),  -- s'lejon dublikatë
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 9) SETTINGS — konfigurimet (API Key, modeli i Gemini, limitet, ...)
--    Çdo rresht është një çift: çelës -> vlerë.
-- --------------------------------------------------------------------
CREATE TABLE settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(80) NOT NULL UNIQUE,
  setting_value TEXT
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 10) AI_REQUESTS — (tabelë ndihmëse) regjistron çdo kërkesë drejt IA-së
--     që të respektojmë limitet "15 në minutë / 1500 në ditë".
-- --------------------------------------------------------------------
CREATE TABLE ai_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ====================================================================
-- TË DHËNA (përmban filma shqiptarë + filma falas në YouTube)
-- ====================================================================
-- Përmbajtja: filmat shqiptarë nga listat e Wikipedias dhe filma ndërkombëtarë
-- me domen publik ose licencë të hapur (falas).
-- SHËNIM I RËNDËSISHËM: linku te kolona trailer_url është një KËRKIM në YouTube
-- për atë film (jo link i drejtpërdrejtë), sepse linqet e videove ndryshojnë.
-- Kur gjen linkun e saktë, ngjite te "Linku i Videos" nga admin/edit_movie.php.
-- ====================================================================

INSERT INTO genres (id, name) VALUES
 (1,'Aksion'),
 (2,'Komedi'),
 (3,'Dramë'),
 (4,'Sci-Fi'),
 (5,'Thriller'),
 (6,'Horror'),
 (7,'Historik'),
 (8,'Romancë'),
 (9,'Animacion'),
 (10,'Dokumentar'),
 (11,'Familje'),
 (12,'Luftë'),
 (13,'Aventurë'),
 (14,'Krim');

-- Dy përdorues demo (fjalëkalimet janë të kriptuara):
--   admin@email.com / admin123   (administrator)
--   user@email.com  / user123    (përdorues)
INSERT INTO users (id, name, email, password, role) VALUES
 (1,'Administratori','admin@email.com','$2y$10$BQkzo2DlVkgbu6f2Lq0gQ.ZYsAU/P93dEDs0lYQE/p0cZh2eMmrqq','admin'),
 (2,'Përdorues Demo','user@email.com','$2y$10$4BV6oRcFJBESMQev61Bdu.7yTWRTQv5CGiSIDUxsxIh1x0Qs2oNpS','user');

INSERT INTO user_preferences (user_id, genre_id) VALUES (2,3),(2,7),(2,2);

INSERT INTO settings (setting_key, setting_value) VALUES
 ('api_key',''),('ai_model','gemini-3.8-flash'),('limit_per_minute','15'),('limit_per_day','1500'),
 ('free_tier_terms','1'),('language','Shqip'),('email_notifications','0');

INSERT INTO ai_tags (id, tag_name) VALUES
 (1,'film shqiptar'),
 (2,'kinostudio'),
 (3,'klasik shqiptar'),
 (4,'luftë'),
 (5,'histori'),
 (6,'heroizëm'),
 (7,'mesjetë'),
 (8,'histori e kinemasë'),
 (9,'fëmijë'),
 (10,'miqësi'),
 (11,'aventurë'),
 (12,'arsim'),
 (13,'rilindja'),
 (14,'legjendë'),
 (15,'besa'),
 (16,'kadare'),
 (17,'tranzicion'),
 (18,'bunker'),
 (19,'humor i zi'),
 (20,'komunizëm'),
 (21,'satirë'),
 (22,'vitet 90'),
 (23,'kina'),
 (24,'çiklistë'),
 (25,'arratisje'),
 (26,'emigrim'),
 (27,'dashuri'),
 (28,'gjermani'),
 (29,'burg'),
 (30,'dramë njerëzore'),
 (31,'provincë'),
 (32,'jeta e përditshme'),
 (33,'falas në youtube'),
 (34,'film ndërkombëtar'),
 (35,'domen publik'),
 (36,'film pa zë'),
 (37,'e bardhë e zezë'),
 (38,'klasik'),
 (39,'vampir'),
 (40,'frikë'),
 (41,'mister'),
 (42,'ekspresionizëm'),
 (43,'e ardhmja'),
 (44,'robot'),
 (45,'pabarazi'),
 (46,'hënë'),
 (47,'hapësirë'),
 (48,'fantashkencë'),
 (49,'western'),
 (50,'grabitje'),
 (51,'tren'),
 (52,'komedi pa zë'),
 (53,'aksion'),
 (54,'ëndrra'),
 (55,'dashuri prindërore'),
 (56,'chaplin'),
 (57,'ar'),
 (58,'cirk'),
 (59,'lartësi'),
 (60,'opera'),
 (61,'fantazmë'),
 (62,'revolucion'),
 (63,'dyfishim'),
 (64,'zombie'),
 (65,'alienë'),
 (66,'kult'),
 (67,'paris'),
 (68,'romancë'),
 (69,'komedi me të folur të shpejtë'),
 (70,'gazetari'),
 (71,'bimë'),
 (72,'shtëpi me fantazma'),
 (73,'apokalips'),
 (74,'film noir'),
 (75,'krim'),
 (76,'shkencëtar i çmendur'),
 (77,'festa'),
 (78,'propagandë'),
 (79,'shtriga'),
 (80,'demon'),
 (81,'dinosaur'),
 (82,'dramë klasike'),
 (83,'besim'),
 (84,'stuhi'),
 (85,'gjakmarrje'),
 (86,'anije'),
 (87,'martesë'),
 (88,'kolegj'),
 (89,'qytet'),
 (90,'eksperimental'),
 (91,'dokumentar'),
 (92,'arktik'),
 (93,'magji'),
 (94,'maskë'),
 (95,'blender foundation'),
 (96,'licencë e hapur'),
 (97,'animacion'),
 (98,'dragua'),
 (99,'surreale'),
 (100,'natyrë'),
 (101,'fantazi');

INSERT INTO movies (id, title, year, duration, director, actors, description, poster_url, trailer_url, video_url, status) VALUES
 (1,'Skënderbeu',1953,NULL,'Sergei Yutkevich','Besim Levonja','Bashkëprodhim shqiptaro-sovjetik për jetën e heroit kombëtar Gjergj Kastrioti Skënderbeu dhe luftën e tij kundër pushtimit osman. Filmi mori një çmim ndërkombëtar në Festivalin e Kanës në vitin 1954.',NULL,'https://www.youtube.com/results?search_query=Sk%C3%ABnderbeu+film+shqiptar',NULL,'aktiv'),
 (2,'Fëmijët e saj',1957,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1957, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=F%C3%ABmij%C3%ABt+e+saj+film+shqiptar',NULL,'aktiv'),
 (3,'Tana',1958,NULL,'Kristaq Dhamo',NULL,'Filmi i parë artistik shqiptar i realizuar nga kineastë shqiptarë, me regji të Kristaq Dhamos. Një moment historik për kinematografinë shqiptare.',NULL,'https://www.youtube.com/results?search_query=Tana+film+shqiptar',NULL,'aktiv'),
 (4,'Furtuna',1959,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1959, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Furtuna+film+shqiptar',NULL,'aktiv'),
 (5,'Debatik',1961,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1961, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Debatik+film+shqiptar',NULL,'aktiv'),
 (6,'Detyrë e posaçme',1963,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1963, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Detyr%C3%AB+e+posa%C3%A7me+film+shqiptar',NULL,'aktiv'),
 (7,'Toka jonë',1964,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1964, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Toka+jon%C3%AB+film+shqiptar',NULL,'aktiv'),
 (8,'Vitet e para',1965,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1965, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Vitet+e+para+film+shqiptar',NULL,'aktiv'),
 (9,'Komisari i dritës',1966,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1966, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Komisari+i+drit%C3%ABs+film+shqiptar',NULL,'aktiv'),
 (10,'Oshëtimë në bregdet',1966,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1966, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Osh%C3%ABtim%C3%AB+n%C3%AB+bregdet+film+shqiptar',NULL,'aktiv'),
 (11,'Dueli i heshtur',1967,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1967, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Dueli+i+heshtur+film+shqiptar',NULL,'aktiv'),
 (12,'Ngadhnim mbi vdekjen',1967,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1967, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Ngadhnim+mbi+vdekjen+film+shqiptar',NULL,'aktiv'),
 (13,'Horizonte të hapura',1968,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1968, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Horizonte+t%C3%AB+hapura+film+shqiptar',NULL,'aktiv'),
 (14,'Prita',1968,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1968, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Prita+film+shqiptar',NULL,'aktiv'),
 (15,'Njësiti guerril',1969,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1969, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nj%C3%ABsiti+guerril+film+shqiptar',NULL,'aktiv'),
 (16,'Plagë të vjetra',1969,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1969, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Plag%C3%AB+t%C3%AB+vjetra+film+shqiptar',NULL,'aktiv'),
 (17,'Gjurma',1970,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1970, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Gjurma+film+shqiptar',NULL,'aktiv'),
 (18,'Guximtarët',1970,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1970, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Guximtar%C3%ABt+film+shqiptar',NULL,'aktiv'),
 (19,'I teti në Bronx',1970,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1970, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=I+teti+n%C3%AB+Bronx+film+shqiptar',NULL,'aktiv'),
 (20,'Lugina e pushkatarëve',1970,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1970, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Lugina+e+pushkatar%C3%ABve+film+shqiptar',NULL,'aktiv'),
 (21,'Mësim për Lindën',1970,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1970, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=M%C3%ABsim+p%C3%ABr+Lind%C3%ABn+film+shqiptar',NULL,'aktiv'),
 (22,'Montatorja',1970,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1970, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Montatorja+film+shqiptar',NULL,'aktiv'),
 (23,'Kur zbardhi një ditë',1971,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1971, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Kur+zbardhi+nj%C3%AB+dit%C3%AB+film+shqiptar',NULL,'aktiv'),
 (24,'Mëngjeze lufte',1971,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1971, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=M%C3%ABngjeze+lufte+film+shqiptar',NULL,'aktiv'),
 (25,'Malet me blerim mbuluar',1971,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1971, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Malet+me+blerim+mbuluar+film+shqiptar',NULL,'aktiv'),
 (26,'Kapedani',1972,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1972, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Kapedani+film+shqiptar',NULL,'aktiv'),
 (27,'Kryengritje në pallat',1972,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1972, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Kryengritje+n%C3%AB+pallat+film+shqiptar',NULL,'aktiv'),
 (28,'Ndërgjegjia',1972,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1972, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nd%C3%ABrgjegjia+film+shqiptar',NULL,'aktiv'),
 (29,'Odisea e tifozave',1972,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1972, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Odisea+e+tifozave+film+shqiptar',NULL,'aktiv'),
 (30,'Yjet e netëve të gjata',1972,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1972, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Yjet+e+net%C3%ABve+t%C3%AB+gjata+film+shqiptar',NULL,'aktiv'),
 (31,'Brazdat',1973,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1973, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Brazdat+film+shqiptar',NULL,'aktiv'),
 (32,'Krevati i perandorit',1973,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1973, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Krevati+i+perandorit+film+shqiptar',NULL,'aktiv'),
 (33,'Mimoza Llastica',1973,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1973, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Mimoza+Llastica+film+shqiptar',NULL,'aktiv'),
 (34,'Operacioni Zjarri',1973,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1973, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Operacioni+Zjarri+film+shqiptar',NULL,'aktiv'),
 (35,'Cuca e maleve',1974,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1974, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Cuca+e+maleve+film+shqiptar',NULL,'aktiv'),
 (36,'Duke kërkuar 5 orëshin',1974,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1974, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Duke+k%C3%ABrkuar+5+or%C3%ABshin+film+shqiptar',NULL,'aktiv'),
 (37,'Beni ecën vetë',1975,NULL,NULL,NULL,'Film i njohur shqiptar i vitit 1975 me protagonist djalin Beni, i përshtatshëm për të gjithë familjen.',NULL,'https://www.youtube.com/results?search_query=Beni+ec%C3%ABn+vet%C3%AB+film+shqiptar',NULL,'aktiv'),
 (38,'Rrugicat që kërkonin diell',1975,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1975, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Rrugicat+q%C3%AB+k%C3%ABrkonin+diell+film+shqiptar',NULL,'aktiv'),
 (39,'Tomka dhe shokët e tij',1977,NULL,NULL,NULL,'Film aventuresk për fëmijë dhe të rinj, me një grup djemsh që përfshihen në ngjarjet e kohës së Luftës së Dytë Botërore.',NULL,'https://www.youtube.com/results?search_query=Tomka+dhe+shok%C3%ABt+e+tij+film+shqiptar',NULL,'aktiv'),
 (40,'Ballë për ballë',1979,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1979, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Ball%C3%AB+p%C3%ABr+ball%C3%AB+film+shqiptar',NULL,'aktiv'),
 (41,'Dëshmorët e Monumenteve',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=D%C3%ABshmor%C3%ABt+e+Monumenteve+film+shqiptar',NULL,'aktiv'),
 (42,'Gëzhoja e vjetër',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=G%C3%ABzhoja+e+vjet%C3%ABr+film+shqiptar',NULL,'aktiv'),
 (43,'Intendenti',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Intendenti+film+shqiptar',NULL,'aktiv'),
 (44,'Karnavalet',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Karnavalet+film+shqiptar',NULL,'aktiv'),
 (45,'Mëngjese të reja',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=M%C3%ABngjese+t%C3%AB+reja+film+shqiptar',NULL,'aktiv'),
 (46,'Mësonjëtorja',1980,NULL,NULL,NULL,'Film mbi Mësonjëtoren e parë shqipe në Korçë dhe përpjekjet për arsimin në gjuhën shqipe në kohën e Rilindjes.',NULL,'https://www.youtube.com/results?search_query=M%C3%ABsonj%C3%ABtorja+film+shqiptar',NULL,'aktiv'),
 (47,'Në çdo stinë',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=N%C3%AB+%C3%A7do+stin%C3%AB+film+shqiptar',NULL,'aktiv'),
 (48,'Në kufi të dy legjendave',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=N%C3%AB+kufi+t%C3%AB+dy+legjendave+film+shqiptar',NULL,'aktiv'),
 (49,'Një gjeneral kapet rob',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nj%C3%AB+gjeneral+kapet+rob+film+shqiptar',NULL,'aktiv'),
 (50,'Një shoqe nga fshati',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nj%C3%AB+shoqe+nga+fshati+film+shqiptar',NULL,'aktiv'),
 (51,'Nusja',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nusja+film+shqiptar',NULL,'aktiv'),
 (52,'Partizani i vogël Velo',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Partizani+i+vog%C3%ABl+Velo+film+shqiptar',NULL,'aktiv'),
 (53,'Pas vdekjes',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Pas+vdekjes+film+shqiptar',NULL,'aktiv'),
 (54,'Skëterrë ''43',1980,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1980, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Sk%C3%ABterr%C3%AB+%2743+film+shqiptar',NULL,'aktiv'),
 (55,'Dita e parë e emërimit',1981,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1981, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Dita+e+par%C3%AB+e+em%C3%ABrimit+film+shqiptar',NULL,'aktiv'),
 (56,'Gjurmë në kaltërsi',1981,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1981, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Gjurm%C3%AB+n%C3%AB+kalt%C3%ABrsi+film+shqiptar',NULL,'aktiv'),
 (57,'Kërcënimi',1981,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1981, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=K%C3%ABrc%C3%ABnimi+film+shqiptar',NULL,'aktiv'),
 (58,'Kur xhirohej një film',1981,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1981, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Kur+xhirohej+nj%C3%AB+film+film+shqiptar',NULL,'aktiv'),
 (59,'Qortimet e vjeshtës',1981,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1981, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Qortimet+e+vjesht%C3%ABs+film+shqiptar',NULL,'aktiv'),
 (60,'Besa e kuqe',1982,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1982, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Besa+e+kuqe+film+shqiptar',NULL,'aktiv'),
 (61,'Apasionata',1983,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1983, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Apasionata+film+shqiptar',NULL,'aktiv'),
 (62,'Botë e padukshme',1987,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1987, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Bot%C3%AB+e+padukshme+film+shqiptar',NULL,'aktiv'),
 (63,'Balada e Kurbinit',1989,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1989, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Balada+e+Kurbinit+film+shqiptar',NULL,'aktiv'),
 (64,'Lumi që nuk shteron',1989,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1989, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Lumi+q%C3%AB+nuk+shteron+film+shqiptar',NULL,'aktiv'),
 (65,'Bardhë e zi',1990,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1990, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Bardh%C3%AB+e+zi+film+shqiptar',NULL,'aktiv'),
 (66,'Jeta në duart e tjetrit',1990,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1990, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Jeta+n%C3%AB+duart+e+tjetrit+film+shqiptar',NULL,'aktiv'),
 (67,'Kronikë e një nate vere',1990,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1990, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Kronik%C3%AB+e+nj%C3%AB+nate+vere+film+shqiptar',NULL,'aktiv'),
 (68,'Ngjyrat e moshës',1990,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1990, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Ngjyrat+e+mosh%C3%ABs+film+shqiptar',NULL,'aktiv'),
 (69,'Një djalë dhe një vajzë',1990,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1990, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nj%C3%AB+djal%C3%AB+dhe+nj%C3%AB+vajz%C3%AB+film+shqiptar',NULL,'aktiv'),
 (70,'Shpella e piratëve',1990,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1990, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Shpella+e+pirat%C3%ABve+film+shqiptar',NULL,'aktiv'),
 (71,'Vdekja e burrit',1990,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1990, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Vdekja+e+burrit+film+shqiptar',NULL,'aktiv'),
 (72,'Vetmi',1990,NULL,NULL,NULL,'Film artistik shqiptar i vitit 1990, prodhim i Kinostudios ''Shqipëria e Re''. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Vetmi+film+shqiptar',NULL,'aktiv'),
 (73,'Kush e solli Doruntinën?',1991,NULL,NULL,NULL,'Adaptim filmik i legjendës së Doruntinës dhe besës së vëllait që kthehet nga varri për ta sjellë motrën, bazuar në veprën e Ismail Kadaresë.',NULL,'https://www.youtube.com/results?search_query=Kush+e+solli+Doruntin%C3%ABn%3F+film+shqiptar',NULL,'aktiv'),
 (74,'E djela e fundit',1992,NULL,NULL,NULL,'Film shqiptar i vitit 1992. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=E+djela+e+fundit+film+shqiptar',NULL,'aktiv'),
 (75,'Pas fasadës',1992,NULL,NULL,NULL,'Film shqiptar i vitit 1992. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Pas+fasad%C3%ABs+film+shqiptar',NULL,'aktiv'),
 (76,'Vdekja e kalit',1992,NULL,NULL,NULL,'Film shqiptar i vitit 1992. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Vdekja+e+kalit+film+shqiptar',NULL,'aktiv'),
 (77,'Nekrologji',1993,NULL,NULL,NULL,'Film shqiptar i vitit 1993. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nekrologji+film+shqiptar',NULL,'aktiv'),
 (78,'Njëqind për qind',1993,NULL,NULL,NULL,'Film shqiptar i vitit 1993. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nj%C3%ABqind+p%C3%ABr+qind+film+shqiptar',NULL,'aktiv'),
 (79,'Zemra e nënës',1993,NULL,NULL,NULL,'Film shqiptar i vitit 1993. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Zemra+e+n%C3%ABn%C3%ABs+film+shqiptar',NULL,'aktiv'),
 (80,'Dashuria e fundit',1994,NULL,NULL,NULL,'Film shqiptar i vitit 1994. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Dashuria+e+fundit+film+shqiptar',NULL,'aktiv'),
 (81,'Një ditë nga një jetë',1994,NULL,NULL,NULL,'Film shqiptar i vitit 1994. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nj%C3%AB+dit%C3%AB+nga+nj%C3%AB+jet%C3%AB+film+shqiptar',NULL,'aktiv'),
 (82,'Përdhunuesi',1994,NULL,NULL,NULL,'Film shqiptar i vitit 1994. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=P%C3%ABrdhunuesi+film+shqiptar',NULL,'aktiv'),
 (83,'Plumbi prej plasteline',1994,NULL,NULL,NULL,'Film shqiptar i vitit 1994. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Plumbi+prej+plasteline+film+shqiptar',NULL,'aktiv'),
 (84,'Vazhdojmë me Bethovenin',1994,NULL,NULL,NULL,'Film shqiptar i vitit 1994. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Vazhdojm%C3%AB+me+Bethovenin+film+shqiptar',NULL,'aktiv'),
 (85,'Kolonel Bunker',1996,NULL,'Kujtim Çashku',NULL,'Dramë me humor të zi nga Kujtim Çashku, e vendosur në Shqipërinë e pas-komunizmit, ku bunkerët mbeten simbol i së kaluarës.',NULL,'https://www.youtube.com/results?search_query=Kolonel+Bunker+film+shqiptar',NULL,'aktiv'),
 (86,'Nata',1996,NULL,NULL,NULL,'Film shqiptar i vitit 1996. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nata+film+shqiptar',NULL,'aktiv'),
 (87,'Bolero',1997,NULL,NULL,NULL,'Film shqiptar i vitit 1997. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Bolero+film+shqiptar',NULL,'aktiv'),
 (88,'Porta Eva',1997,NULL,NULL,NULL,'Film shqiptar i vitit 1997. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Porta+Eva+film+shqiptar',NULL,'aktiv'),
 (89,'Dasma e Sakos',1998,NULL,NULL,NULL,'Film shqiptar i vitit 1998. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Dasma+e+Sakos+film+shqiptar',NULL,'aktiv'),
 (90,'Parrullat',2001,NULL,'Gjergj Xhuvani',NULL,'Dramë satirike e vendosur në regjimin komunist, ku parrullat politike bëhen pjesë e përditshmërisë në një fshat shqiptar.',NULL,'https://www.youtube.com/results?search_query=Parrullat+film+shqiptar',NULL,'aktiv'),
 (91,'Tirana Viti Zero',2001,NULL,'Fatmir Koçi',NULL,'Dramë mbi Shqipërinë e viteve ''90 dhe ndryshimet e thella shoqërore pas rënies së regjimit.',NULL,'https://www.youtube.com/results?search_query=Tirana+Viti+Zero+film+shqiptar',NULL,'aktiv'),
 (92,'Zefi',2001,NULL,NULL,NULL,'Film shqiptar i vitit 2001. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Zefi+film+shqiptar',NULL,'aktiv'),
 (93,'Edeni i braktisur',2002,NULL,NULL,NULL,'Film shqiptar i vitit 2002. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Edeni+i+braktisur+film+shqiptar',NULL,'aktiv'),
 (94,'Lule të kuqe, lule të zeza',2003,NULL,NULL,NULL,'Film shqiptar i vitit 2003. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Lule+t%C3%AB+kuqe%2C+lule+t%C3%AB+zeza+film+shqiptar',NULL,'aktiv'),
 (95,'Nata pa hënë',2003,NULL,NULL,NULL,'Film shqiptar i vitit 2003. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nata+pa+h%C3%ABn%C3%AB+film+shqiptar',NULL,'aktiv'),
 (96,'Një ditë e mrekullueshme',2003,NULL,NULL,NULL,'Film shqiptar i vitit 2003. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Nj%C3%AB+dit%C3%AB+e+mrekullueshme+film+shqiptar',NULL,'aktiv'),
 (97,'Yllka',2003,NULL,NULL,NULL,'Film shqiptar i vitit 2003. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Yllka+film+shqiptar',NULL,'aktiv'),
 (98,'I dashur armik',2004,NULL,NULL,NULL,'Film shqiptar i vitit 2004. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=I+dashur+armik+film+shqiptar',NULL,'aktiv'),
 (99,'Vals',2004,NULL,NULL,NULL,'Film shqiptar i vitit 2004. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Vals+film+shqiptar',NULL,'aktiv'),
 (100,'Luleborë',2005,NULL,NULL,NULL,'Film shqiptar i vitit 2005. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Lulebor%C3%AB+film+shqiptar',NULL,'aktiv'),
 (101,'Gjoleka, djali i Abazit',2006,NULL,NULL,NULL,'Film shqiptar i vitit 2006. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Gjoleka%2C+djali+i+Abazit+film+shqiptar',NULL,'aktiv'),
 (102,'Syri magjik',2006,NULL,NULL,NULL,'Film shqiptar i vitit 2006. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Syri+magjik+film+shqiptar',NULL,'aktiv'),
 (103,'Busulla',2007,NULL,NULL,NULL,'Film shqiptar i vitit 2007. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Busulla+film+shqiptar',NULL,'aktiv'),
 (104,'Mao Ce Dun',2007,NULL,'Xhanfise Keko',NULL,'Dramë historike që sjell në qendër periudhën e miqësisë Shqipëri–Kinë në vitet ''70.',NULL,'https://www.youtube.com/results?search_query=Mao+Ce+Dun+film+shqiptar',NULL,'aktiv'),
 (105,'Koha e Kometës',2008,NULL,'Fatmir Koçi',NULL,'Film shqiptar i vitit 2008. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Koha+e+Komet%C3%ABs+film+shqiptar',NULL,'aktiv'),
 (106,'Ne dhe Lenini',2008,NULL,NULL,NULL,'Film shqiptar i vitit 2008. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Ne+dhe+Lenini+film+shqiptar',NULL,'aktiv'),
 (107,'Sekretet',2008,NULL,NULL,NULL,'Film shqiptar i vitit 2008. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Sekretet+film+shqiptar',NULL,'aktiv'),
 (108,'Shënjtorja',2008,NULL,NULL,NULL,'Film shqiptar i vitit 2008. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Sh%C3%ABnjtorja+film+shqiptar',NULL,'aktiv'),
 (109,'Të gjithë qajnë',2008,NULL,NULL,NULL,'Film shqiptar i vitit 2008. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=T%C3%AB+gjith%C3%AB+qajn%C3%AB+film+shqiptar',NULL,'aktiv'),
 (110,'Trishtimi i Zonjës Shnajder',2008,NULL,NULL,NULL,'Film shqiptar i vitit 2008. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Trishtimi+i+Zonj%C3%ABs+Shnajder+film+shqiptar',NULL,'aktiv'),
 (111,'Gjallë!',2009,NULL,NULL,NULL,'Film shqiptar i vitit 2009. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Gjall%C3%AB%21+film+shqiptar',NULL,'aktiv'),
 (112,'Kronikë provinciale',2009,NULL,NULL,NULL,'Film shqiptar i vitit 2009. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Kronik%C3%AB+provinciale+film+shqiptar',NULL,'aktiv'),
 (113,'Lindje Perëndim Lindje',2009,NULL,'Gjergj Xhuvani',NULL,'Një grup çiklistësh shqiptarë shkon në një garë ndërkombëtare dhe, në prag të rënies së regjimit, mendon të ikë drejt Perëndimit. Dramë me humor.',NULL,'https://www.youtube.com/results?search_query=Lindje+Per%C3%ABndim+Lindje+film+shqiptar',NULL,'aktiv'),
 (114,'Muaj Mjalti',2009,NULL,NULL,NULL,'Film shqiptar i vitit 2009. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Muaj+Mjalti+film+shqiptar',NULL,'aktiv'),
 (115,'Shqiptari',2010,NULL,'Johannes Naber',NULL,'Arbeni largohet nga fshati shqiptar për të shkuar në Gjermani dhe për të mbledhur paratë që i duhen për të martuar të dashurën e tij, Etlevën.',NULL,'https://www.youtube.com/results?search_query=Shqiptari+film+shqiptar',NULL,'aktiv'),
 (116,'Agon',2011,NULL,'Robert Budina',NULL,'Film shqiptar i vitit 2011. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Agon+film+shqiptar',NULL,'aktiv'),
 (117,'Amnistia',2011,NULL,'Bujar Alimani',NULL,'Dy njerëz që vizitojnë bashkëshortët e tyre në burg takohen dhe mes tyre lind një lidhje e papritur. Film i vlerësuar në festivale ndërkombëtare.',NULL,'https://www.youtube.com/results?search_query=Amnistia+film+shqiptar',NULL,'aktiv'),
 (118,'Ballkan Pazar',2011,NULL,'Edmond Budina',NULL,'Film shqiptar i vitit 2011. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Ballkan+Pazar+film+shqiptar',NULL,'aktiv'),
 (119,'Farmakon',2012,NULL,NULL,NULL,'Film shqiptar i vitit 2012. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Farmakon+film+shqiptar',NULL,'aktiv'),
 (120,'The Ship',2012,NULL,NULL,NULL,'Film shqiptar i vitit 2012. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=The+Ship+film+shqiptar',NULL,'aktiv'),
 (121,'Amsterdam Express',2013,NULL,NULL,NULL,'Film shqiptar i vitit 2013. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Amsterdam+Express+film+shqiptar',NULL,'aktiv'),
 (122,'Bota',2014,NULL,'Iris Elezi, Thomas Logoreci',NULL,'Dramë e qetë për jetën e disa njerëzve rreth një kafeneje buzë rrugës në Shqipërinë provinciale.',NULL,'https://www.youtube.com/results?search_query=Bota+film+shqiptar',NULL,'aktiv'),
 (123,'Chromium',2015,NULL,NULL,NULL,'Film shqiptar i vitit 2015. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Chromium+film+shqiptar',NULL,'aktiv'),
 (124,'Life Between the Waters',2017,NULL,NULL,NULL,'Film shqiptar i vitit 2017. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Life+Between+the+Waters+film+shqiptar',NULL,'aktiv'),
 (125,'The Forgotten Mountain',2018,NULL,NULL,NULL,'Film shqiptar i vitit 2018. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=The+Forgotten+Mountain+film+shqiptar',NULL,'aktiv'),
 (126,'Delegacioni',2018,NULL,NULL,NULL,'Film shqiptar i vitit 2018. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Delegacioni+film+shqiptar',NULL,'aktiv'),
 (127,'Encounter in the Air',2019,NULL,NULL,NULL,'Film shqiptar i vitit 2019. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Encounter+in+the+Air+film+shqiptar',NULL,'aktiv'),
 (128,'Open Door',2019,NULL,NULL,NULL,'Film shqiptar i vitit 2019. Përshkrimi i plotë i fabulës nuk është shtuar ende; mund ta plotësosh nga paneli i adminit (Ndrysho film).',NULL,'https://www.youtube.com/results?search_query=Open+Door+film+shqiptar',NULL,'aktiv'),
 (129,'Nosferatu',1922,NULL,'F. W. Murnau','Max Schreck','Klasiku i horrorit pa zë: kontu Orlok, vampiri që sjell tmerr dhe murtajë në qytetin e Wisborgut. Adaptim i lirë i Drakulës.',NULL,'https://www.youtube.com/results?search_query=Nosferatu+1922+full+movie',NULL,'aktiv'),
 (130,'Kabineti i Dr. Caligarit',1920,NULL,'Robert Wiene',NULL,'Një hipnotizues dhe sonambuli i tij përfshihen në vrasje misterioze. Film themelor i ekspresionizmit gjerman.',NULL,'https://www.youtube.com/results?search_query=Kabineti+i+Dr.+Caligarit+1920+full+movie',NULL,'aktiv'),
 (131,'Metropolis',1927,NULL,'Fritz Lang',NULL,'Në një qytet të së ardhmes, klasa e punëtorëve jeton nën tokë ndërsa elita jeton lart. Një nga filmat e parë madhorë të fantashkencës.',NULL,'https://www.youtube.com/results?search_query=Metropolis+1927+full+movie',NULL,'aktiv'),
 (132,'Udhëtim në Hënë',1902,NULL,'Georges Méliès',NULL,'Një grup shkencëtarësh niset me një predhë topi drejt Hënës. Një nga filmat më të vjetër dhe më të famshëm të fantashkencës.',NULL,'https://www.youtube.com/results?search_query=Udh%C3%ABtim+n%C3%AB+H%C3%ABn%C3%AB+1902+full+movie',NULL,'aktiv'),
 (133,'Grabitja e madhe e trenit',1903,NULL,'Edwin S. Porter',NULL,'Banditë sulmojnë një tren dhe policia i ndjek. Film i shkurtër pioner i kinemasë amerikane.',NULL,'https://www.youtube.com/results?search_query=Grabitja+e+madhe+e+trenit+1903+full+movie',NULL,'aktiv'),
 (134,'The General',1926,NULL,'Buster Keaton, Clyde Bruckman','Buster Keaton','Një makinist treni ndjek një lokomotivë të vjedhur gjatë Luftës Civile Amerikane. Komedi aksioni pa zë.',NULL,'https://www.youtube.com/results?search_query=The+General+1926+full+movie',NULL,'aktiv'),
 (135,'Sherlock Jr.',1924,NULL,'Buster Keaton','Buster Keaton','Një projektues kinemaje ëndërron se hyn brenda ekranit dhe bëhet detektiv i madh.',NULL,'https://www.youtube.com/results?search_query=Sherlock+Jr.+1924+full+movie',NULL,'aktiv'),
 (136,'The Kid',1921,NULL,'Charlie Chaplin','Charlie Chaplin, Jackie Coogan','Një endacak merr në kujdes një fëmijë të braktisur dhe e rrit me dashuri. Komedi dhe dramë e prekur.',NULL,'https://www.youtube.com/results?search_query=The+Kid+1921+full+movie',NULL,'aktiv'),
 (137,'The Gold Rush',1925,NULL,'Charlie Chaplin','Charlie Chaplin','Endacaku kërkon ar në Klondike dhe përballet me të ftohtin, urinë dhe dashurinë. Përfshin skenën e famshme të këpucëve.',NULL,'https://www.youtube.com/results?search_query=The+Gold+Rush+1925+full+movie',NULL,'aktiv'),
 (138,'The Circus',1928,NULL,'Charlie Chaplin','Charlie Chaplin','Endacaku bëhet pa dashje yll i një cirku dhe ndërlikohet me të bijën e pronarit.',NULL,'https://www.youtube.com/results?search_query=The+Circus+1928+full+movie',NULL,'aktiv'),
 (139,'Safety Last!',1923,NULL,'Fred C. Newmeyer, Sam Taylor','Harold Lloyd','Një djalë provincial përpiqet të bëhet i pasur në qytetin e madh dhe përfundon duke u ngjitur në një ndërtesë. Skena e orës është ikonë e kinemasë.',NULL,'https://www.youtube.com/results?search_query=Safety+Last%21+1923+full+movie',NULL,'aktiv'),
 (140,'The Phantom of the Opera',1925,NULL,'Rupert Julian','Lon Chaney','Një fantazmë e shfigurar jeton nën Operën e Parisit dhe obsesionohet me një këngëtare të re.',NULL,'https://www.youtube.com/results?search_query=The+Phantom+of+the+Opera+1925+full+movie',NULL,'aktiv'),
 (141,'Kryqëzori Potëmkin',1925,NULL,'Sergei Eisenstein',NULL,'Kryengritja e marinarëve në anijen Potëmkin gjatë revolucionit rus të vitit 1905. Skena e shkallëve të Odesës është e famshme.',NULL,'https://www.youtube.com/results?search_query=Kryq%C3%ABzori+Pot%C3%ABmkin+1925+full+movie',NULL,'aktiv'),
 (142,'Dr. Jekyll and Mr. Hyde',1920,NULL,'John S. Robertson','John Barrymore','Një mjek eksperimenton me një përzierje që nxjerr në sipërfaqe anën e tij të errët.',NULL,'https://www.youtube.com/results?search_query=Dr.+Jekyll+and+Mr.+Hyde+1920+full+movie',NULL,'aktiv'),
 (143,'Night of the Living Dead',1968,NULL,'George A. Romero',NULL,'Një grup njerëzish mbyllet në një shtëpi fshati ndërsa të vdekurit kthehen për t''i sulmuar. Bazë e filmave moderne me zombie.',NULL,'https://www.youtube.com/results?search_query=Night+of+the+Living+Dead+1968+full+movie',NULL,'aktiv'),
 (144,'Plan 9 from Outer Space',1959,NULL,'Ed Wood',NULL,'Alienë ringjallin të vdekurit për të ndaluar njerëzimin. Shpesh quhet ndër filmat më të këqij, por është kult.',NULL,'https://www.youtube.com/results?search_query=Plan+9+from+Outer+Space+1959+full+movie',NULL,'aktiv'),
 (145,'Carnival of Souls',1962,NULL,'Herk Harvey',NULL,'Një grua mbijeton nga një aksident, por vizionet e një karnavali të çuditshëm e ndjekin kudo.',NULL,'https://www.youtube.com/results?search_query=Carnival+of+Souls+1962+full+movie',NULL,'aktiv'),
 (146,'Charade',1963,NULL,'Stanley Donen','Cary Grant, Audrey Hepburn','Pas vdekjes së burrit, një grua ndiqet nga njerëz që duan paratë e fshehura. Thriller romantik me humor, në Paris.',NULL,'https://www.youtube.com/results?search_query=Charade+1963+full+movie',NULL,'aktiv'),
 (147,'His Girl Friday',1940,NULL,'Howard Hawks','Cary Grant, Rosalind Russell','Një redaktor gazete përpiqet të rikthejë ish-gruan, gazetare e shkëlqyer, në momentin e një historie të madhe.',NULL,'https://www.youtube.com/results?search_query=His+Girl+Friday+1940+full+movie',NULL,'aktiv'),
 (148,'The Little Shop of Horrors',1960,NULL,'Roger Corman','Jonathan Haze, Jack Nicholson','Një punonjës lulishteje rrit një bimë që ushqehet me gjak njeriu. Komedi horror me buxhet të vogël.',NULL,'https://www.youtube.com/results?search_query=The+Little+Shop+of+Horrors+1960+full+movie',NULL,'aktiv'),
 (149,'House on Haunted Hill',1959,NULL,'William Castle','Vincent Price','Një milioner fton disa të ftuar të kalojnë një natë në një shtëpi të frikshme, me çmim 10 mijë dollarë.',NULL,'https://www.youtube.com/results?search_query=House+on+Haunted+Hill+1959+full+movie',NULL,'aktiv'),
 (150,'The Last Man on Earth',1964,NULL,'Ubaldo Ragona, Sidney Salkow','Vincent Price','I vetmi i mbijetuar i një epidemie që i kthen njerëzit në krijesa nate, i ndjekur çdo natë nga ato.',NULL,'https://www.youtube.com/results?search_query=The+Last+Man+on+Earth+1964+full+movie',NULL,'aktiv'),
 (151,'Detour',1945,NULL,'Edgar G. Ulmer',NULL,'Një pianist që udhëton drejt Hollivudit përfshihet në një rrjet vdekjesh dhe vendimesh fatale. Film noir me buxhet të vogël.',NULL,'https://www.youtube.com/results?search_query=Detour+1945+full+movie',NULL,'aktiv'),
 (152,'D.O.A.',1950,NULL,'Rudolph Maté','Edmond O’Brien','Një burrë shkon në polici dhe thotë se është helmuar dhe ka pak ditë jetë, ndërsa kërkon vrasësin e vet.',NULL,'https://www.youtube.com/results?search_query=D.O.A.+1950+full+movie',NULL,'aktiv'),
 (153,'The Brain That Wouldn''t Die',1962,NULL,'Joseph Green',NULL,'Një kirurg mban gjallë kokën e së dashurës pas një aksidenti dhe kërkon trup për ta ndërtuar.',NULL,'https://www.youtube.com/results?search_query=The+Brain+That+Wouldn%27t+Die+1962+full+movie',NULL,'aktiv'),
 (154,'Santa Claus Conquers the Martians',1964,NULL,'Nicholas Webster',NULL,'Marsianët rrëmbejnë Babagjyshin e Vitit të Ri për t''u sjellë gëzim fëmijëve të tyre. Film kult për Vitin e Ri.',NULL,'https://www.youtube.com/results?search_query=Santa+Claus+Conquers+the+Martians+1964+full+movie',NULL,'aktiv'),
 (155,'Reefer Madness',1936,NULL,'Louis Gasnier',NULL,'Film propagandistik amerikan mbi rreziqet e drogës, sot i parë si klasik kult.',NULL,'https://www.youtube.com/results?search_query=Reefer+Madness+1936+full+movie',NULL,'aktiv'),
 (156,'Häxan',1922,NULL,'Benjamin Christensen',NULL,'Dokumentar-dramë pa zë mbi magjinë, hereziet dhe gjuetinë e shtrigave nga mesjeta deri te psikiatria moderne.',NULL,'https://www.youtube.com/results?search_query=H%C3%A4xan+1922+full+movie',NULL,'aktiv'),
 (157,'Faust',1926,NULL,'F. W. Murnau','Emil Jannings','Një demon i bën një pazar plakut Faust, që fiton rininë në këmbim të shpirtit.',NULL,'https://www.youtube.com/results?search_query=Faust+1926+full+movie',NULL,'aktiv'),
 (158,'The Lost World',1925,NULL,'Harry O. Hoyt',NULL,'Një ekspeditë gjen një pllajë të izoluar ku jetojnë dinosaurë. Bazuar në romanin e Arthur Conan Doyle.',NULL,'https://www.youtube.com/results?search_query=The+Lost+World+1925+full+movie',NULL,'aktiv'),
 (159,'Pandora''s Box',1929,NULL,'G. W. Pabst','Louise Brooks','Ngritja dhe rënia e Lulus, një vajze të lirë dhe tërheqëse që joshë burra të fuqishëm.',NULL,'https://www.youtube.com/results?search_query=Pandora%27s+Box+1929+full+movie',NULL,'aktiv'),
 (160,'Pasioni i Zhan d''Arkut',1928,NULL,'Carl Theodor Dreyer','Maria Falconetti','Gjyqi dhe dënimi i Zhan d''Arkut, i treguar me plane të afërta emocionuese. Ndër filmat më të vlerësuar pa zë.',NULL,'https://www.youtube.com/results?search_query=Pasioni+i+Zhan+d%27Arkut+1928+full+movie',NULL,'aktiv'),
 (161,'Steamboat Bill, Jr.',1928,NULL,'Charles Reisner','Buster Keaton','Një djalë i hollë i vjen babait kapiten të një anijeje lumore dhe përpiqet të fitojë respektin e tij.',NULL,'https://www.youtube.com/results?search_query=Steamboat+Bill%2C+Jr.+1928+full+movie',NULL,'aktiv'),
 (162,'Our Hospitality',1923,NULL,'Buster Keaton, John G. Blystone','Buster Keaton','Një i ri bie në mes të një gjaku të vjetër familjar në Jug të Amerikës dhe duhet të mbijetojë si mysafir.',NULL,'https://www.youtube.com/results?search_query=Our+Hospitality+1923+full+movie',NULL,'aktiv'),
 (163,'The Navigator',1924,NULL,'Buster Keaton, Donald Crisp','Buster Keaton','Dy të pasur mbeten të vetëm në një anije të madhe pa ekuipazh dhe duhet të mësojnë të mbijetojnë.',NULL,'https://www.youtube.com/results?search_query=The+Navigator+1924+full+movie',NULL,'aktiv'),
 (164,'Seven Chances',1925,NULL,'Buster Keaton','Buster Keaton','Një burrë mund të trashëgojë një pasuri vetëm nëse martohet brenda një dite. Ndjekja përfundimtare me shkëmbinj është e famshme.',NULL,'https://www.youtube.com/results?search_query=Seven+Chances+1925+full+movie',NULL,'aktiv'),
 (165,'The Freshman',1925,NULL,'Fred C. Newmeyer, Sam Taylor','Harold Lloyd','Një student i ri në universitet përpiqet të bëhet i popullarizuar dhe bëhet lojtar futbolli.',NULL,'https://www.youtube.com/results?search_query=The+Freshman+1925+full+movie',NULL,'aktiv'),
 (166,'Njeriu me kamerë filmi',1929,NULL,'Dziga Vertov',NULL,'Eksperiment dokumentar pa zë mbi jetën urbane në disa qytete sovjetike, me teknika novatore të montazhit.',NULL,'https://www.youtube.com/results?search_query=Njeriu+me+kamer%C3%AB+filmi+1929+full+movie',NULL,'aktiv'),
 (167,'Nanook of the North',1922,NULL,'Robert Flaherty',NULL,'Një nga dokumentarët e parë: jeta e familjes Inuit në Arktik.',NULL,'https://www.youtube.com/results?search_query=Nanook+of+the+North+1922+full+movie',NULL,'aktiv'),
 (168,'The Thief of Bagdad',1924,NULL,'Raoul Walsh','Douglas Fairbanks','Një vjedhës i zgjuar kërkon zemrën e një princeshe dhe përballet me magji e prova të rrezikshme.',NULL,'https://www.youtube.com/results?search_query=The+Thief+of+Bagdad+1924+full+movie',NULL,'aktiv'),
 (169,'Robin Hood',1922,NULL,'Allan Dwan','Douglas Fairbanks','Versioni mut i legjendës së Robin Hudit, me skena aksioni dhe skenografi të mëdha.',NULL,'https://www.youtube.com/results?search_query=Robin+Hood+1922+full+movie',NULL,'aktiv'),
 (170,'The Mark of Zorro',1920,NULL,'Fred Niblo','Douglas Fairbanks','Një aristokrat i pavëmendshëm bëhet Zorro i maskuar për të luftuar padrejtësinë në Kaliforni.',NULL,'https://www.youtube.com/results?search_query=The+Mark+of+Zorro+1920+full+movie',NULL,'aktiv'),
 (171,'Big Buck Bunny',2008,NULL,'Sacha Goedegebure',NULL,'Një lepur i madh dhe i qetë mërzitet nga tre brejtës dhe i kthen shakatë. Animacion i shkurtër nga Blender Foundation, licencë Creative Commons.',NULL,'https://www.youtube.com/results?search_query=Big+Buck+Bunny+2008+full+movie',NULL,'aktiv'),
 (172,'Sintel',2010,NULL,'Colin Levy',NULL,'Një vajzë kërkon dragoin e saj të vogël, të cilin e ka humbur. Animacion i shkurtër nga Blender, me licencë të hapur.',NULL,'https://www.youtube.com/results?search_query=Sintel+2010+full+movie',NULL,'aktiv'),
 (173,'Elephants Dream',2006,NULL,'Bassam Kurdali',NULL,'Dy burra eksplorojnë një botë të çuditshme makinerish. Filmi i parë me licencë të hapur i Blender.',NULL,'https://www.youtube.com/results?search_query=Elephants+Dream+2006+full+movie',NULL,'aktiv'),
 (174,'Tears of Steel',2012,NULL,'Ian Hubert',NULL,'Luftëtarë dhe shkencëtarë përpiqen të shpëtojnë botën nga robotë në Amsterdam. Film i shkurtër me efekte speciale, nga Blender.',NULL,'https://www.youtube.com/results?search_query=Tears+of+Steel+2012+full+movie',NULL,'aktiv'),
 (175,'Cosmos Laundromat',2015,NULL,'Mathieu Auvray',NULL,'Një dele e dëshpëruar takon një shitës të çuditshëm që i ofron jetë të shumëfishta. Film i shkurtër Blender.',NULL,'https://www.youtube.com/results?search_query=Cosmos+Laundromat+2015+full+movie',NULL,'aktiv'),
 (176,'Spring',2019,NULL,'Andy Goralczyk',NULL,'Një çobane e re dhe qeni i saj përballen me frymat e pyllit gjatë ciklit të stinëve. Animacion i shkurtër Blender.',NULL,'https://www.youtube.com/results?search_query=Spring+2019+full+movie',NULL,'aktiv');

INSERT INTO movie_genres (movie_id, genre_id) VALUES
 (1,7),(1,12),(1,3),(2,3),(3,3),(4,3),(5,3),(6,3),(7,3),(8,3),(9,3),(9,12),(10,3),(11,3),(12,3),(12,12),(13,3),(14,3),(15,12),(15,1),(16,3),(17,3),(18,1),(18,12),(19,3),(20,12),(21,3),(22,3),(23,3),(24,12),(25,3),(25,12),(26,3),(27,3),(28,3),(29,3),(30,12),(31,3),(32,3),(33,3),(34,12),(34,1),(35,3),(36,3),(37,11),(37,3),(38,3),(39,11),(39,12),(39,13),(40,3),(41,12),(42,3),(43,3),(44,3),(45,3),(46,7),(46,3),(47,3),(48,3),(49,12),(50,3),(51,3),(52,12),(52,11),(53,3),(54,12),(55,3),(56,3),(57,3),(58,3),(59,3),(60,3),(61,3),(62,3),(63,3),(64,3),(65,3),(66,3),(67,3),(68,3),(69,3),(70,3),(71,3),(72,3),(73,3),(73,7),(74,3),(75,3),(76,3),(77,3),(78,3),(79,3),(80,3),(81,3),(82,3),(83,3),(84,3),(85,3),(85,2),(86,3),(87,3),(88,3),(89,3),(90,3),(90,2),(91,3),(92,3),(93,3),(94,3),(95,3),(96,3),(97,3),(98,3),(99,3),(100,3),(101,3),(102,3),(103,3),(104,3),(104,7),(105,3),(106,3),(107,3),(108,3),(109,3),(110,3),(111,3),(112,3),(113,3),(113,2),(114,3),(114,8),(115,3),(116,3),(117,3),(117,8),(118,3),(119,3),(120,3),(121,3),(122,3),(123,3),(124,3),(125,3),(126,3),(127,3),(128,3),(129,6),(130,6),(130,5),(131,4),(131,3),(132,4),(132,13),(133,1),(133,13),(134,2),(134,13),(135,2),(136,2),(136,3),(137,2),(137,13),(138,2),(139,2),(140,6),(140,3),(141,3),(141,7),(142,6),(143,6),(144,4),(144,6),(145,6),(145,5),(146,5),(146,2),(146,8),(147,2),(147,8),(148,2),(148,6),(149,6),(149,5),(150,6),(150,4),(151,5),(151,14),(152,5),(152,14),(153,6),(153,4),(154,4),(154,2),(154,11),(155,3),(156,6),(156,10),(157,6),(157,3),(158,4),(158,13),(159,3),(159,8),(160,3),(160,7),(161,2),(162,2),(163,2),(163,13),(164,2),(164,8),(165,2),(166,10),(167,10),(168,13),(168,1),(169,1),(169,13),(170,1),(170,13),(171,9),(171,2),(171,11),(172,9),(172,13),(173,9),(173,4),(174,4),(174,1),(175,9),(175,13),(176,9),(176,13);

INSERT INTO movie_ai_tags (movie_id, tag_id) VALUES
 (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(2,1),(2,2),(2,3),(3,1),(3,2),(3,3),(3,8),(4,1),(4,2),(4,3),(5,1),(5,2),(5,3),(6,1),(6,2),(6,3),(7,1),(7,2),(7,3),(8,1),(8,2),(8,3),(9,1),(9,2),(9,3),(9,4),(10,1),(10,2),(10,3),(11,1),(11,2),(11,3),(12,1),(12,2),(12,3),(12,4),(13,1),(13,2),(13,3),(14,1),(14,2),(14,3),(15,1),(15,2),(15,3),(15,4),(16,1),(16,2),(16,3),(17,1),(17,2),(17,3),(18,1),(18,2),(18,3),(18,4),(19,1),(19,2),(19,3),(20,1),(20,2),(20,3),(20,4),(21,1),(21,2),(21,3),(22,1),(22,2),(22,3),(23,1),(23,2),(23,3),(24,1),(24,2),(24,3),(24,4),(25,1),(25,2),(25,3),(25,4),(26,1),(26,2),(26,3),(27,1),(27,2),(27,3),(28,1),(28,2),(28,3),(29,1),(29,2),(29,3),(30,1),(30,2),(30,3),(30,4),(31,1),(31,2),(31,3),(32,1),(32,2),(32,3),(33,1),(33,2),(33,3),(34,1),(34,2),(34,3),(34,4),(35,1),(35,2),(35,3),(36,1),(36,2),(36,3),(37,1),(37,2),(37,3),(37,9),(38,1),(38,2),(38,3),(39,1),(39,2),(39,3),(39,4),(39,9),(39,10),(39,11),(40,1),(40,2),(40,3),(41,1),(41,2),(41,3),(41,4),(42,1),(42,2),(42,3),(43,1),(43,2),(43,3),(44,1),(44,2),(44,3),(45,1),(45,2),(45,3),(46,1),(46,2),(46,3),(46,5),(46,12),(46,13),(47,1),(47,2),(47,3),(48,1),(48,2),(48,3),(49,1),(49,2),(49,3),(49,4),(50,1),(50,2),(50,3),(51,1),(51,2),(51,3),(52,1),(52,2),(52,3),(52,4),(53,1),(53,2),(53,3),(54,1),(54,2),(54,3),(54,4),(55,1),(55,2),(55,3),(56,1),(56,2),(56,3),(57,1),(57,2),(57,3),(58,1),(58,2),(58,3),(59,1),(59,2),(59,3),(60,1),(60,2),(60,3),(61,1),(61,2),(61,3),(62,1),(62,2),(62,3),(63,1),(63,2),(63,3),(64,1),(64,2),(64,3),(65,1),(65,2),(65,3),(66,1),(66,2),(66,3),(67,1),(67,2),(67,3),(68,1),(68,2),(68,3),(69,1),(69,2),(69,3),(70,1),(70,2),(70,3),(71,1),(71,2),(71,3),(72,1),(72,2),(72,3),(73,1),(73,14),(73,15),(73,7),(73,16),(74,1),(75,1),(76,1),(77,1),(78,1),(79,1),(80,1),(81,1),(82,1),(83,1),(84,1),(85,1),(85,17),(85,18),(85,19),(86,1),(87,1),(88,1),(89,1),(90,1),(90,20),(90,21),(91,1),(91,17),(91,22),(92,1),(93,1),(94,1),(95,1),(96,1),(97,1),(98,1),(99,1),(100,1),(101,1),(102,1),(103,1),(104,1),(104,20),(104,23),(105,1),(106,1),(107,1),(108,1),(109,1),(110,1),(111,1),(112,1),(113,1),(113,24),(113,17),(113,25),(114,1),(115,1),(115,26),(115,27),(115,28),(116,1),(117,1),(117,29),(117,27),(117,30),(118,1),(119,1),(120,1),(121,1),(122,1),(122,31),(122,32),(123,1),(124,1),(125,1),(126,1),(127,1),(128,1),(129,33),(129,34),(129,35),(129,36),(129,37),(129,38),(129,39),(129,40),(130,33),(130,34),(130,35),(130,36),(130,37),(130,38),(130,41),(130,42),(131,33),(131,34),(131,35),(131,36),(131,37),(131,38),(131,43),(131,44),(131,45),(132,33),(132,34),(132,35),(132,36),(132,37),(132,38),(132,46),(132,47),(132,48),(133,33),(133,34),(133,35),(133,36),(133,37),(133,38),(133,49),(133,50),(134,33),(134,34),(134,35),(134,36),(134,37),(134,38),(134,51),(134,52),(134,53),(135,33),(135,34),(135,35),(135,36),(135,37),(135,38),(135,54),(135,52),(136,33),(136,34),(136,35),(136,36),(136,37),(136,38),(136,55),(136,56),(137,33),(137,34),(137,35),(137,36),(137,37),(137,38),(137,56),(137,57),(137,11),(138,33),(138,34),(138,35),(138,36),(138,37),(138,38),(138,56),(138,58),(139,33),(139,34),(139,35),(139,36),(139,37),(139,38),(139,52),(139,59),(140,33),(140,34),(140,35),(140,36),(140,37),(140,38),(140,60),(140,61),(141,33),(141,34),(141,35),(141,36),(141,37),(141,38),(141,62),(141,5),(142,33),(142,34),(142,35),(142,36),(142,37),(142,38),(142,63),(142,40),(143,33),(143,34),(143,35),(143,64),(143,40),(143,37),(144,33),(144,34),(144,35),(144,65),(144,66),(145,33),(145,34),(145,35),(145,41),(145,40),(145,37),(146,33),(146,34),(146,35),(146,41),(146,67),(146,68),(147,33),(147,34),(147,35),(147,69),(147,70),(147,38),(148,33),(148,34),(148,35),(148,71),(148,19),(149,33),(149,34),(149,35),(149,72),(149,41),(150,33),(150,34),(150,35),(150,73),(150,39),(151,33),(151,34),(151,35),(151,74),(151,75),(152,33),(152,34),(152,35),(152,74),(152,75),(152,41),(153,33),(153,34),(153,35),(153,66),(153,76),(154,33),(154,34),(154,35),(154,77),(154,66),(154,65),(155,33),(155,34),(155,35),(155,78),(155,66),(156,33),(156,34),(156,35),(156,36),(156,37),(156,38),(156,79),(156,7),(157,33),(157,34),(157,35),(157,36),(157,37),(157,38),(157,80),(157,14),(158,33),(158,34),(158,35),(158,36),(158,37),(158,38),(158,81),(158,11),(159,33),(159,34),(159,35),(159,36),(159,37),(159,38),(159,82),(160,33),(160,34),(160,35),(160,36),(160,37),(160,38),(160,5),(160,83),(161,33),(161,34),(161,35),(161,36),(161,37),(161,38),(161,52),(161,84),(162,33),(162,34),(162,35),(162,36),(162,37),(162,38),(162,52),(162,85),(163,33),(163,34),(163,35),(163,36),(163,37),(163,38),(163,86),(163,52),(164,33),(164,34),(164,35),(164,36),(164,37),(164,38),(164,87),(164,52),(165,33),(165,34),(165,35),(165,36),(165,37),(165,38),(165,88),(165,52),(166,33),(166,34),(166,35),(166,36),(166,37),(166,38),(166,89),(166,90),(167,33),(167,34),(167,35),(167,36),(167,37),(167,38),(167,91),(167,92),(168,33),(168,34),(168,35),(168,36),(168,37),(168,38),(168,11),(168,93),(169,33),(169,34),(169,35),(169,36),(169,37),(169,38),(169,14),(169,53),(170,33),(170,34),(170,35),(170,36),(170,37),(170,38),(170,94),(170,53),(171,33),(171,34),(171,95),(171,96),(171,97),(171,9),(172,33),(172,34),(172,95),(172,96),(172,97),(172,98),(172,11),(173,33),(173,34),(173,95),(173,96),(173,97),(173,99),(174,33),(174,34),(174,95),(174,96),(174,97),(174,44),(174,43),(175,33),(175,34),(175,95),(175,96),(175,97),(175,99),(176,33),(176,34),(176,95),(176,96),(176,97),(176,100),(176,101);
