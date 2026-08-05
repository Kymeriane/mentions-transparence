=== Mentions transparence ===
Contributors: kymeriane
Tags: transparence, presse, sponsorisation, collaboration, ia, disclosure
Requires at least: 5.6
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPLv2 or later

Affiche automatiquement une ou plusieurs mentions de transparence au-dessus de vos articles : service presse, clé presse, sponsorisation, collaboration commerciale, utilisation de l'IA, reprise.

== Description ==

Ce plugin ajoute :

1. Une case "Mentions de transparence" dans l'écran d'édition de chaque article, avec 6 cases à cocher :
   - Service presse
   - Clé presse
   - Sponsorisation
   - Collaboration commerciale
   - Utilisation de l'IA
   - Reprise
   Plusieurs mentions peuvent être cochées en même temps sur un même article.

2. Un affichage automatique, sous forme de badges colorés, juste au-dessus du contenu de l'article, pour chaque mention cochée.

3. Une page de réglages (Réglages > Mentions transparence) permettant de personnaliser le texte, l'icône, la couleur du texte et la couleur de fond de chaque badge, ainsi que l'emplacement d'affichage :
   - Juste au-dessus du contenu (par défaut)
   - Au-dessus du titre de l'article
   - Aucun affichage automatique (shortcode [mt_badges] uniquement)

4. Un shortcode [mt_badges] (avec un paramètre optionnel id="123") pour afficher les badges manuellement ailleurs si besoin (thème, constructeur de pages, etc.).

5. Un réglage de langue pour les badges (Réglages > Mentions transparence > Langue) :
   - Automatique : l'extension affiche les badges en anglais si le site WordPress est configuré en anglais (Réglages > Général > Langue du site), et en français sinon.
   - Toujours en français.
   - Toujours en anglais.
   Chaque type de badge a son propre texte en français et en anglais, personnalisable indépendamment.

== Installation ==

1. Téléversez le dossier `mentions-transparence` dans `/wp-content/plugins/` (ou installez directement le fichier .zip via Extensions > Ajouter > Téléverser une extension).
2. Activez l'extension depuis le menu "Extensions" de WordPress.
3. Rendez-vous dans Réglages > Mentions transparence pour personnaliser les badges si besoin.
4. Sur chaque article, cochez les mentions applicables dans le module "Mentions de transparence" (colonne de droite de l'éditeur).

== FAQ ==

= Est-ce que je peux cocher plusieurs mentions sur le même article ? =
Oui, autant que nécessaire (par exemple "Service presse" + "Collaboration commerciale").

= Le badge s'affiche-t-il sur les pages, ou seulement les articles ? =
Par défaut, uniquement sur les articles (post type "post"). Il est possible d'étendre cela à d'autres types de contenu via le filtre `mt_post_types`.

= Puis-je changer les couleurs et les textes ? =
Oui, directement depuis Réglages > Mentions transparence, avec un sélecteur de couleur.

= Quand utiliser la mention "Utilisation de l'IA" ? =
Dès que l'IA a été utilisée dans la production de l'article : rédaction, traduction, relecture, génération d'idées, etc.

= Quand utiliser la mention "Reprise" ? =
Lorsque l'article reprend, au mot près ou presque, un contenu publié ailleurs (communiqué de presse, article source...), qu'il y ait eu recours à l'IA ou non. À combiner avec "Utilisation de l'IA" si la reprise a été faite avec son aide.

== Changelog ==

= 1.5.0 =
* Ajout de deux mentions distinctes : "Utilisation de l'IA" (dès que l'IA intervient dans la production de l'article) et "Reprise" (contenu repris au mot près d'une source externe).

= 1.4.0 =
* Les sections Langue, Emplacement, Utilisation manuelle et Badges peuvent désormais se replier/déplier, en plus de chaque badge individuellement. L'état est mémorisé dans le navigateur.

= 1.3.1 =
* Renommage en « Mentions transparence » (capitalisation).

= 1.3.0 =
* Ajout d'une section « Utilisation manuelle (shortcode) » dans les réglages, expliquant directement comment et où placer [mt_badges].

= 1.2.1 =
* Les précisions entre parenthèses dans les réglages s'affichent désormais en italique.

= 1.2.0 =
* Chaque badge dans les réglages peut désormais être replié/déplié via une petite flèche. L'état (replié ou non) est mémorisé dans le navigateur.

= 1.1.1 =
* Ajout d'un lien "Réglages" directement sur la ligne du plugin dans Extensions.

= 1.1.0 =
* Ajout d'un réglage de langue (automatique / français / anglais) pour les badges.
* Chaque badge dispose désormais d'un texte français et d'un texte anglais distincts.

= 1.0.0 =
* Version initiale.
