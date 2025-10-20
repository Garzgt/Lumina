<?php
require_once "../auth.php";
header('Content-Type: application/json; charset=utf-8');

if (empty($_FILES['grade_screenshot']['tmp_name'])) {
  echo json_encode(['success'=>false,'message'=>'No file uploaded']); exit;
}

$apiKey  = 'K81388453588957';  // your OCR.space key
$tmpFile = $_FILES['grade_screenshot']['tmp_name'];
$mime    = mime_content_type($tmpFile);
$cfile   = new CURLFile($tmpFile, $mime, $_FILES['grade_screenshot']['name']);

$post = [
  'apikey'   => $apiKey,
  'language' => 'eng',
  'file'     => $cfile
];

$ch = curl_init('https://api.ocr.space/parse/image');
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => $post
]);
$response = curl_exec($ch);
if (curl_errno($ch)) {
  echo json_encode(['success'=>false,'message'=>curl_error($ch)]); exit;
}
curl_close($ch);

$data = json_decode($response, true);
if (!empty($data['ParsedResults'][0]['ParsedText'])) {
  echo json_encode(['success'=>true,'text'=>$data['ParsedResults'][0]['ParsedText']]);
} else {
  echo json_encode(['success'=>false,'message'=>'No text detected','raw'=>$data]);
}