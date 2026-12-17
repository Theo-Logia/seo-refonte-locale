// Modèle JS du mega menu footer (remplacer .prefixe-zones et la classe de la rangée de colonnes du footer).
// Footer, « Zones d'intervention » (inc/maillage-local.php) : le mega menu se referme au clic ailleurs et avec Échap.
(function () {
	var zones = document.querySelector('.prefixe-zones');
	if (!zones) return;
	document.addEventListener('click', function (e) { if (zones.open && !zones.contains(e.target)) zones.open = false; });
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && zones.open) { zones.open = false; zones.querySelector('summary').focus(); }
	});
})();

// Footer, « Zones d'intervention » en desktop : le panneau est posé sous les colonnes, dont le conteneur garde sa hauteur en réserve.
(function () {
	var zones = document.querySelector('.prefixe-zones');
	var rangee = zones && zones.closest('.RANGEE-COLONNES');
	if (!rangee) return;
	var desktop = window.matchMedia('(min-width: 1025px)');
	var maj = function () {
		var panneau = zones.querySelector('.prefixe-zones__panneau');
		rangee.style.paddingBottom = '';
		if (zones.open && desktop.matches) rangee.style.paddingBottom = (parseFloat(getComputedStyle(rangee).paddingBottom) + panneau.offsetHeight + 72) + 'px';
	};
	zones.addEventListener('toggle', maj);
	window.addEventListener('resize', maj);
})();
