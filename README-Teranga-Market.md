# Teranga Market — demandes 01 à 06

Projet Laravel + Vue 3 + JavaScript pour la vitrine, les fiches produits et le panier.

## Pré-requis

- PHP et Composer compatibles avec la version Laravel du projet
- Node.js 22.18 ou supérieur et npm
- L'extension PHP SQLite si vous utilisez SQLite

## Installation locale

1. Copier `.env.example` vers `.env` (ne pas partager le fichier `.env`).
2. Installer les dépendances PHP : `composer install`.
3. Installer les dépendances JavaScript : `npm install`.
4. Générer la clé : `php artisan key:generate`.
5. Créer le fichier SQLite si nécessaire : `touch database/database.sqlite`.
6. Créer les tables et insérer les données de démonstration : `php artisan migrate --seed`.
7. Compiler les fichiers Vue : `npm run build`.
8. Lancer Laravel : `php artisan serve`.

Pour développer avec le rechargement à chaud, utiliser `npm run dev` dans un second terminal et `php artisan serve` dans le premier.

## Routes

- `/` et `/boutique` : vitrine et catalogue (Vue Router).
- `/produits/:id` : fiche produit.
- `GET /api/store` : informations de la boutique.
- `GET /api/categories` : catégories.
- `GET /api/products` : catalogue.
- `GET /api/products/{id}` : fiche produit via API.

Les routes Vue sont servies par Laravel et les chemins API sont définis avant la route de repli. Les images du catalogue sont placées dans `public/images` et référencées depuis la racine du site, par exemple `/images/riz.svg`.

## Fonctionnalités

- Demande 01 : bannière, catégories colorées, sélection de produits du moment et catalogue responsive.
- Demande 02 : ProductCard réutilisable, disponibilité, prix promo validé et animation au survol.
- Demande 03 : recherche réactive, filtres combinés, tri, compteur et réinitialisation.
- Demande 04 : Vue Router, API GET, chargement/erreur, mise à jour si l'identifiant change et défilement en haut.
- Demande 05 : panier Pinia global, quantités limitées au stock, calcul des sous-totaux/totaux; la persistance après fermeture du navigateur n'est pas activée.
- Demande 06 : bouton panier commun, tiroir latéral réutilisable avec slots nommés, fermeture par bouton, clic extérieur ou Échap.

Le panier est partagé entre les pages avec Pinia. Il reste disponible pendant la navigation SPA; sa persistance après fermeture du navigateur est facultative et n'est pas activée.
