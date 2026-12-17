<?php
/**
 * Insère un widget Shortcode Elementor dans plusieurs pages, après (ou à la fin de) un élément repère.
 * Sauvegarde, régénère post_content, purge les caches. Idempotent (ne réinsère pas un shortcode déjà présent).
 *
 * wp eval-file inserer-widget.php '<json>' --allow-root
 *   json = {"ids":[12,34], "shortcode":"[rzc_maillage_local]", "classe":"rzc-maillage-widget",
 *           "apres":"79cf1bf"}            ← insère après cet élément
 *        ou "dans":"e036eed"             ← ajoute à la fin de ce conteneur
 * Simulation par défaut : ajouter "apply":true pour écrire.
 */
$c = json_decode($args[0] ?? '', true);
if (!$c || empty($c['ids']) || empty($c['shortcode'])) { echo "JSON invalide\n"; return; }
$bdir = getenv('SEO_BACKUP_DIR') ?: '/root/seo-backup'; if (!is_dir($bdir)) mkdir($bdir, 0700, true);
foreach ($c['ids'] as $id) {
  $raw = get_post_meta($id, '_elementor_data', true);
  if (strpos($raw, $c['shortcode']) !== false) { echo "$id : déjà présent\n"; continue; }
  $d = json_decode($raw, true); $ok = 0;
  $w = ['id' => substr(md5($c['shortcode'] . $id . microtime()), 0, 7), 'elType' => 'widget', 'widgetType' => 'shortcode', 'isInner' => false, 'elements' => [],
        'settings' => ['shortcode' => $c['shortcode'], '_css_classes' => $c['classe'] ?? '']];
  $f = function (&$es) use (&$f, $c, $w, &$ok) { foreach ($es as $i => &$e) {
      if (!empty($c['apres']) && $e['id'] === $c['apres']) { array_splice($es, $i + 1, 0, [$w]); $ok = 1; return; }
      if (!empty($c['dans']) && $e['id'] === $c['dans']) { $e['elements'][] = $w; $ok = 1; return; }
      if (!empty($e['elements'])) $f($e['elements']); if ($ok) return; } };
  $f($d);
  if (!$ok) { echo "$id : repère introuvable\n"; continue; }
  if (empty($c['apply'])) { echo "$id : prêt (simulation)\n"; continue; }
  file_put_contents("$bdir/widget-$id-" . date('Ymd-His') . ".json", $raw);
  update_post_meta($id, '_elementor_data', wp_slash(wp_json_encode($d)));
  delete_post_meta($id, '_elementor_css');
  \Elementor\Plugin::$instance->db->save_plain_text($id);
  echo "$id : inséré\n";
}
if (!empty($c['apply'])) {
  global $wpdb; $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key='_elementor_element_cache'");
  \Elementor\Plugin::$instance->files_manager->clear_cache();
}
