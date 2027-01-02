<?php
// The start which the pages of the store share: what it is, its texts and its settings.
$app = [
	'name' => 'OneButtonInstaller',
	'version' => 'v0.5.1',
	'config.name' => 'onebuttoninstaller',
	'repository.path' => 'XigmaNAS/xigmanas.ext.'
];
$app['repository.url'] = 'https://github.com/' . $app['repository.path'] . $app['config.name'];
$app['repository.raw'] = 'https://raw.github.com/' . $app['repository.path'] . $app['config.name'];
$config_file = "ext/{$app['config.name']}/{$app['config.name']}.conf";
require_once __DIR__ . '/extension-lib.inc';
require_once __DIR__ . '/sidebar.inc';
$domain = strtolower(get_product_name());
$localeOSDirectory = '/usr/local/share/locale';
$localeExtDirectory = "/usr/local/share/locale-{$app['config.name']}";
bindtextdomain($domain,$localeExtDirectory);

// The settings of the store, with a value for each one. Null if there is no file.
function obi_settings(string $config_file,array $app) {
	$settings = ext_load_config($config_file);
	$found = is_array($settings);
	$settings = ($found ? $settings : []) + [
		'rootfolder' => null,
		'enable' => false,
		'storage_path' => null,
		'path_check' => false,
		'appname' => $app['name'],
		'version' => $app['version'],
		'show_beta' => true,
		're_install' => false,
		'auto_update' => false,
		'postinit' => '',
		'shutdown' => '',
		'rc_uuid_start' => '',
		'rc_uuid_stop' => ''
	];
	return [$settings,$found];
}
[$configuration,$found] = obi_settings($config_file,$app);
if(!$found):
	$input_errors[] = sprintf(gettext('Configuration file %s not found!'),"{$app['config.name']}.conf");
endif;
if(!isset($configuration['rootfolder'])):
	$input_errors[] = gettext('Extension installed with fault');
endif;
