<?php
/**
 * Copie d'une image partagée, propre à une page, avec le mot-clé de la page dans le nom de fichier, le title,
 * l'alt et la description ; remplace l'image dans le widget Elementor de la page. L'original n'est pas modifié
 * (il sert sur d'autres pages : un alt est commun à toutes les pages qui utilisent l'image).
 *
 * wp eval-file dupliquer-image.php images.json [apply] --allow-root
 * images.json : [{"page":5402,"widget":"9c7c74c","source":"/chemin/absolu/original.webp",
 *                 "fichier":"charpentier-annonay-dessous-de-toit.webp","title":"…","alt":"…","desc":"…"}]
 */
require_once ABSPATH . 'wp-admin/includes/image.php'; require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php';
$rows = json_decode(file_get_contents($args[0] ?? ''), true); $apply = in_array('apply', $args, true);
if (!is_array($rows)) { echo "JSON invalide\n"; return; }
foreach ($rows as $r) {
  if (!$apply) { echo "{$r['page']} : {$r['fichier']} | alt : {$r['alt']} (simulation)\n"; continue; }
  $tmp = wp_tempnam($r['fichier']); copy($r['source'], $tmp);
  $aid = media_handle_sideload(['name' => $r['fichier'], 'tmp_name' => $tmp], $r['page'], $r['title'], ['post_content' => $r['desc']]);
  if (is_wp_error($aid)) { echo "ERREUR {$r['page']} : " . $aid->get_error_message() . "\n"; continue; }
  update_post_meta($aid, '_wp_attachment_image_alt', $r['alt']);
  $d = json_decode(get_post_meta($r['page'], '_elementor_data', true), true); $ok = 0;
  $f = function (&$es) use (&$f, $r, $aid, &$ok) { foreach ($es as &$e) { if ($e['id'] === $r['widget']) { $e['settings']['image'] = ['id' => $aid, 'url' => wp_get_attachment_url($aid), 'alt' => $r['alt'], 'source' => 'library', 'size' => '']; $ok++; } if (!empty($e['elements'])) $f($e['elements']); } };
  $f($d);
  if ($ok) { update_post_meta($r['page'], '_elementor_data', wp_slash(wp_json_encode($d))); \Elementor\Plugin::$instance->db->save_plain_text($r['page']); }
  echo "{$r['page']} -> image $aid (" . ($ok ? 'widget remplacé' : 'WIDGET INTROUVABLE') . ")\n";
}
if ($apply) { global $wpdb; $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key='_elementor_element_cache'"); \Elementor\Plugin::$instance->files_manager->clear_cache(); }
