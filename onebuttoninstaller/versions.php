<?php
// Run by the store in the background: asks each extension for its newest version.
// It stays out of ext/, the web server must not run it.
if(PHP_SAPI !== 'cli' && isset($_SERVER['REMOTE_ADDR'])):
	exit;
endif;
require_once __DIR__ . '/ext/catalog.inc';
require_once __DIR__ . '/ext/versions.inc';
$catalog = obi_catalog_load(__DIR__ . '/extensions.json');
if($catalog !== null):
	set_time_limit(0);
	obi_versions_refresh($catalog,__DIR__ . '/versions.json');
endif;
