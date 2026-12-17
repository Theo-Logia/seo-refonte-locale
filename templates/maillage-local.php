<?php
/**
 * Maillage interne des pages locales (prestation × ville). Modèle à copier dans le thème enfant
 * (ex. inc/maillage-local.php, puis require_once dans functions.php) et à adapter : PREFIXE et config.
 *
 * [PREFIXE_maillage_local] : sur une page locale, deux listes :
 *   - « [Métier] dans nos autres zones » : page principale de la prestation + autres villes en ligne ;
 *   - « Nos autres prestations » : chaque autre métier, dans la même ville si la page est en ligne, sinon la
 *     page principale du métier.
 * [PREFIXE_zones_footer] : « Zones d'intervention » repliable pour le footer (mega menu en desktop,
 *   accordéon en mobile), toutes les pages locales en ligne groupées par métier.
 * Les liens sont dans le HTML même replié (crawlables). Seules les pages publiées sont listées : une page
 * programmée apparaît à sa publication (vider les caches Elementor à ce moment, voir SKILL.md).
 */
defined( 'ABSPATH' ) || exit;

/**
 * Configuration : clé => [ métier affiché, slug préfixe des pages locales, ID de la page principale, ville principale ].
 * Pages locales reconnues par leur slug : « {prefixe}-{ville} » (ex. couvreur-annonay), hors page principale.
 */
function prefixe_maillage_config() {
	return [
		'charpente'  => [ 'Charpentier', 'charpentier', 0, 'Valence' ],
		'couverture' => [ 'Couvreur', 'couvreur', 0, 'Valence' ],
	];
}

/** Pages locales en ligne : [ clé => [ [ id, titre, ville ], ... ] ], triées par ville. */
function prefixe_maillage_pages() {
	static $groupes = null;
	if ( null !== $groupes ) return $groupes;
	$groupes = [];
	$pages = get_posts( [ 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => -1 ] );
	foreach ( prefixe_maillage_config() as $cle => list( $metier, $prefixe, $principale ) ) {
		foreach ( $pages as $p ) {
			if ( (int) $p->ID === (int) $principale || 0 !== strpos( $p->post_name, $prefixe . '-' ) ) continue;
			$titre = get_the_title( $p );
			$lieu  = trim( preg_replace( '#^' . preg_quote( $metier, '#' ) . '\s+#iu', '', $titre ) ); // « à Annonay »
			$ville = trim( preg_replace( '#^(à|au|aux|en|dans le|dans la)\s+#iu', '', $lieu ) );
			$groupes[ $cle ][] = [ $p->ID, $titre, $ville ];
		}
		if ( isset( $groupes[ $cle ] ) ) usort( $groupes[ $cle ], function ( $a, $b ) { return strcoll( remove_accents( $a[2] ), remove_accents( $b[2] ) ); } );
	}
	return $groupes;
}

function prefixe_maillage_lien( $id, $libelle ) {
	return '<li><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $libelle ) . '</a></li>';
}

add_shortcode( 'prefixe_maillage_local', function () {
	$id = get_queried_object_id() ?: get_the_ID();
	$groupes = prefixe_maillage_pages(); $config = prefixe_maillage_config();
	$service = $ville = null;
	foreach ( $groupes as $cle => $liste ) foreach ( $liste as list( $pid, , $v ) ) if ( (int) $pid === (int) $id ) { $service = $cle; $ville = $v; }
	if ( ! $service ) return '';
	list( $metier, , $principale, $ville_principale ) = $config[ $service ];
	$villes = $principale ? [ prefixe_maillage_lien( $principale, $metier . ' à ' . $ville_principale ) ] : [];
	foreach ( $groupes[ $service ] as list( $pid, $titre ) ) if ( (int) $pid !== (int) $id ) $villes[] = prefixe_maillage_lien( $pid, $titre );
	$autres = [];
	foreach ( $config as $cle => list( $m, , $pp, $vp ) ) {
		if ( $cle === $service ) continue;
		$lien = $pp ? prefixe_maillage_lien( $pp, $m . ' à ' . $vp ) : '';
		foreach ( $groupes[ $cle ] ?? [] as list( $pid, $titre, $v ) ) if ( $v === $ville ) $lien = prefixe_maillage_lien( $pid, $titre );
		if ( $lien ) $autres[] = $lien;
	}
	$bloc = function ( $titre, $liens ) {
		return $liens ? '<div class="prefixe-maillage__bloc"><p class="prefixe-maillage__titre">' . esc_html( $titre ) . '</p><ul class="prefixe-maillage__liste">' . implode( '', $liens ) . '</ul></div>' : '';
	};
	return '<nav class="prefixe-maillage" aria-label="Autres zones et prestations">' . $bloc( $metier . ' dans nos autres zones', $villes ) . $bloc( 'Nos autres prestations', $autres ) . '</nav>';
} );

add_shortcode( 'prefixe_zones_footer', function () {
	$groupes = prefixe_maillage_pages(); if ( ! $groupes ) return '';
	$cols = '';
	foreach ( prefixe_maillage_config() as $cle => list( $metier, , $principale, $vp ) ) {
		$liens = $principale ? [ prefixe_maillage_lien( $principale, $metier . ' à ' . $vp ) ] : [];
		foreach ( $groupes[ $cle ] ?? [] as list( $pid, $titre ) ) $liens[] = prefixe_maillage_lien( $pid, $titre );
		if ( $liens ) $cols .= '<div class="prefixe-zones__col"><p class="prefixe-zones__metier">' . esc_html( $metier ) . '</p><ul>' . implode( '', $liens ) . '</ul></div>';
	}
	return '<details class="prefixe-zones"><summary class="prefixe-zones__bouton">Zones d’intervention</summary><div class="prefixe-zones__panneau">' . $cols . '</div></details>';
} );

// À la publication d'une page programmée : vider le cache d'éléments Elementor pour mettre les listes à jour.
add_action( 'transition_post_status', function ( $nouveau, $ancien, $post ) {
	if ( 'publish' === $nouveau && 'publish' !== $ancien && 'page' === $post->post_type && class_exists( '\Elementor\Plugin' ) ) {
		add_action( 'shutdown', function () { \Elementor\Plugin::$instance->files_manager->clear_cache(); } );
	}
}, 10, 3 );
