USE to_do_list;

-- 1. Insertion des utilisateurs
INSERT INTO utilisateur (id, identifiant, mdp_hash) VALUES
(1, 'alice.dupont', '$2y$10$eImiTXuWVxfM37uY4JANjQ=='),
(2, 'bob.martin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye=='),
(3, 'claire.bernard', '$2y$10$TKh8H1.PfQx37YgCzwiKb.==');

-- 2. Insertion des listes (liées aux utilisateurs via utilisateur_id)
INSERT INTO liste (id, nom, utilisateur_id) VALUES
(1, 'Courses de la semaine', 1),
(2, 'Projet Web', 1),
(3, 'Déménagement', 2),
(4, 'Lectures à faire', 3);

-- 3. Insertion des tâches (liées aux listes via liste_id)
INSERT INTO tache (liste_id, titre, description, priorite, statut, echeance) VALUES
-- Tâches de la liste 1 (Courses - Alice)
(1, 'Acheter des légumes', 'Carottes, courgettes, tomates et salade', 'moyenne', 'a_faire', '2026-11-30'),
(1, 'Lait et œufs', NULL, 'haute', 'terminee', '2026-11-28'),

-- Tâches de la liste 2 (Projet Web - Alice)
(2, 'Créer la base de données', 'Rédiger le script SQL et insérer les données de test', 'haute', 'terminee', '2026-11-27'),
(2, 'Développer la page de connexion', 'Formulaire HTML + vérification du hash du mot de passe', 'haute', 'en_cours', '2026-12-05'),
(2, 'Rédiger la documentation', NULL, 'basse', 'a_faire', NULL),

-- Tâches de la liste 3 (Déménagement - Bob)
(3, 'Réserver le camion', 'Comparer les tarifs pour le week-end prochain', 'haute', 'en_cours', '2026-12-01'),
(3, 'Faire les cartons du salon', 'Penser au papier bulle pour la vaisselle', 'moyenne', 'a_faire', '2026-12-10'),

-- Tâches de la liste 4 (Lectures - Claire)
(4, 'Lire Clean Code', 'Chapitres 1 à 5', 'basse', 'a_faire', NULL);
