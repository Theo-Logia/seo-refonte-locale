---
name: seo-refonte-locale
description: >
  Refonte SEO d'un site WordPress / Elementor / Rank Math d'artisan ou d'entreprise locale dont le SEO est
  bancal : pages de prestation de la ville principale (« [Métier] à [Ville] »), slugs et redirections 301,
  H1 / meta title / meta description, mot-clé répété dans les H2 et les paragraphes, titres sur 2 lignes
  maximum en desktop, images avec le mot-clé, puis déclinaison sur toutes les pages « prestation × ville »
  et maillage interne entre ces pages (bloc en bas de page + mega menu « Zones d'intervention » dans le
  footer). Déclencher quand l'utilisateur parle de refonte SEO, de SEO local, de pages ville / pages
  locales, de « charpentier à … », « couvreur à … », de reprendre ce qui a été fait sur les pages de base
  pour les pages ville, de maillage interne entre villes, ou de refaire « le même procédé » sur un autre
  site. Complète le skill seo-optimization-page (Data For SEO, scripts Rank Math / Elementor) : lire
  aussi ses références avant d'écrire en base.
---

# Refonte SEO locale (méthode RZ Charpente)

Procédé appliqué en décembre 2026 sur rzcharpente.fr : 4 pages prestation de Valence + 36 pages
« prestation × ville », redirections, maillage. Ce skill en garde la méthode, les règles validées par
l'équipe et les outils.

Réponses **synthétiques** : l'utilisateur veut des comptes rendus courts (tableaux, puces).

## Outils

- Skill **seo-optimization-page** : `audit-metas.php`, `dump-page.php`, `apply-rankmath.php`,
  `edit-elementor.php` (remplacements de texte par id d'élément, sauvegarde, `save_plain_text`, purge),
  `images-inventaire.php`, `apply-images.php`, et sa référence `wordpress-elementor-rankmath.md`
  (à lire avant la première écriture).
- Ce skill (`scripts/`) :
  - `cdp.py` : Chromium headless piloté en CDP, sans dépendance. Mesure les lignes de chaque titre,
    teste un texte ou une largeur **sans écrire en base**, capture une zone. `Browser(host='site.fr')`
    résout le domaine sur 127.0.0.1 quand le site est servi par la machine.
  - `verifier-titres.py` : contrôle les règles de titres sur une liste d'URL (1920, 1366, tablette).
  - `reglages-titres.php` : retire le `custom_css` d'un widget titre, pose une largeur personnalisée.
  - `dupliquer-image.php` : copie d'une image partagée, propre à une page, avec le mot-clé.
  - `inserer-widget.php` : insère un widget Shortcode dans N pages (après un élément ou dans un conteneur).
- `templates/` : `maillage-local.php` (shortcodes), `maillage.css`, `maillage.js` à copier dans le
  thème enfant et à adapter (préfixe, IDs, couleurs du kit).

Pages programmées (statut `future`) : non visibles en public. Pour les mesurer, générer des cookies
d'admin et les passer à `Browser.login_cookies()` :

```bash
wp eval '$u=get_users(["role"=>"administrator","number"=>1])[0]; echo json_encode(["_domain"=>"site.fr",
 "sa"=>[SECURE_AUTH_COOKIE, wp_generate_auth_cookie($u->ID,time()+7200,"secure_auth")],
 "li"=>[LOGGED_IN_COOKIE, wp_generate_auth_cookie($u->ID,time()+7200,"logged_in")]]);' --allow-root > /root/seo-tools/.cookie.json
chmod 600 /root/seo-tools/.cookie.json   # ne jamais l'afficher ; le supprimer en fin de mission
```

## Étape 0 : état des lieux (rapide, sans rien écrire)

1. Lister les pages (`wp post list --post_type=page`), repérer les pages prestation de la ville principale
   et les pages ville (même gabarit Elementor, mêmes ids d'éléments : `dump-page.php` sur une de chaque).
2. Pour chaque page : title, description, focus keyword (Rank Math), H1/H2 bruts (avec leurs `<span>`),
   `custom_css` des widgets titres, densité du mot-clé.
3. Volumes Data For SEO (France, `fr`) sur « métier ville », « métier à ville », « prestation ville » et SERP
   locale (`Ville,Région,France`) : le pack local passe souvent avant l'organique, le signaler.
4. Vérifier : plugin de cache (WP Rocket…), redirections Rank Math existantes, filtres du thème enfant qui
   réécrivent le contenu (typographie, liens de pages locales, URLs codées en dur), année de création de
   l'entreprise (pour « depuis 20XX »).

## Étape 1 : pages prestation de la ville principale (une par une, validées)

Consignes types (à confirmer avec l'utilisateur, elles viennent de son chef) :

| Élément | Règle |
|---|---|
| Slug | `[metier]-[ville]` (charpentier-valence, couvreur-valence…) |
| H1 | « [Métier] à [Ville] : … » |
| Meta title | « [Métier] à [Ville] … » ≤ 60 car., marque facultative (ajouter « \| Marque » seulement si ça tient) |
| Meta description | commence par le mot-clé : « [Métier] à [Ville] depuis 20XX, [Entreprise] réalise … » ≤ 160 car. |
| Contenu | « [métier] à [Ville] » répété ~10 fois, **surtout dans les H2**, et dans 4-5 paragraphes |
| Focus Rank Math | `[métier] à [ville]`, `[métier] [ville]`, `[prestation] [ville]`, … (principal en premier) |

Déroulé par page :
1. Proposer (tableau court) puis appliquer : `apply-rankmath.php`, `edit-elementor.php`.
2. Changer le slug (`wp post update ID --post_name=…`), créer la 301 Rank Math (exact), remplacer les liens
   internes dans `_elementor_data` de **toutes** les pages/templates/articles (chercher `\/ancien-slug\/`
   dans le JSON et `/ancien-slug/` dans post_content), dans les menus (`_menu_item_url`) et dans le code du
   thème enfant (`grep -rn ancien-slug wp-content/themes/`).
3. Titres : voir les règles plus bas, mesurer avec `cdp.py` avant d'écrire.
4. Image principale : `dupliquer-image.php` (alt « [Métier] à [Ville] : description réelle de la photo »,
   regarder la photo avec Read avant d'écrire l'alt). Ne pas toucher aux images génériques (logos,
   garanties, équipe) ni mettre le mot-clé là où il n'a pas de sens.
5. Contrôle du HTML servi (curl en `--resolve domaine:443:127.0.0.1`) : title, description, H1/H2,
   nombre d'occurrences, alt. Purger les caches (Elementor, `wp cache flush`, WP Rocket s'il est actif).

## Étape 2 : pages ville (déclinaison en lot)

Reprendre exactement les choix des pages de base, adaptés à chaque ville :
- Meta title = texte du H1 (+ marque si ≤ 60) ; supprimer les anciens patterns (« 20 ans de métier %sep% … »).
- Meta description rédigée **une par une** (pas de gabarit identique), modèle « [Métier] à [Ville] depuis
  20XX, [Entreprise] … » + spécificité locale déjà présente dans l'ancienne description, ≤ 160 car.
- H1 : garder le texte s'il est déjà bon ; retirer le custom_css ; largeur personnalisée pour 2-3 mots en 2e ligne.
- 3 H2 avec le mot-clé, **formulations variées d'une page à l'autre** (« à chaque étape », « étape par
  étape », « du devis à la réception », « notre méthode », « les étapes »…), choisies par mesure.
- Image principale dupliquée avec le mot-clé de la ville.
- Méthode : générer les candidats de titres par page, les tester avec `cdp.py` sur une page publiée du même
  gabarit (ou la page elle-même avec cookies), garder le premier qui respecte les règles, puis appliquer
  en lot (`edit-elementor.php` accepte plusieurs pages dans un JSON) et contrôler **toutes** les pages
  avec `verifier-titres.py` (titres non modifiés compris : la zone « [Métier] à [Ville] pour votre projet »
  passait souvent sur 3 lignes).

## Étape 3 : maillage interne des pages ville

1. Copier `templates/maillage-local.php` dans le thème enfant (renommer `prefixe`, remplir la config :
   métier, préfixe de slug, ID de la page principale, ville principale), l'inclure dans `functions.php`,
   ajouter `maillage.css` à `style.css` et `maillage.js` au JS du thème (adapter les sélecteurs).
2. Bloc en bas des pages ville : `inserer-widget.php` avec `"dans": "<id colonne de droite>"` (sous la
   carte / l'image de la section zone d'intervention). **Pas sous le texte de la colonne de gauche** : ça
   laisse un grand vide à droite.
3. Footer : widget `[prefixe_zones_footer]` après le menu Prestations ; marge négative pour l'aligner sur
   les entrées du menu ; en desktop le panneau s'ouvre **sous** les colonnes (le JS réserve sa hauteur),
   avec ≥ 32 px avant le bandeau du bas. Ne pas l'ouvrir vers le haut : la section du footer le coupe.
4. Contrôler en capture : desktop, 1366, tablette (le widget doit prendre toute la largeur), mobile.

## Règles validées par l'équipe (à respecter sans qu'on les rappelle)

- **Garder les `<span>`** des titres (couleur / dégradé) : lire `settings.title` brut avant de le remplacer
  (`dump-page.php` affiche le texte sans balises) et replacer un `<span>` sur une partie équivalente.
- **Titres desktop ≤ 2 lignes** ; H1 avec **2 à 3 mots en 2e ligne**, jamais un mot seul. Mesurer en 1920
  et 1366. Pour y arriver : raccourcir le texte **ou** largeur personnalisée Elementor du widget
  (`_element_width: initial` + `_element_custom_width` en px, on peut dépasser 1000 px, max du curseur
  seulement). **Jamais de `<br>`** pour forcer une coupure. Ne pas élargir une colonne si ça écrase la
  colonne voisine (paragraphe, image).
- **Retirer le custom_css** des widgets H1 (letter-spacing, `.hideBr`…), il fausse les largeurs.
- **Varier** les fins de H2 entre pages (pas de « pas à pas » partout).
- **Phrases naturelles** : une insertion du mot-clé doit avoir du sens (« Spécialiste de l'ossature bois à
  Valence, RZ Charpente… » ✔, « Pour votre maison ossature bois à Valence, RZ Charpente conçoit… » ✘).
- Images partagées entre pages : **dupliquer**, ne pas modifier l'alt de l'original.
- Espaces insécables : avant « : ? ! ; » (le script les met) ; vérifier qu'un filtre du thème n'en injecte
  pas au milieu d'un mot-clé (ex. « ossature&nbsp;bois ») et le signaler (impact possible sur Rank Math).
- Toujours sauvegarder avant d'écrire (`/root/seo-backup/`), simulation d'abord, puis contrôle du rendu.
- Demander de fermer les onglets Elementor ouverts avant une écriture en base.

## Redirections : contrôle SEO

- 301 directe (une seule redirection, y compris depuis http:// et sans `/` final), cible = page équivalente.
- Une ancienne redirection vers l'accueil est traitée comme une page supprimée (soft 404) : la pointer vers
  la page la plus proche.
- Si une redirection Rank Math « ne prend pas » : un objet WordPress occupe peut-être l'URL (ex. une
  pièce jointe au slug `charpente`, que Rank Math redirige vers l'accueil avant le module de redirection).
  Renommer le slug de la pièce jointe (`--post_name=…-video`), le fichier ne change pas.
- Search Console (outils naucturne `gsc_*`) : impressions des anciennes URL pour mesurer le risque,
  resoumettre le sitemap (`gsc_sitemap_submit`, validé par l'utilisateur), conseiller l'inspection d'URL
  manuelle des nouvelles pages.

## Fin de mission : à rappeler à l'utilisateur

1. Recalculer les scores Rank Math (Statut et outils > Outils de base de données > Recalculer les scores).
2. Cache de page (WP Rocket…) : actif ? vidé ?
3. Points à trancher repérés (ex. « depuis 20XX » sur des villes où l'entreprise n'est pas installée,
   chiffres incohérents entre pages « 19 ans » / « 20 ans »).
4. Supprimer le fichier de cookies d'admin.
