# Clara Pilato Hatha Yoga — site clarapilato-yoga.fr

Site WordPress hébergé chez o2switch.

## Contenu

- `wp-content/themes/clara-pilato/` : le thème du site (v1.2.1).
- `wp-content/plugins/clara-reservation/` : l'extension de réservation (v1.4.0) : agenda Google des cours, réservations, paiement Stripe, cartes 10 cours, rappels par e-mail, fichier des élèves mis à jour chaque nuit et relances des élèves qui ne viennent plus (Réservations › Élèves et Réservations › Relances).
- `maquette/clara-pilato-site.html` : la maquette HTML d'origine.

## Mise en ligne

Automatique : chaque modification du thème ou de l'extension poussée sur `main`
est envoyée sur o2switch par GitHub Actions (`.github/workflows/deploy-o2switch.yml`),
en FTPS (lftp, TLS 1.2), avec un compte FTP limité au dossier `wp-content`. Seuls
`wp-content/themes/clara-pilato/` et `wp-content/plugins/clara-reservation/` sont
mis à jour sur le serveur. Le PHP est vérifié avant l'envoi.

Le déploiement a besoin de trois secrets GitHub (Settings › Secrets and variables ›
Actions) : `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`. On peut aussi le relancer
à la main depuis l'onglet Actions (« Mise en ligne o2switch » › Run workflow).

Si besoin, la méthode manuelle reste possible : zipper le dossier du thème ou de
l'extension, puis le téléverser dans WordPress (Apparence › Thèmes › Ajouter, ou
Extensions › Ajouter › Téléverser).

## Secrets

Aucune clé n'est dans ce dépôt. La clé secrète Stripe, la clé API Google et le jeton
de l'agenda privé sont saisis dans WordPress (Réservations › Réglages) et restent
dans la base de données du site. Ne jamais les ajouter ici.
