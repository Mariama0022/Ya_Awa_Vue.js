# Teranga Market — demandes 01 à 06

Application Laravel + Vue 3 en **JavaScript uniquement** pour la vitrine et le panier.

## Fonctionnalités

- **Demande 01** : bannière Teranga Market, catégories avec couleur et image issues des données, produits mis en avant, affichage responsive.
- **Demande 02** : `ProductCard` réutilisable avec props validées, prix FCFA, disponibilité, stock faible, rupture, promotions et animation au survol.
- **Demande 03** : recherche réactive, filtre par catégorie et disponibilité/promotion, tri par prix ou nom, compteur, état vide et réinitialisation.
- **Demande 04** : fiches `/produits/:id`, récupération par identifiant, chargement, erreur compréhensible, mise à jour si l'identifiant change et retour en haut.
- **Demande 05** : panier Pinia global, quantité bornée par le stock, suppression, confirmation pour vider, sous-totaux, total et compteur d'unités.
- **Demande 06** : bouton panier commun et panneau latéral `BaseDrawer` réutilisable avec slots nommés, événement `close` et fermeture par Échap.

## Installation

Prérequis : PHP, Composer, Node.js 22.18 ou supérieur et npm.

1. Installer les dépendances PHP si nécessaire :

   ```bash
   composer install
   ```

2. Préparer la configuration :

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Vérifiez la configuration de la base de données dans `.env`. Pour SQLite, créez le fichier `database/database.sqlite` s'il n'existe pas.

3. Installer les dépendances JavaScript (Pinia est nécessaire au panier) :

   ```bash
   npm install
   ```

4. Créer les tables et insérer les catégories/produits de démonstration :

   ```bash
   php artisan migrate --seed
   ```

5. Lancer l'application dans deux terminaux :

   ```bash
   php artisan serve
   ```

   ```bash
   npm run dev
   ```

Ouvrez ensuite l'adresse indiquée par `php artisan serve`.

## Routes principales

- `/` redirige vers `/boutique`.
- `/boutique` affiche la vitrine et le catalogue.
- `/produits/1` affiche la fiche du produit d'identifiant `1`.
- `/api/store`, `/api/categories`, `/api/products` et `/api/products/{id}` servent les données JSON.

Le panier reste disponible pendant la navigation SPA. Sa persistance après fermeture du navigateur n'est pas activée, car elle est facultative dans l'énoncé.
