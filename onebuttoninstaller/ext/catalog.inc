<?php
// The catalog of the store: extensions.json.
function obi_catalog_categories() {
	return [
		'media' => gettext('Media'),
		'backup' => gettext('Backup and sync'),
		'virtualization' => gettext('Virtualization'),
		'network' => gettext('Network'),
		'system' => gettext('System'),
		'tools' => gettext('Tools')
	];
}
// Extensions of the file, by id and sorted by name. Null if the file is not a catalog.
function obi_catalog_load(string $file) {
	$data = is_file($file) ? json_decode(file_get_contents($file),true) : null;
	if(!is_array($data) || !is_array($data['extensions'] ?? null) || empty($data['extensions'])):
		return null;
	endif;
	$catalog = [];
	foreach($data['extensions'] as $entry):
		foreach(['id','name','command'] as $key):
			if(!is_string($entry[$key] ?? null) || $entry[$key] === ''):
				return null;
			endif;
		endforeach;
//		the id is used in file names and to search the start commands
		if(!preg_match('/^[\w][\w.-]*$/',$entry['id'])):
			return null;
		endif;
		$catalog[$entry['id']] = $entry + ['channel' => 'release','version' => '','category' => 'tools','description' => '','script' => '','url' => '','unsupported' => [],'official' => false];
	endforeach;
	uasort($catalog,fn($a,$b) => strcasecmp($a['name'],$b['name']));
	return $catalog;
}
