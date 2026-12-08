INSERT INTO user (email, password_hash, role) VALUES
('admin@tax-e.mg', '$2y$12$ZknbRleps4NpzpsKDumAF.ya3MUjsyadAT2KdSAxkptCTHP2m4DFu', 'administrateur');

INSERT INTO client (nom, telephone, email) VALUES
('Rakoto Jean', '0341234567', 'rakoto@example.mg'),
('Rabe Marie',  '0339876543', NULL);

INSERT INTO ligne (depart, arrivee, prix, duree_min) VALUES
('Antananarivo', 'Toamasina',    45000, 300),
('Antananarivo', 'Fianarantsoa', 35000, 420);

INSERT INTO reservation (client_id, ligne_id, created_by, places, statut) VALUES
(1, 1, 1, 2, 'confirmee'),
(2, 2, 1, 1, 'en_attente');
