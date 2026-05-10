<?php
function get_teachers_file_path(){
	$dir = __DIR__ . '/data';
	if(!is_dir($dir)) mkdir($dir, 0755, true);
	return $dir . '/teachers.json';
}

function load_teachers(){
	$path = get_teachers_file_path();
	if(!file_exists($path)) return [];
	$json = file_get_contents($path);
	$arr = json_decode($json, true);
	if(!is_array($arr)) return [];
	// ensure integer IDs and stable order (by name)
	usort($arr, function($a,$b){ return strcmp($a['name'] ?? '', $b['name'] ?? ''); });
	return $arr;
}

function save_teachers(array $list){
	$path = get_teachers_file_path();
	$tmp = $path . '.tmp';
	$data = json_encode(array_values($list), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	if(@file_put_contents($tmp, $data, LOCK_EX) === false) return false;
	@rename($tmp, $path);
	return true;
}

function next_teacher_id(array $list){
	$max = 0;
	foreach($list as $r) if(isset($r['id'])) $max = max($max, (int)$r['id']);
	return $max + 1;
}

function add_teacher(array $item){
	$list = load_teachers();
	$item['id'] = next_teacher_id($list);
	$list[] = $item;
	if(save_teachers($list)) return $item['id'];
	return false;
}

function update_teacher(int $id, array $item){
	$list = load_teachers();
	$found = false;
	foreach($list as &$r){
		if((int)($r['id'] ?? 0) === $id){
			$r['name'] = $item['name'] ?? $r['name'];
			$r['nip'] = $item['nip'] ?? $r['nip'];
			$r['subject'] = $item['subject'] ?? $r['subject'];
			$found = true; break;
		}
	}
	if(!$found) return false;
	return save_teachers($list);
}

function delete_teacher(int $id){
	$list = load_teachers();
	$ok = false;
	$new = [];
	foreach($list as $r){
		if((int)($r['id'] ?? 0) === $id){ $ok = true; continue; }
		$new[] = $r;
	}
	if(!$ok) return false;
	return save_teachers($new);
}

function find_teacher(int $id){
	$list = load_teachers();
	foreach($list as $r) if((int)($r['id'] ?? 0) === $id) return $r;
	return null;
}
