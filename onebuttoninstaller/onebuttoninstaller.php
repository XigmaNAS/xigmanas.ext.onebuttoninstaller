<?php
/*
	onebuttoninstaller.php

	Copyright (c) 2020 - 2025 Michael Zoon
	All rights reserved.

	Copyright (c) 2015 - 2020 Andreas Schmidhuber
	All rights reserved.

	XigmaNAS® is a registered trademark of Michael Zoon. (zoon01@xigmanas.com).
	All rights reserved.

	Redistribution and use in source and binary forms, with or without
	modification, are permitted provided that the following conditions are met:

	1. Redistributions of source code must retain the above copyright notice, this
	   list of conditions and the following disclaimer.
	2. Redistributions in binary form must reproduce the above copyright notice,
	   this list of conditions and the following disclaimer in the documentation
	   and/or other materials provided with the distribution.

	THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
	ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
	WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE
	DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR
	ANY DIRECT, INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES
	(INCLUDING, BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES;
	LOSS OF USE, DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND
	ON ANY THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
	(INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS
	SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
*/

require_once 'autoload.php';
require_once 'auth.inc';
require_once 'guiconfig.inc';

$app = [
	'name' => 'OneButtonInstaller',
	'version' => 'v0.4.3',
	'config.name' => 'onebuttoninstaller',
	'repository.path' => 'ms49434/xigmanas.ext.'
];
$app['repository.url'] = 'https://github.com/' . $app['repository.path'] . $app['config.name'];
$app['repository.raw'] = 'https://raw.github.com/' . $app['repository.path'] . $app['config.name'];

if(is_file('/usr/local/www/bar_left.gif')):
	$image_path = '';
else:
	$image_path = 'images/';
endif;
$config_file = sprintf('ext/%1$s/%1$s.conf',$app['config.name']);
require_once "ext/{$app['config.name']}/extension-lib.inc";
require_once "ext/{$app['config.name']}/sidebar.inc";
$domain = strtolower(get_product_name());
$localeOSDirectory = '/usr/local/share/locale';
$localeExtDirectory = "/usr/local/share/locale-{$app['config.name']}";
bindtextdomain($domain,$localeExtDirectory);
$configuration = ext_load_config($config_file);
if(!is_array($configuration)):
	$input_errors[] = sprintf(gettext('Configuration file %s not found!'),"{$app['config.name']}.conf");
	$configuration = [];
endif;
$configuration['rootfolder'] ??= null;
$configuration['enable'] ??= false;
$configuration['storage_path'] ??= null;
$configuration['appname'] ??= $app['name'];
$configuration['version'] ??= $app['version'];
$configuration['show_beta'] ??= true;
$configuration['re_install'] ??= false;
$configuration['auto_update'] ??= false;
if(!isset($configuration['rootfolder']) && !is_dir($configuration['rootfolder'] )):
	$input_errors[] = gettext('Extension installed with fault');
endif;
if(!$configuration['enable']):
	header('Location: onebuttoninstaller-config.php');
endif;
//	to prevent collisions with installed extension definitions
$configurationStoragePath = $configuration['storage_path'];
$platform = $g['platform'];
if($platform == 'livecd' || $platform == 'liveusb'):
	$input_errors[] = sprintf(gettext("Attention: the used platform '%s' is not recommended for extensions! After a reboot, all extensions will no longer be available, use embedded or full platform instead!"),$platform);
endif;
$pgtitle = [gettext('Extensions'),$configuration['appname'] . ' ' . $configuration['version']];
$pingServer = 'github.com';
$pingReturnVal = mwexec("ping -c1 {$pingServer}",true);
if($pingReturnVal != 0):
	$input_errors[] = sprintf(gettext("Internet connection or the server '%s' is not available, please check your DNS settings under %s > %s | %s. Currently the first IPv4 DNS server address is set to '%s'"),$pingServer,gettext('System'),gettext('General Setup'),gettext('DNS'),$config['system']['dnsserver'][0]);
endif;
$log = 0;
$loginfo = [
	[
		'visible' => true,
		'desc' => gettext('Extensions'),
		'logfile' => "{$configuration['rootfolder']}/extensions.txt",
		'filename' => 'extensions.txt',
		'type' => 'plain',
		'pattern' => '/^(.*)###(.*)###(.*)###(.*)###(.*)###(.*)###(.*)$/',
		'columns' => [
			['title' => gettext('Extension'),'class' => 'listlr','param' => 'align="left" valign="middle" style="font-weight:bold" nowrap','pmid' => 0],
			['title' => gettext('Version'),'class' => 'listr','param' => 'align="center" valign="middle"','pmid' => 1],
			['title' => gettext('Description'),'class' => 'listr','param' => 'align="left" valign="middle"','pmid' => 5],
			['title' => gettext('Install'),'class' => 'listr','param' => 'align="center" valign="middle"','pmid' => 4]
		]
	]
];
//	create FreeBSD $current_release for min_release check
$product_version = explode('.',get_product_version());
$current_release = $product_version[0] . '.' . $product_version[1] . $product_version[2] . $product_version[3] . get_product_revision();
function check_min_release($min_release) {
	global $current_release;

	if(is_float(floatval($min_release))):
		if($current_release < floatval($min_release)):
//			release not supported
			return false;
		else:
//			release supported
			return true;
		endif;
	else:
//		not a float, no release
		return true;
	endif;
}
//	$sup="10.3032898";
//	CHECK
//	if(check_min_release($sup)):
//		$savemsg .= "{$sup} = SUPPORTED";
//	else:
//		$savemsg .= "{$sup} = NOT SUPPORTED";
//	endif;
function log_get_contents($logfile) {
	$content = [];
	if(is_file($logfile)):
		exec("cat {$logfile}",$extensions);
	else:
		return;
	endif;
	$content = $extensions;
	return $content;
}
function log_get_status($cmd_entry) {
	global $config;

	$rc_cmd_entry_found = false;
//	old rc format
	if(is_array($config['rc']) && is_array($config['rc']['postinit']) && is_array( $config['rc']['postinit']['cmd'])):
		$rc_param_count = count($config['rc']['postinit']['cmd']);
		for($i = 0;$i < $rc_param_count;$i++):
			if(preg_match("/{$cmd_entry}/",$config['rc']['postinit']['cmd'][$i])):
				$rc_cmd_entry_found = true;
				break;
			endif;
		endfor;
	endif;
//	new rc format 11.
	if(is_array($config['rc']) && is_array($config['rc']['param'])):
		$rc_param_count = count($config['rc']['param']);
		for($i = 0;$i < $rc_param_count;$i++):
			if(preg_match("/{$cmd_entry}/",$config['rc']['param'][$i]['value'])):
				$rc_cmd_entry_found = true;
				break;
			endif;
		endfor;
	endif;
	if($rc_cmd_entry_found):
//		0 = no entry, extension is not installed
		return 1;
	else:
//		1 = entry found, extension is already installed
		return 0;
	endif;
}
function log_display($loginfo) {
	global $g,$config,$configuration;

	if(!is_array($loginfo)):
		return;
	endif;
	$content = log_get_contents($loginfo['logfile']);
	if(empty($content)):
		return;
	endif;
	sort($content);
	$j = 0;
/*
 * EXTENSIONS.TXT format description: PARAMETER DELIMITER -> ###
 *						PMID	COMMENT
 * name:				0		extension name
 * version:				1		extension version (base for config entry - could change for newer versions), check for beta releases
 * xmlstring:			2		config.xml or installation directory
 * command(list)1:		3		execution of SHELL commands / scripts (e.g. download installer, untar, chmod, ...)
 * command(list)2:		4		empty ("-") or PHP script name (file MUST exist)
 * description:			5		plain text which can include HTML tags
 * unsupported			6		unsupported architecture, plattform, release
 *								architectures:	x86, x64, rpi, rpi2, bananapi
 *								platforms:		embedded, full, livecd, liveusb
 *								releases:		9.3, 10.2, 10.3032853, 10.3032898, 11.0, ...
 */
	$h = function($text) {
		return htmlspecialchars($text,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8');
	};
//	one card per extension
	foreach($content as $contentv):
		$result = explode('###',$contentv);
		if(count($result) < 6):
			continue;
		endif;
		if(!$configuration['show_beta'] && (strpos($result[1],'RELEASE') === false)):
			continue;
		endif;
		$unsupported = '';
		if(!empty($result[6])):
			foreach(explode(',',str_replace(' ','',trim($result[6]))) as $item):
				if(!check_min_release($item) || ($item == $g['arch']) || ($item == $g['platform'])):
					$unsupported = $item;
					break;
				endif;
			endforeach;
		endif;
		$installed = (isset($config[$result[2]])) || (log_get_status($result[2]) == 1);
		$state = ($unsupported !== '') ? 'unsupported' : ($installed ? 'installed' : 'missing');
		$label = [
			'unsupported' => gettext('Unsupported architecture/platform/release') . ': ' . $unsupported,
			'installed' => gettext('Installed'),
			'missing' => gettext('Not installed')
		];
		$parts = preg_split('/<br\s*\/?>/i',$result[5],2);
		echo '<article class="obi-card" data-state="',$state,'">';
		$title = trim(strip_tags($result[0]),"\xEF\xBB\xBF \t");
//		logo of the extension: ext/icons/<name of the config entry>.svg or .png, else its initial
		$logo = '<span class="obi-logo" style="background:hsl(' . (crc32($title) % 360) . ',45%,42%)">' . $h(mb_substr($title,0,1)) . '</span>';
		foreach(['svg','png'] as $type):
			$file = 'icons/' . basename($result[2]) . '.' . $type;
			if(is_file(__DIR__ . '/ext/' . $file)):
				$logo = '<img class="obi-logo" src="ext/onebuttoninstaller/' . $h($file) . '" alt="">';
				break;
			endif;
		endforeach;
		echo '<div class="obi-head">',$logo,'<div><h3>',$h($title),'</h3>';
		echo '<div class="obi-version">',trim(strip_tags(str_ireplace('<br>',' ',$result[1]))),'</div></div></div>';
		echo '<div class="obi-state ',$state,'">',$h($label[$state]),'</div>';
		echo '<div>',strip_tags($parts[0]),'</div>';
		if(!empty($parts[1])):
			echo '<details><summary>',$h(gettext('Description')),'</summary>',$parts[1],'</details>';
		endif;
		if($state !== 'unsupported' && (!$installed || $configuration['re_install'])):
			foreach(['extension' => $result[2],'truename' => $result[0],'command1' => $result[3],'command2' => $result[4]] as $key => $value):
				echo '<input type="hidden" name="name[',$j,'][',$key,']" value="',$h($value),'">';
			endforeach;
			echo '<div class="obi-action">';
			echo '<button type="button" class="formbtn" data-action="install" data-confirm="',$h(gettext('Ready to install the selected extensions?')),'">',$h(gettext('Install')),'</button>';
			if($installed):
				echo ' <button type="button" class="formbtn" data-action="cleanup" data-confirm="',$h(gettext('Ready to cleanup selected entries?')),'" title="',$h(gettext("Cleanup of config and command scripts for selected entries - THIS DOES NOT PERFORM ANY UNINSTALL PROCEDURE NOR REMOVE FILES/DIRECTORIES FROM THE SERVER! Regular uninstallation should be done inside of the extensions!")),'">',$h(gettext('Cleanup')),'</button>';
			endif;
			echo '</div>';
		endif;
		echo "</article>\n";
		$j++;
	endforeach;
}
if(isset($_POST['cleanup'],$_POST['name'])):
	foreach($_POST['name'] as $line):
		if(isset($line['extension'])):
			ext_remove_rc_commands($line['extension']);						// remove entry from command scripts
			unset($config[$line['extension']]);								// remove entry from config.xml
			if($line['extension'] == 'plexinit'):
				$line['extension'] = 'plex-gui';	// special treatment for plex gui
			endif;
			if(file_exists("/usr/local/www/ext/{$line['extension']}/menu.inc")):
				unlink("/usr/local/www/ext/{$line['extension']}/menu.inc");	// remove entry from extensions menu
			endif;
			write_config();
			$savemsg .= gettext('Cleanup') . ": <b>{$line['truename']} ({$line['extension']})</b>" . '<br />';
		endif;
	endforeach;
endif;
if(isset($_POST['install'],$_POST['name'])):
	foreach($_POST['name'] as $line):
		if(isset($line['extension'])):
			ext_remove_rc_commands($line['extension']);					// to force correct command script entries in case of recovered/changed config/directories for extensions
			unset($config[$line['extension']]);
			write_config();
			$savemsg .= gettext('Installation') . ": <b>{$line['truename']}</b>" . "<br />";
			unset($result);
			exec("cd {$configurationStoragePath} && {$line['command1']}",$result,$return_val);
			if($return_val == 0):
				foreach($result as $msg):
//					output on success
					$savemsg .= $msg . '<br />';
				endforeach;
				unset($result);
//				check if a PHP script must be executed
				if("{$line['command2']}" != '-'):
					if(file_exists("{$configurationStoragePath}/{$line['command2']}")):
//						save messages for use after output buffering ends
						$savemsg_old = $savemsg;
//						start output buffering
						ob_start();
						include "{$configurationStoragePath}/{$line['command2']}";
//						get outputs from include command
						$ausgabe = ob_get_contents();
//						close output buffering
						ob_end_clean();
//						recover saved messages ...
						$savemsg = $savemsg_old;
//						and append messages from include command
						$savemsg .= str_replace("\n","<br />",$ausgabe) . "<br />";
					else:
						$errormsg .= sprintf(gettext("PHP script %s not found!"),"{$configurationStoragePath}/{$line['command2']}") . '<br />';
					endif;
				endif;
			else:
//				throw error message for command1
				$errormsg .= gettext('Installation error') . ": <b>{$line['truename']}</b>" . '<br />';
				foreach ($result as $msg):
					$errormsg .= $msg . '<br />';
				endforeach;
			endif;
		endif;
	endforeach;
endif;
//	to prevent collisions with installed extension definitions
$configuration = ext_load_config($config_file);
if(!is_array($configuration)):
	$configuration = [];
endif;
//	default configuration
$configuration['rootfolder'] ??= null;
$configuration['enable'] ??= false;
$configuration['storage_path'] ??= null;
$configuration['path_check'] ??= false;
$configuration['appname'] ??= $app['name'];
$configuration['version'] ??= $app['version'];
$configuration['show_beta'] ??= true;
$configuration['re_install'] ??= false;
$configuration['auto_update'] ??= false;
$configuration['postinit'] ??= '';
$configuration['shutdown'] ??= '';
$configuration['rc_uuid_start'] ??= '';
$configuration['rc_uuid_stop'] ??= '';
//	extensions list file handling for => manual update | auto update | missing file | file older than 24 hours
if(isset($_POST['update']) || ($configuration['auto_update'] && !isset($_POST['install'])) || !is_file("{$configuration['rootfolder']}/extensions.txt") || filemtime("{$configuration['rootfolder']}/extensions.txt") < time() - 86400):
	$return_val = mwexec("fetch --no-verify-hostname --no-verify-peer -o {$configuration['rootfolder']}/extensions.txt {$app['repository.raw']}/master/onebuttoninstaller/extensions.txt",false);
	if($return_val == 0):
		$savemsg .= gettext('New extensions list successfully downloaded!') . '<br />';
	else:
		$errormsg .= gettext('Unable to retrieve extensions list from server!') . '<br />';
	endif;
endif;   // EOupdate
$message = ext_check_version("{$configuration['rootfolder']}/version_server.txt",'onebuttoninstaller',$configuration['version'],gettext('Maintenance'));
if($message !== false):
	$savemsg .= $message;
endif;
if(!is_file("{$configuration['rootfolder']}/extensions.txt")):
	$errormsg .= sprintf(gettext('File %s not found!'),"{$configuration['rootfolder']}/extensions.txt") . "<br />";
endif;
bindtextdomain($domain,$localeOSDirectory);
include 'fbegin.inc';
bindtextdomain($domain,$localeExtDirectory);
?>
<link rel="stylesheet" href="ext/onebuttoninstaller/obi.css">
<form action="<?php echo $app['config.name']; ?>.php" method="post" name="iform" id="iform">
	<div class="obi">
<?php
		obi_sidebar('onebuttoninstaller.php');
?>
		<div class="obi-main">
			<div class="obi-progress" aria-live="polite"><b></b><i></i></div>
<?php
			if(!empty($input_errors)):
				print_input_errors($input_errors);
			endif;
			if(!empty($savemsg)):
				print_info_box($savemsg);
			endif;
			if(!empty($errormsg)):
				print_error_box($errormsg);
			endif;
			foreach(['re_install' => gettext('Re-install'),'show_beta' => gettext('Beta releases')] as $key => $title):
				if($configuration[$key]):
					echo '<div class="obi-state">',htmlspecialchars(sprintf(gettext("Option '%s' in '%s' is enabled!"),$title,gettext('Configuration'))),'</div>';
				endif;
			endforeach;
			echo '<div class="obi-state">',htmlspecialchars(gettext('Common directory') . " - {$configuration['storage_path']}"),'</div>';
?>
			<div class="obi-cards">
<?php
				log_display($loginfo[$log]);
?>
			</div>
			<p class="obi-state"><?=gettext("After successful installation extensions can be found under the 'Extensions' entry in the navigation bar.");?><br><?=gettext('Some extensions need to finish their installation procedures on their own extension page before they will be shown as installed!');?></p>
			<button type="button" class="formbtn" data-action="update"><?=gettext('Update extensions list');?></button>
		</div>
	</div>
<?php
	include 'formend.inc';
?>
</form>
<script src="ext/onebuttoninstaller/obi.js"></script>
<?php
include 'fend.inc';
