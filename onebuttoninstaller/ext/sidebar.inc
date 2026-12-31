<?php
// Sidebar shared by the pages of the extension.
function obi_sidebar(string $active,bool $enabled = true,array $categories = []) {
	$link = function(string $page,string $title) use ($active) {
		printf('<a class="obi-item%s" href="%s">%s</a>',($page === $active) ? ' active' : '',$page,htmlspecialchars($title));
	};
	echo '<nav class="obi-sidebar">';
	if($enabled):
		if($active === 'onebuttoninstaller.php'):
			echo '<div class="obi-search">';
			echo '<input type="text" id="obi-search" autocomplete="off" placeholder="',htmlspecialchars(gettext('Search')),'" aria-label="',htmlspecialchars(gettext('Search')),'">';
			echo '<button type="button" id="obi-clear" title="',htmlspecialchars(gettext('Clear')),'" aria-label="',htmlspecialchars(gettext('Clear')),'" hidden>&times;</button></div>';
			foreach(['all' => gettext('Extensions'),'installed' => gettext('Installed'),'missing' => gettext('Not installed')] as $key => $title):
				printf('<button type="button" class="obi-item%s" data-filter="%s">%s<span></span></button>',($key === 'all') ? ' active' : '',$key,htmlspecialchars($title));
			endforeach;
			echo '<hr>';
			foreach($categories as $key => $title):
				printf('<button type="button" class="obi-item" data-filter="cat:%s">%s<span></span></button>',htmlspecialchars($key),htmlspecialchars($title));
			endforeach;
			echo '<hr>';
		else:
			$link('onebuttoninstaller.php',gettext('Install'));
		endif;
	endif;
	$link('onebuttoninstaller-config.php',gettext('Configuration'));
	$link('onebuttoninstaller-update_extension.php',gettext('Maintenance'));
	echo '</nav>';
}
