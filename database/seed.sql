SET NAMES utf8mb4;
-- Startdata uit Bronmateriaal_en_info.pdf (HUA). Gegenereerd; daarna bewerken via het CMS.
-- LET OP: de videoduur is nog onbekend. Tijden zijn verdeeld over 180 s langs de route;
--          zet ze goed in het CMS met 'Gebruik huidige tijd' (en de route via CMS > Route).
-- Coördinaten: OpenStreetMap (bruggen exact, tussenliggende punten geschat).
-- Beelden: database/seed-images/ -> kopieer naar src/public/uploads/ (zie README).
USE oudegracht;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE images; TRUNCATE locations; TRUNCATE route_points; TRUNCATE settings; TRUNCATE sounds;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO locations (id, code, type, title_nl, title_en, body_nl, body_en, start_time, end_time, lat, lng, sort_order, is_published) VALUES
(1, '1', 'brug', 'De Gaardbrug', 'The Gaardbrug', 'Tussen de Gaardbrug en de Bezembrug ligt een bijzonder stuk van de Utrechtse Oudegracht. Je vindt er historische bruggen, oude handelshuizen, werfkelders en sporen van het middeleeuwse handelsleven.

De Gaardbrug is een van de bruggen over de Utrechtse Oudegracht en ontleent haar naam aan de vroegere bisschoppelijke tuin, die ook wel de ‘gaard’ werd genoemd. Vanaf de brug is er zicht op de Oudegracht en de Domtoren, dit maakt het een populaire plek om foto’s te maken.', 'Between the Gaardbrug and the Bezembrug lies a special stretch of Utrecht’s Oudegracht. You will find historic bridges, old merchant houses, wharf cellars and traces of medieval trade.

The Gaardbrug is one of the bridges over the Oudegracht. It is named after the former garden of the bishop, which was also called the ‘gaard’. From the bridge you can see the Oudegracht and the Dom Tower, which makes it a popular place to take photos.', 0.00, 24.60, 52.089199, 5.121168, 10, 1),
(2, '1a', 'locatie', 'De middeleeuwse werven en werfkelders', 'The medieval wharves and wharf cellars', 'Langs de gracht zie je de bijzondere combinatie van een hoger gelegen straat en een lager gelegen werf aan het water. Handelaren gebruikten de werfkelders om goederen op te slaan en rechtstreeks vanaf schepen aan te voeren. Zo groeide de Oudegracht uit tot een belangrijke handelsroute door de stad.', 'Along the canal you see the special combination of a higher street and a lower wharf by the water. Merchants used the wharf cellars to store goods and to unload them straight from the ships. This is how the Oudegracht grew into an important trade route through the city.', 24.60, 34.80, 52.089420, 5.121080, 20, 1),
(3, '1b', 'locatie', 'Café De Postillon', 'Café De Postillon', 'Café De Postillon zat in het pand Lijnmarkt 50, vlak bij de Gaardbrug.', 'Café De Postillon was located at Lijnmarkt 50, close to the Gaardbrug.', 34.80, 52.20, 52.089560, 5.120990, 30, 1),
(4, '1c', 'locatie', 'Lijnmarkt en Lichte Gaard', 'Lijnmarkt and Lichte Gaard', 'Aan de ene kant van de gracht zie je de achtergevels van de huizen aan de Lijnmarkt, aan de andere kant de Lichte Gaard. Op de achtergrond ligt de Maartensbrug.', 'On one side of the canal you see the backs of the houses on the Lijnmarkt, on the other side the Lichte Gaard. The Maartensbrug is in the background.', 52.20, 95.40, 52.089800, 5.120780, 40, 1),
(5, '2', 'brug', 'Maartensbrug', 'Maartensbrug', 'De Maartensbrug is de oudste brug over de Utrechtse Oudegracht. De brug werd oorspronkelijk de Borchbrug genoemd, omdat hij toegang gaf tot de bisschoppelijke burcht op de plek van het huidige Domplein. De eerste stenen brug werd in 1404 gebouwd en in 1906 verbreed om ruimte te maken voor het toenemende verkeer en de paardentram. De huidige naam verwijst naar Sint-Maarten, de beschermheilige van Utrecht.', 'The Maartensbrug is the oldest bridge over the Oudegracht. It was originally called the Borchbrug, because it led to the bishop’s castle where the Domplein is today. The first stone bridge was built in 1404 and widened in 1906 to make room for more traffic and the horse-drawn tram. Its current name refers to Saint Martin, the patron saint of Utrecht.', 95.40, 121.80, 52.090401, 5.120379, 50, 1),
(6, '2a', 'locatie', 'Vismarkt', 'Vismarkt (fish market)', 'De Vismarkt is de oudste markt van Utrecht. Al eeuwenlang wordt op het gedeelte van de Oudegracht tussen de Stadhuisbrug en de Maartensbrug vis verhandeld. Dit deel van de gracht ontleent zijn naam dan ook aan de markt.', 'The Vismarkt is the oldest market in Utrecht. For centuries, fish has been traded on the part of the Oudegracht between the Stadhuisbrug and the Maartensbrug. That is how this part of the canal got its name.', 121.80, 145.20, 52.090800, 5.120250, 60, 1),
(7, '3', 'brug', 'Kalisbrug', 'Kalisbrug', 'De Kalisbrug, ook wel Visbrug genoemd, vormde een belangrijk onderdeel van de Vismarkt en diende als visafslag. Wanneer er voldoende vis was aangevoerd, kondigde de stadsomroeper de verkoop aan. De vis werd vers gehouden in viskaren die in de gracht hingen en verkocht vanaf visbanken op de brug. De traditionele vismarkt verdween aan het begin van de 20e eeuw, maar in de winkels aan de Vismarkt bleven nog lange tijd visverkopers actief. De laatste traditionele viswinkel sloot in 1970.', 'The Kalisbrug, also called the Visbrug (fish bridge), was an important part of the fish market and served as the fish auction. When enough fish had arrived, the town crier announced the sale. The fish was kept fresh in fish crates hanging in the canal and sold from fish stalls on the bridge. The traditional fish market disappeared at the start of the 20th century, but fishmongers kept working in the shops on the Vismarkt for a long time. The last traditional fish shop closed in 1970.', 145.20, 160.00, 52.091150, 5.120130, 70, 1),
(8, '5', 'brug', 'De Stadhuisbrug en het stadhuis', 'The Stadhuisbrug and the city hall', 'De Stadhuisbrug dankt haar naam aan het Utrechtse stadhuis dat direct aan de brug ligt. Op deze plek zetelde het stadsbestuur al vanaf de 14e eeuw. De brug ontstond in de 16e eeuw, toen twee bestaande bruggen, de Broodbrug en de Huidenbrug, met elkaar werden verbonden en overkluisd. Het plein dat hierdoor ontstond, werd gebruikt voor openbare afkondigingen van besluiten van het stadsbestuur en kreeg later de naam Stadhuisbrug.', 'The Stadhuisbrug is named after Utrecht’s city hall, which stands right next to the bridge. The city council has met here since the 14th century. The bridge was created in the 16th century, when two existing bridges, the Broodbrug and the Huidenbrug, were joined and covered over. The square this created was used to publicly announce decisions of the city council and was later named the Stadhuisbrug.', 160.00, 180.00, 52.091552, 5.119702, 80, 1);

INSERT INTO images (location_id, file_path, archive_url, alt_nl, alt_en, caption_nl, caption_en, sort_order) VALUES
(1, 'hua-1-1.jpg', 'https://hetutrechtsarchief.nl/beeld/E154E77CBAE1BBADE0538F04000A554F', 'De Oudegracht vanaf de Gaardbrug, links de achtergevels aan de Lijnmarkt en rechts de Donkere Gaard', 'The Oudegracht seen from the Gaardbrug, with the Lijnmarkt on the left and the Donkere Gaard on the right', 'Het Utrechts Archief · Het Utrechts Archief, cat.nr. 903109', 'Het Utrechts Archief · Het Utrechts Archief, cat. no. 903109', 1),
(1, 'hua-1-2.jpg', 'https://hetutrechtsarchief.nl/beeld/0B35692A2EFE5C49924AB82E3B6FEA43', 'Doorkijk onder de boog van de Gaardbrug, met op de achtergrond de Maartensbrug', 'View under the arch of the Gaardbrug, with the Maartensbrug in the background', 'C. Stevens · Het Utrechts Archief, cat.nr. 22122', 'C. Stevens · Het Utrechts Archief, cat. no. 22122', 2),
(2, 'hua-1a-1.jpg', 'https://hetutrechtsarchief.nl/beeld/17304FEB14DD50B580B52031DBDAE08C', 'Werfkelder bij Oudegracht 190, links een deel van de Gaardbrug', 'Wharf cellar near Oudegracht 190, with part of the Gaardbrug on the left', 'Gemeentearchief Utrecht · Het Utrechts Archief, cat.nr. 67316', 'Gemeentearchief Utrecht · Het Utrechts Archief, cat. no. 67316', 1),
(3, 'hua-1b-1.jpg', 'https://hetutrechtsarchief.nl/beeld/FF48325FF02695B5E0538F04000A4889', 'Voorgevel van Café de Postillon, Lijnmarkt 50, bij de Gaardbrug', 'Front of Café de Postillon, Lijnmarkt 50, near the Gaardbrug', 'D.C. Goosen · Het Utrechts Archief, cat.nr. 906087', 'D.C. Goosen · Het Utrechts Archief, cat. no. 906087', 1),
(4, 'hua-1c-1.jpg', 'https://hetutrechtsarchief.nl/beeld/B92A187339A5B6C3E0534701000ABA07', 'De Oudegracht vanaf de Gaardbrug met de Lijnmarkt, de Donkere Gaard en de Maartensbrug', 'The Oudegracht from the Gaardbrug with the Lijnmarkt, the Donkere Gaard and the Maartensbrug', 'Euro Color Cards · Het Utrechts Archief, cat.nr. 852287', 'Euro Color Cards · Het Utrechts Archief, cat. no. 852287', 1),
(4, 'hua-1c-2.jpg', 'https://hetutrechtsarchief.nl/beeld/74208D558E535B50BA7C6690258D82BD', 'De Oudegracht met de Maartensbrug, links de Lijnmarkt en rechts Donkere Gaard 1-13', 'The Oudegracht with the Maartensbrug, the Lijnmarkt on the left and Donkere Gaard 1-13 on the right', 'Het Utrechts Archief · Het Utrechts Archief, cat.nr. 1587', 'Het Utrechts Archief · Het Utrechts Archief, cat. no. 1587', 2),
(4, 'hua-1c-3.jpg', 'https://hetutrechtsarchief.nl/beeld/FCC5D27D5122834BE0538F04000A363D', 'Grote ijspegels aan de afvoeren onder de Lichte Gaard', 'Large icicles on the drains under the Lichte Gaard', 'D.C. Goosen · Het Utrechts Archief, cat.nr. 905747', 'D.C. Goosen · Het Utrechts Archief, cat. no. 905747', 3),
(4, 'hua-1c-4.jpg', 'https://hetutrechtsarchief.nl/beeld/914585185317B66CE0534701000A4FFB', 'De Oudegracht met rechts de Lichte Gaard en in het midden de Maartensbrug', 'The Oudegracht with the Lichte Gaard on the right and the Maartensbrug in the middle', 'Fotodienst GAU · Het Utrechts Archief, cat.nr. 835793', 'Fotodienst GAU · Het Utrechts Archief, cat. no. 835793', 4),
(4, 'hua-1c-5.jpg', 'https://hetutrechtsarchief.nl/beeld/E7B5AE826B105025BA2D34396DA909A1', 'Voorgevels aan de Lichte Gaard met de Maartensbrug en de Vismarkt', 'Houses on the Lichte Gaard with the Maartensbrug and the Vismarkt', 'H. Kruythof · Het Utrechts Archief, cat.nr. 22275', 'H. Kruythof · Het Utrechts Archief, cat. no. 22275', 5),
(5, 'hua-2-1.jpg', 'https://hetutrechtsarchief.nl/beeld/C744769E072555D49E2E03E92DBCB604', 'De Maartensbrug vanaf de Gaardbrug, op de achtergrond het stadhuis', 'The Maartensbrug from the Gaardbrug, with the city hall in the background', 'Fotodienst GAU · Het Utrechts Archief, cat.nr. 822378', 'Fotodienst GAU · Het Utrechts Archief, cat. no. 822378', 1),
(5, 'hua-2-2.jpg', 'https://hetutrechtsarchief.nl/beeld/62665B8EA2525EC3A01EDA19075CF809', 'De Maartensbrug vanaf de werf onder de Lichte Gaard', 'The Maartensbrug seen from the wharf below the Lichte Gaard', 'Fotodienst GAU · Het Utrechts Archief, cat.nr. 822375', 'Fotodienst GAU · Het Utrechts Archief, cat. no. 822375', 2),
(5, 'hua-2-3.jpg', 'https://hetutrechtsarchief.nl/beeld/B2BD88E3DE5B2173E0534701000A486F', 'Een schuit met kratten bij de Maartensbrug', 'A barge with crates near the Maartensbrug', 'S. Budde · Het Utrechts Archief, cat.nr. 406922', 'S. Budde · Het Utrechts Archief, cat. no. 406922', 3),
(5, 'hua-2-4.jpg', 'https://hetutrechtsarchief.nl/beeld/9196B3E9A5CA84CCE0534701000AE217', 'De Vismarkt aan het begin van de avond, vanaf de Maartensbrug', 'The Vismarkt in the early evening, seen from the Maartensbrug', 'Fotodienst HUA · Het Utrechts Archief, cat.nr. 843972', 'Fotodienst HUA · Het Utrechts Archief, cat. no. 843972', 4),
(5, 'hua-2-5.jpg', 'https://hetutrechtsarchief.nl/beeld/40B5CB65EE7835E2E0638F04000A82E2', 'Een rondvaartboot vanaf de Maartensbrug, met de Zoutmarkt, de Kalisbrug en de Vismarkt', 'A canal tour boat seen from the Maartensbrug, with the Zoutmarkt, the Kalisbrug and the Vismarkt', 'Het Utrechts Archief · Het Utrechts Archief, cat.nr. 914725', 'Het Utrechts Archief · Het Utrechts Archief, cat. no. 914725', 5),
(6, 'hua-2a-1.jpg', 'https://hetutrechtsarchief.nl/beeld/72DD2DCB9BAC546FBBBCF5C1111CC735', 'Restauratie van de kelder aan de Zoutmarkt, links de Maartensbrug', 'Restoration of the cellar on the Zoutmarkt, with the Maartensbrug on the left', 'F.F. van der Werf · Het Utrechts Archief, cat.nr. 816418', 'F.F. van der Werf · Het Utrechts Archief, cat. no. 816418', 1),
(7, 'hua-3-1.jpg', 'https://hetutrechtsarchief.nl/beeld/452C4EF2E0F15EDA9ACADF86F8E57F51', 'Tekening van de Vismarkt met de Kalisbrug en het visafslaghuisje', 'Drawing of the Vismarkt with the Kalisbrug and the fish auction house', 'W.C. van Dijk · Het Utrechts Archief, cat.nr. 603347', 'W.C. van Dijk · Het Utrechts Archief, cat. no. 603347', 1),
(7, 'hua-3-2.jpg', 'https://hetutrechtsarchief.nl/beeld/B92F162A1FAB12C0E0534701000A2676', 'Terras op de Kalisbrug met de panden aan de Vismarkt', 'Terrace on the Kalisbrug with the buildings on the Vismarkt', 'Euro Color Cards · Het Utrechts Archief, cat.nr. 852310', 'Euro Color Cards · Het Utrechts Archief, cat. no. 852310', 2),
(7, 'hua-3-3.jpg', 'https://hetutrechtsarchief.nl/beeld/B92C390A7BF7CB12E0534701000AB712', 'De Kalisbrug met een terras op de werf, op de achtergrond het stadhuis', 'The Kalisbrug with a terrace on the wharf and the city hall in the background', 'Euro Color Cards · Het Utrechts Archief, cat.nr. 852298', 'Euro Color Cards · Het Utrechts Archief, cat. no. 852298', 3),
(8, 'hua-5-1.jpg', 'https://hetutrechtsarchief.nl/beeld/AA8056D41AB75229B8D85A70192C714D', 'De westzijde van de Stadhuisbrug', 'The west side of the Stadhuisbrug', 'Fotodienst GAU · Het Utrechts Archief, cat.nr. 83650', 'Fotodienst GAU · Het Utrechts Archief, cat. no. 83650', 1),
(8, 'hua-5-2.jpg', 'https://hetutrechtsarchief.nl/beeld/E368FFAC3A8A51798AB601A94CEAB7AE', 'De werf tussen de Bezembrug en de Stadhuisbrug', 'The wharf between the Bezembrug and the Stadhuisbrug', 'W.M.P.A. en M.L. Bakx · Het Utrechts Archief, cat.nr. 119657', 'W.M.P.A. en M.L. Bakx · Het Utrechts Archief, cat. no. 119657', 2),
(8, 'hua-5-3.jpg', 'https://hetutrechtsarchief.nl/beeld/DB73D181F47BBAE0E0538F04000AC07C', 'Terras aan de Oudegracht bij de Stadhuisbrug', 'Terrace on the Oudegracht near the Stadhuisbrug', 'J.M. Vermeulen · Het Utrechts Archief, cat.nr. 856849', 'J.M. Vermeulen · Het Utrechts Archief, cat. no. 856849', 3),
(8, 'hua-5-4.jpg', 'https://hetutrechtsarchief.nl/beeld/B92BB223D89518E0E0534701000A7B09', 'De Oudegracht vanaf de Stadhuisbrug met bank Vlaer en Kol en de bioscopen Camera en Studio', 'The Oudegracht from the Stadhuisbrug with the Vlaer en Kol bank and the Camera and Studio cinemas', 'Euro Color Cards · Het Utrechts Archief, cat.nr. 852288', 'Euro Color Cards · Het Utrechts Archief, cat. no. 852288', 4);

-- Route over de middellijn van de gracht, 1 punt per 3 s (placeholder-duur 180 s)
INSERT INTO route_points (time_sec, lat, lng) VALUES
(0.00, 52.089053, 5.121227),
(3.00, 52.089097, 5.121210),
(6.00, 52.089142, 5.121193),
(9.00, 52.089186, 5.121176),
(12.00, 52.089231, 5.121156),
(15.00, 52.089275, 5.121136),
(18.00, 52.089318, 5.121115),
(21.00, 52.089362, 5.121095),
(24.00, 52.089406, 5.121074),
(27.00, 52.089450, 5.121050),
(30.00, 52.089493, 5.121026),
(33.00, 52.089536, 5.121000),
(36.00, 52.089577, 5.120968),
(39.00, 52.089618, 5.120936),
(42.00, 52.089659, 5.120904),
(45.00, 52.089700, 5.120869),
(48.00, 52.089740, 5.120834),
(51.00, 52.089780, 5.120799),
(54.00, 52.089821, 5.120764),
(57.00, 52.089861, 5.120729),
(60.00, 52.089902, 5.120694),
(63.00, 52.089942, 5.120659),
(66.00, 52.089982, 5.120624),
(69.00, 52.090023, 5.120591),
(72.00, 52.090066, 5.120567),
(75.00, 52.090110, 5.120542),
(78.00, 52.090153, 5.120518),
(81.00, 52.090196, 5.120494),
(84.00, 52.090239, 5.120470),
(87.00, 52.090282, 5.120446),
(90.00, 52.090326, 5.120421),
(93.00, 52.090370, 5.120405),
(96.00, 52.090415, 5.120388),
(99.00, 52.090459, 5.120370),
(102.00, 52.090503, 5.120352),
(105.00, 52.090548, 5.120334),
(108.00, 52.090592, 5.120315),
(111.00, 52.090636, 5.120297),
(114.00, 52.090681, 5.120279),
(117.00, 52.090726, 5.120267),
(120.00, 52.090771, 5.120257),
(123.00, 52.090816, 5.120247),
(126.00, 52.090862, 5.120237),
(129.00, 52.090907, 5.120227),
(132.00, 52.090952, 5.120215),
(135.00, 52.090997, 5.120198),
(138.00, 52.091041, 5.120179),
(141.00, 52.091085, 5.120158),
(144.00, 52.091129, 5.120138),
(147.00, 52.091171, 5.120111),
(150.00, 52.091212, 5.120077),
(153.00, 52.091252, 5.120043),
(156.00, 52.091293, 5.120008),
(159.00, 52.091331, 5.119966),
(162.00, 52.091368, 5.119924),
(165.00, 52.091401, 5.119872),
(168.00, 52.091433, 5.119818),
(171.00, 52.091464, 5.119765),
(174.00, 52.091496, 5.119712),
(177.00, 52.091528, 5.119658),
(180.00, 52.091560, 5.119605);

INSERT INTO settings (setting_key, value_nl, value_en) VALUES
('intro_text', 'Vaar mee over de Oudegracht in 1929! De film is gemaakt vanaf een boot, van de Gaardbrug tot het stadhuis. Kijk mee, tik op een punt op de kaart of onderin het scherm en ontdek wat er te zien is.', 'Sail along the Oudegracht in 1929! The film was shot from a boat, from the Gaardbrug to the city hall. Watch along, tap a point on the map or at the bottom of the screen, and discover what there is to see.'),
('colofon_text', 'Het Utrechts Archief bewaart de geschiedenis van de stad en de provincie Utrecht: archieven, foto’s, kaarten en films, zoals deze film uit 1929. Deze app is gemaakt voor de tentoonstelling ‘Ontmoet de Oudegracht’ (900 jaar Oudegracht) door Mittel en Bas, studenten van het Grafisch Lyceum Utrecht. Archiefbeelden: Het Utrechts Archief. Kaart: © OpenStreetMap-bijdragers.', 'Het Utrechts Archief keeps the history of the city and province of Utrecht: archives, photos, maps and films, like this film from 1929. This app was made for the exhibition ‘Meet the Oudegracht’ (900 years of the Oudegracht) by Mittel and Bas, students of the Grafisch Lyceum Utrecht. Archive images: Het Utrechts Archief. Map: © OpenStreetMap contributors.'),
('idle_timeout', '60', '60');

INSERT INTO sounds (sound_key, file_path, is_active) VALUES
('tap', NULL, 1), ('point', NULL, 1), ('bridge', NULL, 1);

-- Geen standaard-gebruiker met wachtwoord in Git: maak een admin aan met tools/create-admin.php
