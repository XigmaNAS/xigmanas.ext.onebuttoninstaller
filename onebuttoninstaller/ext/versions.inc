<?php
// Newest version published by each extension of the catalog, asked at most once a day.
function obi_version_get(string $url,int $redirects) {
	$context = stream_context_create(['http' => ['follow_location' => $redirects ? 1 : 0,'max_redirects' => $redirects + 1,'timeout' => 10,'ignore_errors' => true,'header' => "User-Agent: OneButtonInstaller\r\n"]]);
	$body = @file_get_contents($url,false,$context,0,100);
	return [$body,$http_response_header ?? []];
}
// '' if the answer is not a version number
function obi_version_clean(string $text) {
	$text = ltrim(trim($text),'vV');
	return preg_match('/^\d[\w.+-]{0,19}$/',$text) ? $text : '';
}
function obi_version_of(array $entry) {
//	a file of the project with the number
	if(preg_match('#^https://#',$entry['version_url'] ?? '')):
		[$body,$headers] = obi_version_get($entry['version_url'],3);
		return (isset($headers[0]) && $body !== false) ? obi_version_clean($body) : '';
	endif;
//	else the tag of the last release: GitHub redirects to it
	if(!preg_match('#^https://github\.com/[\w.-]+/[\w.-]+$#',$entry['url'] ?? '')):
		return '';
	endif;
	[,$headers] = obi_version_get($entry['url'] . '/releases/latest',0);
	foreach($headers as $header):
		if(preg_match('#^location:.*/releases/tag/([^/\s]+)\s*$#i',$header,$found)):
			return obi_version_clean(rawurldecode($found[1]));
		endif;
	endforeach;
	return '';
}
function obi_versions_read(string $file) {
	$data = is_file($file) ? json_decode(file_get_contents($file),true) : null;
	return is_array($data) ? $data : [];
}
// The published number, unless the catalog has a newer exact one (old releases left behind).
function obi_version_shown(string $listed,string $found) {
	if($found === ''):
		return $listed;
	endif;
	return (preg_match('/^\d+(\.\d+)*$/',$listed) && version_compare($listed,$found,'>')) ? $listed : $found;
}
// An extension which cannot be asked keeps the number known before.
function obi_versions_refresh(array $catalog,string $file) {
	$versions = obi_versions_read($file);
	foreach($catalog as $id => $entry):
		$version = obi_version_of($entry);
		if($version !== ''):
			$versions[$id] = $version;
		endif;
	endforeach;
	file_put_contents($file . '.new',json_encode((object)$versions));
	rename($file . '.new',$file);
}
