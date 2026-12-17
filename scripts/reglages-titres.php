<?php
/**
 * Réglages de mise en page des titres Elementor, page par page : retrait du custom_css d'un widget,
 * largeur personnalisée desktop (_element_width=initial + _element_custom_width px, peut dépasser 1000).
 *
 * wp eval-file reglages-titres.php reglages.json [apply] --allow-root
 * reglages.json : {"5402": {"cce398a": {"css": "retirer", "largeur": 1160}, "23ef923": {"largeur": 1150}}}
 * Les largeurs tablette/mobile existantes sont conservées (vérifier qu'elles ne débordent pas).
 */
$rows = json_decode(file_get_contents($args[0] ?? ''), true); $apply = in_array('apply', $args, true);
if (!is_array($rows)) { echo "JSON invalide\n"; return; }
$bdir = getenv('SEO_BACKUP_DIR') ?: '/root/seo-backup'; if (!is_dir($bdir)) mkdir($bdir, 0700, true);
foreach ($rows as $id => $cfg) {
  $raw = get_post_meta($id, '_elementor_data', true); $d = json_decode($raw, true); $log = [];
  $f = function (&$es) use (&$f, $cfg, &$log) { foreach ($es as &$e) { if (isset($cfg[$e['id']])) { $s = &$e['settings']; $r = $cfg[$e['id']];
        if (($r['css'] ?? '') === 'retirer' && isset($s['custom_css'])) { unset($s['custom_css']); $log[] = $e['id'] . ':css'; }
        if (!empty($r['largeur'])) { $s['_element_width'] = 'initial'; $s['_element_custom_width'] = ['unit' => 'px', 'size' => (int) $r['largeur'], 'sizes' => []]; $log[] = $e['id'] . ':' . $r['largeur'] . 'px'; } }
      if (!empty($e['elements'])) $f($e['elements']); } };
  $f($d);
  echo "$id : " . implode(' ', $log) . ($apply ? '' : ' (simulation)') . "\n";
  if (!$apply || !$log) continue;
  file_put_contents("$bdir/titres-$id-" . date('Ymd-His') . ".json", $raw);
  update_post_meta($id, '_elementor_data', wp_slash(wp_json_encode($d)));
  delete_post_meta($id, '_elementor_css');
}
if ($apply) { global $wpdb; $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key='_elementor_element_cache'"); \Elementor\Plugin::$instance->files_manager->clear_cache(); }
